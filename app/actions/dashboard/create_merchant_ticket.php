<?php
declare(strict_types=1);

/**
 * Purpose: Create a new Channel A merchant support ticket at POST /dashboard/support/create.
 * Inputs: $_POST (csrf_token, category, priority, subject, message), optional $_FILES['attachment'].
 * Outputs: Creates thread in support_threads, stores optional attachment in data/support/, notifies support email.
 * Security notes: CSRF check, rate limit, allowlisted categories/priorities, magic-byte upload check.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    if (!check_rate_limit($pdo, 'merchant_ticket', (string) $business['id'], 15, 3600)) {
        set_flash_message('error', 'Too many tickets created recently. Please reply to an existing ticket or try again later.');
        redirect_to('/dashboard/support');
    }

    $allowedCats = ['payments', 'kyc', 'store_setup', 'billing', 'technical', 'report_abuse', 'other'];
    $cat = trim((string) ($_POST['category'] ?? 'other'));
    if (!in_array($cat, $allowedCats, true)) {
        $cat = 'other';
    }
    $prio = trim((string) ($_POST['priority'] ?? 'normal'));
    if (!in_array($prio, ['low', 'normal', 'high', 'urgent'], true)) {
        $prio = 'normal';
    }

    $subject = trim((string) ($_POST['subject'] ?? ''));
    $body = trim((string) ($_POST['message'] ?? ''));
    if (mb_strlen($subject) < 4 || mb_strlen($body) < 10) {
        set_flash_message('error', 'Please enter a subject (4+ characters) and describe your issue (10+ characters).');
        redirect_to('/dashboard/support');
    }

    $planInfo = get_merchant_plan($settings, $pdo, (int) $business['id']);
    $created = support_create_thread($pdo, $settings, [
        'channel' => 'merchant_support',
        'business_id' => (int) $business['id'],
        'user_id' => (int) $user['id'],
        'category' => $cat,
        'priority' => $prio,
        'subject' => $subject,
        'body' => $body,
        'sender_role' => 'merchant',
        'sender_name' => (string) $business['name'],
        'requester_name' => (string) $user['name'],
        'requester_email' => (string) $user['email'],
        'requester_phone' => (string) ($business['whatsapp_number'] ?? ''),
        'plan_tier' => (string) ($planInfo['code'] ?? 'starter'),
    ]);

    if (!empty($_FILES['attachment']) && (int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = support_store_attachment($_FILES['attachment'], $settings);
        if (!$up['ok']) {
            set_flash_message('warning', "Ticket {$created['reference']} created, but attachment was rejected: " . (string) $up['error']);
            redirect_to('/dashboard/support?thread=' . $created['id']);
        }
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
            ':role' => 'merchant',
            ':now' => gmdate('c'),
        ]);
    }

    set_flash_message('success', "Ticket {$created['reference']} submitted. Our team will reply shortly.");
    redirect_to('/dashboard/support?thread=' . $created['id']);
};
