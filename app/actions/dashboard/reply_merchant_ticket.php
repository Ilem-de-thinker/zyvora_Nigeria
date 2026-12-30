<?php
declare(strict_types=1);

/**
 * Purpose: Merchant reply to their own Channel A ticket at POST /dashboard/support/reply.
 * Inputs: $_POST (csrf_token, thread_id, body), optional $_FILES['attachment'].
 * Outputs: Adds reply to support_messages and stores optional attachment.
 * Security notes: CSRF check, strict business_id scoping (404 on foreign thread ID).
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);

    $threadId = (int) ($_POST['thread_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT id FROM support_threads WHERE id = :id AND business_id = :bid AND channel = 'merchant_support' LIMIT 1");
    $stmt->execute([':id' => $threadId, ':bid' => (int) $business['id']]);
    if (!$stmt->fetchColumn()) {
        http_response_code(404);
        exit('Ticket not found');
    }

    $body = trim((string) ($_POST['body'] ?? ''));
    $res = support_add_message($pdo, $settings, $threadId, 'merchant', (int) $user['id'], (string) $business['name'], $body, false);
    if (!$res['ok']) {
        set_flash_message('error', (string) ($res['error'] ?? 'Could not send reply.'));
        redirect_to('/dashboard/support?thread=' . $threadId);
    }

    if (!empty($_FILES['attachment']) && (int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = support_store_attachment($_FILES['attachment'], $settings);
        if ($up['ok']) {
            $pdo->prepare(
                'INSERT INTO support_attachments (thread_id, message_id, stored_filename, original_name, mime_type, file_size, uploaded_by_role, created_at)
                 VALUES (:tid, :mid, :fn, :orig, :mime, :sz, :role, :now)'
            )->execute([
                ':tid' => $threadId,
                ':mid' => (int) $res['message_id'],
                ':fn' => (string) $up['filename'],
                ':orig' => (string) $up['original_name'],
                ':mime' => (string) $up['mime'],
                ':sz' => (int) $up['size'],
                ':role' => 'merchant',
                ':now' => gmdate('c'),
            ]);
        } else {
            set_flash_message('warning', 'Reply sent, but attachment was rejected: ' . (string) $up['error']);
            redirect_to('/dashboard/support?thread=' . $threadId);
        }
    }

    set_flash_message('success', 'Reply sent.');
    redirect_to('/dashboard/support?thread=' . $threadId);
};
