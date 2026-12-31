<?php
declare(strict_types=1);

/**
 * Purpose: Merchant reply, quick action (mark resolved / shipped / refund requested), and canned reply save at POST /dashboard/customer-support/reply.
 * Inputs: $_POST (csrf_token, thread_id, action, body, canned_title, canned_body).
 * Outputs: Updates thread/order/dispute status or adds message/canned reply.
 * Security notes: CSRF check, strict business_id scoping (404 on foreign thread ID), retaliation block enforced via support_add_message().
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);
    $bizId = (int) $business['id'];
    $action = trim((string) ($_POST['action'] ?? 'reply'));

    if ($action === 'save_canned') {
        $title = trim((string) ($_POST['canned_title'] ?? ''));
        $body = trim((string) ($_POST['canned_body'] ?? ''));
        if ($title !== '' && $body !== '') {
            $now = gmdate('c');
            $pdo->prepare("INSERT INTO canned_replies (scope, business_id, title, body, created_at, updated_at) VALUES ('merchant', :bid, :t, :b, :created_at, :updated_at)")
                ->execute([':bid' => $bizId, ':t' => mb_substr($title, 0, 80), ':b' => mb_substr($body, 0, 1500), ':created_at' => $now, ':updated_at' => $now]);
            set_flash_message('success', 'Saved canned reply.');
        }
        redirect_to('/dashboard/customer-support');
    }

    $threadId = (int) ($_POST['thread_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM support_threads WHERE id = :id AND business_id = :bid AND channel IN ('customer_merchant', 'dispute') LIMIT 1");
    $stmt->execute([':id' => $threadId, ':bid' => $bizId]);
    $thread = $stmt->fetch();
    if (!is_array($thread)) {
        http_response_code(404);
        exit('Thread not found');
    }

    $now = gmdate('c');
    if ($action === 'mark_resolved') {
        $pdo->prepare("UPDATE support_threads SET status = 'resolved', resolved_at = :resolved_at, updated_at = :updated_at WHERE id = :id")
            ->execute([':resolved_at' => $now, ':updated_at' => $now, ':id' => $threadId]);
        support_log_event($pdo, $threadId, 'merchant', (int) $user['id'], 'status_resolved', []);
        set_flash_message('success', 'Conversation marked as resolved.');
        redirect_to('/dashboard/customer-support?thread=' . $threadId);
    }

    if ($action === 'mark_shipped' && !empty($thread['order_id'])) {
        $pdo->prepare("UPDATE orders SET status = 'shipped', updated_at = :now WHERE id = :oid AND business_id = :bid")
            ->execute([':now' => $now, ':oid' => (int) $thread['order_id'], ':bid' => $bizId]);
        support_add_message($pdo, $settings, $threadId, 'merchant', (int) $user['id'], (string) $business['name'], 'Quick update: Your order has been marked as shipped.');
        set_flash_message('success', 'Order marked as shipped and buyer notified.');
        redirect_to('/dashboard/customer-support?thread=' . $threadId);
    }

    if ($action === 'mark_refund_requested') {
        $pdo->prepare("UPDATE support_threads SET category = 'refund_request', status = 'waiting_on_support', updated_at = :now WHERE id = :id")
            ->execute([':now' => $now, ':id' => $threadId]);
        support_add_message($pdo, $settings, $threadId, 'merchant', (int) $user['id'], (string) $business['name'], 'We have noted your refund request and are reviewing it.');
        set_flash_message('success', 'Refund request noted.');
        redirect_to('/dashboard/customer-support?thread=' . $threadId);
    }

    $body = trim((string) ($_POST['body'] ?? ''));
    $res = support_add_message($pdo, $settings, $threadId, 'merchant', (int) $user['id'], (string) $business['name'], $body, false);
    if (!$res['ok']) {
        set_flash_message('error', (string) ($res['error'] ?? 'Could not send message.'));
        redirect_to('/dashboard/customer-support?thread=' . $threadId);
    }

    set_flash_message('success', 'Reply sent to customer.');
    redirect_to('/dashboard/customer-support?thread=' . $threadId);
};
