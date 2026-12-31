<?php
declare(strict_types=1);

/**
 * Purpose: Admin actions on a support thread at POST /admin/support/thread:
 *          reply, internal_note, update_meta (status/priority/assign), or merge duplicate.
 * Inputs: $_POST (csrf_token, thread_id, op, body, status, priority, assigned_admin_id, merge_into_id).
 * Outputs: Updates thread, logs event & audit_log, redirects back to /admin/support.
 * Security notes: Guarded by require_admin(), CSRF check, and private-thread access guard.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $threadId = (int) ($_POST['thread_id'] ?? 0);
    $tab = trim((string) ($_POST['tab'] ?? 'tickets'));
    $op = trim((string) ($_POST['op'] ?? 'reply'));

    $tStmt = $pdo->prepare('SELECT * FROM support_threads WHERE id = :id LIMIT 1');
    $tStmt->execute([':id' => $threadId]);
    $thread = $tStmt->fetch();
    if (!is_array($thread)) {
        http_response_code(404);
        exit('Thread not found');
    }

    if (!support_admin_can_view_thread($pdo, $thread, (int) $admin['id'])) {
        set_flash_message('error', 'Private customer-to-merchant threads cannot be modified unless escalated or reported.');
        redirect_to('/admin/support?tab=' . rawurlencode($tab));
    }

    $now = gmdate('c');
    if ($op === 'reply' || $op === 'internal_note') {
        $isNote = $op === 'internal_note';
        $body = trim((string) ($_POST['body'] ?? ''));
        $res = support_add_message($pdo, $settings, $threadId, 'admin', (int) $admin['id'], (string) $admin['name'], $body, $isNote);
        set_flash_message($res['ok'] ? 'success' : 'error', $res['ok'] ? ($isNote ? 'Internal note saved (hidden from merchant/buyer).' : 'Reply sent.') : (string) $res['error']);
    } elseif ($op === 'update_meta') {
        $status = in_array($_POST['status'] ?? '', ['open', 'waiting_on_customer', 'waiting_on_support', 'resolved', 'closed'], true) ? (string) $_POST['status'] : (string) $thread['status'];
        $prio = in_array($_POST['priority'] ?? '', ['low', 'normal', 'high', 'urgent'], true) ? (string) $_POST['priority'] : (string) $thread['priority'];
        $assign = (int) ($_POST['assigned_admin_id'] ?? 0) ?: null;
        $resolvedAt = in_array($status, ['resolved', 'closed'], true) ? ($thread['resolved_at'] ?: $now) : null;
        $pdo->prepare('UPDATE support_threads SET status = :st, priority = :pr, assigned_admin_id = :aid, resolved_at = :res, updated_at = :now WHERE id = :id')
            ->execute([':st' => $status, ':pr' => $prio, ':aid' => $assign, ':res' => $resolvedAt, ':now' => $now, ':id' => $threadId]);
        support_log_event($pdo, $threadId, 'admin', (int) $admin['id'], 'meta_updated', ['status' => $status, 'priority' => $prio, 'assigned' => $assign]);
        write_audit_log($pdo, 'support_thread_updated', (int) $admin['id'], !empty($thread['business_id']) ? (int) $thread['business_id'] : null, 'support_thread', $threadId, ['status' => $status, 'priority' => $prio]);
        set_flash_message('success', 'Ticket updated.');
    } elseif ($op === 'merge') {
        $targetId = (int) ($_POST['merge_into_id'] ?? 0);
        if ($targetId > 0 && $targetId !== $threadId) {
            $pdo->prepare("UPDATE support_threads SET merged_into_id = :tgt, status = 'closed', resolved_at = :resolved_at, updated_at = :updated_at WHERE id = :id")
                ->execute([':tgt' => $targetId, ':resolved_at' => $now, ':updated_at' => $now, ':id' => $threadId]);
            support_log_event($pdo, $threadId, 'admin', (int) $admin['id'], 'merged_into', ['target_thread_id' => $targetId]);
            set_flash_message('success', "Ticket merged into thread #{$targetId}.");
        }
    }

    redirect_to('/admin/support?tab=' . rawurlencode($tab) . '&thread=' . $threadId);
};
