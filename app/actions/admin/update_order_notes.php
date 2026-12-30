<?php
declare(strict_types=1);

/**
 * Purpose: Save dispute, refund, or internal admin notes (and optionally mark refunded) on an order at POST /admin/transactions/note.
 * Inputs: $_POST (id, dispute_note, refund_note, admin_note, mark_refunded, csrf_token).
 * Outputs: Updates orders row, records audit log entry, redirects to /admin/transactions.
 * Security notes: Guarded by require_admin() and verify_post_csrf(); prepared statements only.
 * Uses: require_admin, verify_post_csrf, write_audit_log, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $orderId = (int) ($_POST['id'] ?? 0);
    $disputeNote = mb_substr(trim((string) ($_POST['dispute_note'] ?? '')), 0, 1000);
    $refundNote = mb_substr(trim((string) ($_POST['refund_note'] ?? '')), 0, 1000);
    $adminNote = mb_substr(trim((string) ($_POST['admin_note'] ?? '')), 0, 1000);
    $markRefunded = !empty($_POST['mark_refunded']);

    $stmt = $pdo->prepare('SELECT id, business_id, order_number, status FROM orders WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if (!is_array($order)) {
        set_flash_message('error', 'Order not found.');
        redirect_to('/admin/transactions');
    }

    $nextStatus = (string) $order['status'];
    if ($markRefunded && in_array($nextStatus, ['paid', 'shipped', 'delivered'], true)) {
        $nextStatus = 'refunded';
    }

    $pdo->prepare(
        'UPDATE orders
         SET dispute_note = :dnote, refund_note = :rnote, admin_note = :anote, status = :status, updated_at = :now
         WHERE id = :id'
    )->execute([
        ':dnote' => $disputeNote !== '' ? $disputeNote : null,
        ':rnote' => $refundNote !== '' ? $refundNote : null,
        ':anote' => $adminNote !== '' ? $adminNote : null,
        ':status' => $nextStatus,
        ':now' => gmdate('c'),
        ':id' => $orderId,
    ]);

    write_audit_log($pdo, 'order.admin_notes_updated', (int) $admin['id'], (int) $order['business_id'], 'order', $orderId, [
        'order_number' => (string) $order['order_number'],
        'marked_refunded' => $markRefunded,
        'status' => $nextStatus,
    ]);

    set_flash_message('success', 'Notes saved for order ' . (string) $order['order_number'] . '.');
    redirect_to('/admin/transactions');
};
