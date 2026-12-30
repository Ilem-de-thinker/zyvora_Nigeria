<?php
declare(strict_types=1);

/**
 * Purpose: Buyer/reporter reply with optional photo/PDF attachment on random-token case page POST /support/case/{token}/reply.
 * Inputs: $params['token'], $_POST (csrf_token, body), optional $_FILES['attachment'].
 * Outputs: Saves plain-text message and magic-byte-verified attachment in data/support/, emails merchant/support.
 * Security notes: CSRF check, rate limit, strict token match, blocks non-JPG/PNG/PDF disguised files.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);
    $token = strtolower(trim((string) ($params['token'] ?? '')));
    if (preg_match('/^[a-f0-9]{32,64}$/', $token) !== 1) {
        http_response_code(404);
        exit('Case not found');
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_rate_limit($pdo, 'support_case_reply', $ip, 20, 900)) {
        set_flash_message('error', 'Too many replies sent. Please wait a few minutes.');
        redirect_to('/support/case/' . $token);
    }

    $tStmt = $pdo->prepare('SELECT * FROM support_threads WHERE access_token = :tok LIMIT 1');
    $tStmt->execute([':tok' => $token]);
    $thread = $tStmt->fetch();
    if (!is_array($thread)) {
        http_response_code(404);
        exit('Case not found');
    }

    $body = trim((string) ($_POST['body'] ?? ''));
    if (mb_strlen($body) < 2) {
        set_flash_message('error', 'Please enter a message before sending.');
        redirect_to('/support/case/' . $token);
    }

    $res = support_add_message($pdo, $settings, (int) $thread['id'], 'customer', null, (string) ($thread['requester_name'] ?? 'Customer'), $body, false);
    if (!$res['ok']) {
        set_flash_message('error', (string) ($res['error'] ?? 'Could not send reply.'));
        redirect_to('/support/case/' . $token);
    }

    if (!empty($_FILES['attachment']) && (int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = support_store_attachment($_FILES['attachment'], $settings);
        if (!$up['ok']) {
            set_flash_message('warning', 'Reply sent, but attachment was rejected: ' . (string) $up['error']);
            redirect_to('/support/case/' . $token);
        }
        $pdo->prepare(
            'INSERT INTO support_attachments (thread_id, message_id, stored_filename, original_name, mime_type, file_size, uploaded_by_role, created_at)
             VALUES (:tid, :mid, :fn, :orig, :mime, :sz, :role, :now)'
        )->execute([
            ':tid' => (int) $thread['id'],
            ':mid' => (int) $res['message_id'],
            ':fn' => (string) $up['filename'],
            ':orig' => (string) $up['original_name'],
            ':mime' => (string) $up['mime'],
            ':sz' => (int) $up['size'],
            ':role' => 'customer',
            ':now' => gmdate('c'),
        ]);
    }

    set_flash_message('success', 'Your reply has been sent.');
    redirect_to('/support/case/' . $token);
};
