<?php
declare(strict_types=1);

/**
 * Purpose: Privately stream a support attachment from data/support/ at GET /support/attachment/{id}.
 * Inputs: $params['id'], optional $_GET['token'] for unauthenticated buyers/reporters.
 * Outputs: Streams file with nosniff + private no-store headers ONLY to authorized party/admin.
 * Security notes: Strict access scoping (matching random token, owning merchant business_id, or admin on permitted thread).
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $attId = (int) ($params['id'] ?? 0);
    $stmt = $pdo->prepare(
        'SELECT a.*, t.access_token, t.business_id, t.channel, t.is_escalated, t.user_id
         FROM support_attachments a
         JOIN support_threads t ON t.id = a.thread_id
         WHERE a.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $attId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        http_response_code(404);
        exit('Not found');
    }

    $allowed = false;
    $token = strtolower(trim((string) ($_GET['token'] ?? '')));
    if ($token !== '' && hash_equals((string) $row['access_token'], $token)) {
        $allowed = true;
    } elseif (!empty($_SESSION['user_id'])) {
        $uid = (int) $_SESSION['user_id'];
        $role = (string) ($_SESSION['user_role'] ?? '');
        if ($role === 'admin') {
            $allowed = support_admin_can_view_thread($pdo, [
                'id' => (int) $row['thread_id'],
                'channel' => (string) $row['channel'],
                'is_escalated' => (int) $row['is_escalated'],
            ], $uid);
        } elseif ($role === 'merchant') {
            $biz = get_user_business($pdo, $uid);
            if ($biz !== null && ((int) $biz['id'] === (int) ($row['business_id'] ?? -1) || (int) ($row['user_id'] ?? -1) === $uid)) {
                $allowed = true;
            }
        }
    }

    if (!$allowed) {
        http_response_code(403);
        exit('Forbidden');
    }

    $path = support_resolve_attachment_path($settings, (string) $row['stored_filename']);
    if ($path === null) {
        http_response_code(404);
        exit('File unavailable');
    }

    header('Content-Type: ' . (string) $row['mime_type']);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    header('Content-Disposition: inline; filename="' . basename((string) $row['original_name']) . '"');
    readfile($path);
    exit;
};
