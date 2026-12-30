<?php
declare(strict_types=1);

/**
 * Purpose: Create a Channel B customer-to-merchant conversation from storefront, product page ("Ask the seller"),
 *          or service page enquiry at POST /{slug}/support-message.
 * Inputs: $params['slug'], $_POST (csrf_token, name, email, phone, subject, message, category, product_id, service_id, website).
 * Outputs: Creates thread in support_threads and redirects buyer to private random-token /support/case/{token}.
 * Security notes: CSRF check, rate limit, honeypot trap, plain-text storage, magic-byte attachment upload.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);
    $slug = strtolower(trim((string) ($params['slug'] ?? '')));

    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        redirect_to('/' . rawurlencode($slug));
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'store_cust_msg', $ip, 15, 3600)) {
        set_flash_message('error', 'Too many messages sent. Please try again later.');
        redirect_to('/' . rawurlencode($slug) . '/contact');
    }

    $found = get_public_business($pdo, $slug);
    if ($found === null) {
        http_response_code(404);
        exit('Store not found');
    }
    $biz = $found['business'];

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? 'Store question'));
    $message = trim((string) ($_POST['message'] ?? ''));
    $cat = trim((string) ($_POST['category'] ?? 'other'));
    $productId = (int) ($_POST['product_id'] ?? 0) ?: null;
    $serviceId = (int) ($_POST['service_id'] ?? 0) ?: null;

    if (mb_strlen($name) < 2 || mb_strlen($message) < 8) {
        set_flash_message('error', 'Please enter your name and at least 8 characters describing your question.');
        redirect_to('/' . rawurlencode($slug) . '/contact');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash_message('error', 'Please enter a valid email address.');
        redirect_to('/' . rawurlencode($slug) . '/contact');
    }

    $created = support_create_thread($pdo, $settings, [
        'channel' => 'customer_merchant',
        'business_id' => (int) $biz['id'],
        'product_id' => $productId,
        'service_id' => $serviceId,
        'category' => $cat,
        'subject' => mb_substr($subject, 0, 160),
        'body' => $message,
        'sender_role' => 'customer',
        'sender_name' => $name,
        'requester_name' => $name,
        'requester_email' => $email,
        'requester_phone' => $phone,
    ]);

    if (!empty($_FILES['attachment']) && (int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = support_store_attachment($_FILES['attachment'], $settings);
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

    set_flash_message('success', "Message sent to {$biz['name']} ({$created['reference']}). Bookmark this page to see their reply.");
    redirect_to('/support/case/' . $created['access_token']);
};
