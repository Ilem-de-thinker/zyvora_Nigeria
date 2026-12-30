<?php
declare(strict_types=1);

/**
 * Purpose: Update a contact message status (new/read/archived) at POST /admin/messages/status.
 * Inputs: $_POST (id, status, csrf_token).
 * Outputs: Updates contact_messages row, writes audit entry, redirects to /admin/messages.
 * Security notes: Guarded by require_admin() and verify_post_csrf(); allowlists status values.
 * Uses: require_admin, verify_post_csrf, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $msgId = (int) ($_POST['id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');

    if ($msgId <= 0 || !in_array($status, ['new', 'read', 'archived'], true)) {
        set_flash_message('error', 'Invalid message update.');
        redirect_to('/admin/messages');
    }

    $pdo->prepare('UPDATE contact_messages SET status = :status WHERE id = :id')
        ->execute([':status' => $status, ':id' => $msgId]);

    write_audit_log($pdo, 'contact_message.status_updated', (int) $admin['id'], null, 'contact_message', $msgId, [
        'status' => $status,
    ]);

    set_flash_message('success', 'Message updated.');
    redirect_to('/admin/messages');
};
