<?php
declare(strict_types=1);

/**
 * Purpose: Buyer "Need help with this order?" and "Escalate to Zyvora" submission from order status page.
 * Inputs: $params['slug'], $params['token'], $_POST (csrf_token, mode=support|escalate, issue_type, message), optional $_FILES['evidence'].
 * Outputs: Creates customer_merchant thread or escalated dispute_cases record linked strictly to the verified order token.
 * Security notes: CSRF check, rate limit, verifies order belongs to {slug} AND exact status_token (prevents escalating another buyer's order),
 *                 checks escalation window (72h unanswered OR anytime for non_delivery/wrong_item/scam).
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);
    $slug = strtolower(trim((string) ($params['slug'] ?? '')));
    $orderToken = strtolower(trim((string) ($params['token'] ?? '')));
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

    if (!check_rate_limit($pdo, 'order_support', $ip, 15, 3600)) {
        set_flash_message('error', 'Too many requests submitted. Please wait a moment and try again.');
        redirect_to('/' . rawurlencode($slug) . '/order/' . rawurlencode($orderToken));
    }

    $found = get_public_business($pdo, $slug);
    if ($found === null) {
        http_response_code(404);
        exit('Store not found');
    }
    $biz = $found['business'];

    // Strictly verify order belongs to BOTH this store and this exact secret order token.
    $oStmt = $pdo->prepare('SELECT * FROM orders WHERE business_id = :bid AND status_token = :tok LIMIT 1');
    $oStmt->execute([':bid' => (int) $biz['id'], ':tok' => $orderToken]);
    $order = $oStmt->fetch();
    if (!is_array($order)) {
        http_response_code(404);
        exit('Order not found');
    }

    $mode = trim((string) ($_POST['mode'] ?? 'support'));
    $issueType = trim((string) ($_POST['issue_type'] ?? 'other'));
    $message = trim((string) ($_POST['message'] ?? ''));
    if (mb_strlen($message) < 10) {
        set_flash_message('error', 'Please describe the issue in at least 10 characters.');
        redirect_to('/' . rawurlencode($slug) . '/order/' . rawurlencode($orderToken));
    }

    $cfg = support_get_settings($pdo, $settings);

    if ($mode === 'escalate') {
        $serious = in_array($issueType, ['non_delivery', 'wrong_or_damaged', 'suspected_scam'], true);
        $ageHours = (time() - (strtotime((string) $order['created_at']) ?: time())) / 3600;
        if (!$serious && $ageHours < $cfg['escalation_after_hours']) {
            set_flash_message('error', "You can escalate this order after {$cfg['escalation_after_hours']} hours, or immediately for non-delivery, wrong/damaged item, or suspected scam.");
            redirect_to('/' . rawurlencode($slug) . '/order/' . rawurlencode($orderToken));
        }

        $created = support_create_thread($pdo, $settings, [
            'channel' => 'dispute',
            'business_id' => (int) $biz['id'],
            'order_id' => (int) $order['id'],
            'category' => $issueType,
            'priority' => $serious ? 'high' : 'normal',
            'subject' => 'Dispute on order ' . (string) $order['order_number'],
            'body' => $message,
            'sender_role' => 'customer',
            'sender_name' => (string) ($order['buyer_name'] ?? 'Buyer'),
            'requester_name' => (string) ($order['buyer_name'] ?? 'Buyer'),
            'requester_email' => (string) ($order['buyer_email'] ?? ''),
            'requester_phone' => (string) ($order['buyer_phone'] ?? ''),
            'is_escalated' => 1,
        ]);

        // Mark any existing order support thread as escalated too.
        $pdo->prepare("UPDATE support_threads SET is_escalated = 1 WHERE order_id = :oid AND channel = 'customer_merchant'")
            ->execute([':oid' => (int) $order['id']]);

        $deadline = gmdate('c', time() + ($cfg['dispute_window_hours'] * 3600));
        $now = gmdate('c');
        $pdo->prepare(
            "INSERT INTO dispute_cases (thread_id, business_id, order_id, reason, status, merchant_deadline_at, created_at, updated_at)
             VALUES (:tid, :bid, :oid, :reason, 'awaiting_merchant', :deadline, :created_at, :updated_at)"
        )->execute([
            ':tid' => $created['id'],
            ':bid' => (int) $biz['id'],
            ':oid' => (int) $order['id'],
            ':reason' => $issueType,
            ':deadline' => $deadline,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        // Optional evidence upload.
        if (!empty($_FILES['evidence']) && (int) ($_FILES['evidence']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = support_store_attachment($_FILES['evidence'], $settings);
            if ($up['ok']) {
                $pdo->prepare(
                    'INSERT INTO support_attachments (thread_id, message_id, stored_filename, original_name, mime_type, file_size, uploaded_by_role, created_at)
                     VALUES (:tid, :mid, :fn, :orig, :mime, :sz, :role, :now)'
                )->execute([
                    ':tid' => $created['id'],
                    ':mid' => $created['message_id'],
                    ':fn' => (string) $up['filename'],
                    ':orig' => (string) $up['original_name'],
                    ':mime' => (string) $up['mime'],
                    ':sz' => (int) $up['size'],
                    ':role' => 'customer',
                    ':now' => $now,
                ]);
            }
        }

        // Alert admins if merchant has repeated upheld disputes (>= 2).
        $upheldStmt = $pdo->prepare("SELECT COUNT(*) FROM dispute_cases WHERE business_id = :bid AND outcome IN ('refund_buyer','replacement_required','merchant_warned','merchant_restricted')");
        $upheldStmt->execute([':bid' => (int) $biz['id']]);
        if ((int) $upheldStmt->fetchColumn() >= 2 && filter_var($cfg['support_email'], FILTER_VALIDATE_EMAIL)) {
            $appUrl = rtrim((string) ($settings['app_url'] ?? ''), '/');
            send_email($settings, $cfg['support_email'], 'Zyvora NG Trust & Safety', "Alert: repeated disputes on {$biz['name']}", [
                "Store {$biz['name']} has received another escalated dispute ({$created['reference']}).",
                'Please review this merchant in the Support Hub.',
            ], 'Open disputes queue', "{$appUrl}/admin/support?tab=disputes");
        }

        set_flash_message('success', "Dispute {$created['reference']} opened. The seller has {$cfg['dispute_window_hours']} hours to respond.");
        redirect_to('/support/case/' . $created['access_token']);
    }

    // Standard Channel B order help message (private between buyer and merchant).
    $created = support_create_thread($pdo, $settings, [
        'channel' => 'customer_merchant',
        'business_id' => (int) $biz['id'],
        'order_id' => (int) $order['id'],
        'category' => $issueType,
        'subject' => 'Order help: ' . (string) $order['order_number'],
        'body' => $message,
        'sender_role' => 'customer',
        'sender_name' => (string) ($order['buyer_name'] ?? 'Buyer'),
        'requester_name' => (string) ($order['buyer_name'] ?? 'Buyer'),
        'requester_email' => (string) ($order['buyer_email'] ?? ''),
        'requester_phone' => (string) ($order['buyer_phone'] ?? ''),
    ]);

    if (!empty($_FILES['evidence']) && (int) ($_FILES['evidence']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = support_store_attachment($_FILES['evidence'], $settings);
        if ($up['ok']) {
            $pdo->prepare(
                'INSERT INTO support_attachments (thread_id, message_id, stored_filename, original_name, mime_type, file_size, uploaded_by_role, created_at)
                 VALUES (:tid, :mid, :fn, :orig, :mime, :sz, :role, :now)'
            )->execute([
                ':tid' => $created['id'],
                ':mid' => $created['message_id'],
                ':fn' => (string) $up['filename'],
                ':orig' => (string) $up['original_name'],
                ':mime' => (string) $up['mime'],
                ':sz' => (int) $up['size'],
                ':role' => 'customer',
                ':now' => gmdate('c'),
            ]);
        }
    }

    set_flash_message('success', "Message sent to the store ({$created['reference']}). Bookmark this page to track replies.");
    redirect_to('/support/case/' . $created['access_token']);
};
