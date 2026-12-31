<?php
declare(strict_types=1);

/**
 * Purpose: Save a public "Report this store" submission with optional evidence upload at POST /{slug}/report.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]), $_POST (csrf_token, reason, reporter_name, reporter_email, details, website), optional $_FILES['evidence'].
 * Outputs: Inserts into store_reports AND unified support_threads (channel='store_report'); JSON for fetch or redirect with case link.
 * Security notes: CSRF check, IP rate limit, honeypot spam trap, allowlisted reasons, magic-byte file verification outside public/.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $isAjax = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    $slug = strtolower(trim((string) ($params['slug'] ?? '')));

    $respond = static function (bool $ok, string $msg, int $status = 200, array $extra = []) use ($isAjax, $slug): void {
        if ($isAjax) {
            json_response(array_merge($ok ? ['ok' => true, 'message' => $msg] : ['ok' => false, 'error' => $msg], $extra), $status);
        }
        set_flash_message($ok ? 'success' : 'error', $msg);
        if ($ok && !empty($extra['case_url'])) {
            redirect_to((string) $extra['case_url']);
        }
        redirect_to('/' . rawurlencode($slug));
    };

    verify_post_csrf($settings);

    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        $respond(true, 'Thank you. Your report has been saved for admin review.');
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'store_report', $ip, 5, 3600)) {
        $respond(false, 'Too many reports submitted from this network. Please try again later.', 429);
    }

    $found = get_public_business($pdo, $slug);
    if ($found === null) {
        $respond(false, 'Store not found.', 404);
    }

    $allowedReasons = ['scam', 'fake_products', 'harassment', 'spam', 'counterfeit', 'other'];
    $reason = trim((string) ($_POST['reason'] ?? 'other'));
    if (!in_array($reason, $allowedReasons, true)) {
        $reason = 'other';
    }

    $name = trim((string) ($_POST['reporter_name'] ?? ''));
    $email = trim((string) ($_POST['reporter_email'] ?? ''));
    $details = trim((string) ($_POST['details'] ?? ''));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $respond(false, 'Please enter your name (2–100 characters).', 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $respond(false, 'Please enter a valid email address or leave it blank.', 422);
    }
    if (mb_strlen($details) < 10 || mb_strlen($details) > 2000) {
        $respond(false, 'Please provide at least 10 characters describing the issue.', 422);
    }

    $now = gmdate('c');
    $pdo->prepare(
        "INSERT INTO store_reports (business_id, reporter_name, reporter_email, reason, details, status, created_at, updated_at)
         VALUES (:bid, :name, :email, :reason, :details, 'open', :created_at, :updated_at)"
    )->execute([
        ':bid' => (int) $found['business']['id'],
        ':name' => $name,
        ':email' => $email !== '' ? $email : null,
        ':reason' => $reason,
        ':details' => $details,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);

    $created = support_create_thread($pdo, $settings, [
        'channel' => 'store_report',
        'business_id' => (int) $found['business']['id'],
        'category' => $reason,
        'priority' => in_array($reason, ['scam', 'counterfeit'], true) ? 'high' : 'normal',
        'subject' => 'Store report: ' . (string) $found['business']['name'] . ' (' . str_replace('_', ' ', $reason) . ')',
        'body' => $details,
        'sender_role' => 'customer',
        'sender_name' => $name,
        'requester_name' => $name,
        'requester_email' => $email,
        'is_escalated' => 1,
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
                ':now' => $now,
            ]);
        }
    }

    $respond(
        true,
        "Thank you. Your report ({$created['reference']}) has been received by Zyvora NG Trust & Safety.",
        200,
        ['reference' => $created['reference'], 'case_url' => '/support/case/' . $created['access_token']]
    );
};
