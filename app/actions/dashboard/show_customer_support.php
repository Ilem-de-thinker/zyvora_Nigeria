<?php
declare(strict_types=1);

/**
 * Purpose: Channel B Customer-to-Merchant Support Inbox at GET /dashboard/customer-support.
 * Inputs: $_GET (status, category, thread).
 * Outputs: Renders dashboard/customer_support.php with unread counts, side-by-side order details, canned replies, and reply badge.
 * Security notes: Guarded by require_merchant(); strictly scoped to business_id (returns 404 on foreign thread IDs); hides internal notes.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $bizId = (int) $business['id'];
    $statusFilter = trim((string) ($_GET['status'] ?? ''));
    $catFilter = trim((string) ($_GET['category'] ?? ''));
    $threadId = (int) ($_GET['thread'] ?? 0);

    $sql = "SELECT * FROM support_threads WHERE business_id = :bid AND channel IN ('customer_merchant', 'dispute')";
    $bind = [':bid' => $bizId];
    if (in_array($statusFilter, ['open', 'waiting_on_customer', 'waiting_on_support', 'resolved', 'closed'], true)) {
        $sql .= ' AND status = :st';
        $bind[':st'] = $statusFilter;
    }
    if ($catFilter !== '') {
        $sql .= ' AND category = :cat';
        $bind[':cat'] = $catFilter;
    }
    $sql .= ' ORDER BY unread_for_merchant DESC, last_message_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $threads = $stmt->fetchAll();

    $activeThread = null;
    $messages = [];
    $attachments = [];
    $order = null;
    $dispute = null;
    if ($threadId > 0) {
        $tStmt = $pdo->prepare("SELECT * FROM support_threads WHERE id = :id AND business_id = :bid AND channel IN ('customer_merchant', 'dispute') LIMIT 1");
        $tStmt->execute([':id' => $threadId, ':bid' => $bizId]);
        $activeThread = $tStmt->fetch() ?: null;
        if (!is_array($activeThread)) {
            http_response_code(404);
            echo render_view((string) $settings['paths']['views'], 'error_404', ['appName' => (string) $settings['app_name']]);
            return;
        }
        $pdo->prepare('UPDATE support_threads SET unread_for_merchant = 0 WHERE id = :id')->execute([':id' => $threadId]);
        $mStmt = $pdo->prepare('SELECT * FROM support_messages WHERE thread_id = :tid AND is_internal_note = 0 ORDER BY id ASC');
        $mStmt->execute([':tid' => $threadId]);
        $messages = $mStmt->fetchAll();
        $aStmt = $pdo->prepare('SELECT id, message_id, original_name, mime_type, file_size FROM support_attachments WHERE thread_id = :tid ORDER BY id ASC');
        $aStmt->execute([':tid' => $threadId]);
        $attachments = $aStmt->fetchAll();
        if (!empty($activeThread['order_id'])) {
            $oStmt = $pdo->prepare('SELECT id, order_number AS reference, status, total_kobo, status AS payment_status, buyer_name AS customer_name, delivery_method AS delivery_option, created_at FROM orders WHERE id = :oid AND business_id = :bid LIMIT 1');
            $oStmt->execute([':oid' => (int) $activeThread['order_id'], ':bid' => $bizId]);
            $order = $oStmt->fetch() ?: null;
        }
        $dStmt = $pdo->prepare('SELECT * FROM dispute_cases WHERE thread_id = :tid LIMIT 1');
        $dStmt->execute([':tid' => $threadId]);
        $dispute = $dStmt->fetch() ?: null;
    }

    $cStmt = $pdo->prepare("SELECT * FROM canned_replies WHERE scope = 'merchant' AND (business_id IS NULL OR business_id = :bid) ORDER BY id ASC");
    $cStmt->execute([':bid' => $bizId]);
    $cannedReplies = $cStmt->fetchAll();

    $unreadCount = 0;
    foreach ($threads as $t) {
        $unreadCount += (int) ($t['unread_for_merchant'] ?? 0);
    }

    echo render_view((string) $settings['paths']['views'], 'dashboard/customer_support', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Customer Support — ' . (string) $business['name'],
        'activeSection' => 'customer-support',
        'user' => $user,
        'business' => $business,
        'threads' => $threads,
        'unreadCount' => $unreadCount,
        'activeThread' => $activeThread,
        'messages' => $messages,
        'attachments' => $attachments,
        'order' => $order,
        'dispute' => $dispute,
        'cannedReplies' => $cannedReplies,
        'replyBadge' => support_merchant_reply_badge($pdo, $bizId),
        'statusFilter' => $statusFilter,
        'catFilter' => $catFilter,
        'supportCfg' => support_get_settings($pdo, $settings),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
