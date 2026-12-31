<?php
declare(strict_types=1);

/**
 * Purpose: Verify a new user's email token at GET /verify-email and activate any draft business they own.
 * Inputs: $settings (array), $pdo (PDO), $_GET['token'] (hex token).
 * Outputs: Marks email_verified_at, activates draft business, marks token used, redirects to /dashboard or /login.
 * Security notes: Looks up only SHA-256 hash of token, enforces expiry and single-use atomically.
 * Uses: email_verifications, users, businesses tables, redirect_to, set_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $token = trim((string) ($_GET['token'] ?? ''));
    if ($token === '' || !ctype_xdigit($token) || strlen($token) < 32) {
        set_flash_message('error', 'That verification link is invalid.');
        redirect_to('/login');
    }

    $hash = hash('sha256', $token);
    $stmt = $pdo->prepare(
        'SELECT id, user_id, expires_at, used_at FROM email_verifications WHERE token_hash = :hash LIMIT 1'
    );
    $stmt->execute([':hash' => $hash]);
    $row = $stmt->fetch();

    if (!is_array($row) || $row['used_at'] !== null) {
        set_flash_message('error', 'That verification link has already been used or does not exist.');
        redirect_to('/login');
    }

    $expires = strtotime((string) $row['expires_at']);
    if ($expires === false || $expires < time()) {
        set_flash_message('error', 'That verification link has expired. Sign in to request a new link.');
        redirect_to('/login');
    }

    $now = gmdate('c');
    $userId = (int) $row['user_id'];

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE email_verifications SET used_at = :now WHERE id = :id AND used_at IS NULL')
            ->execute([':now' => $now, ':id' => (int) $row['id']]);
        $pdo->prepare('UPDATE users SET email_verified_at = :email_verified_at, updated_at = :updated_at WHERE id = :uid')
            ->execute([':email_verified_at' => $now, ':updated_at' => $now, ':uid' => $userId]);
        $pdo->prepare("UPDATE businesses SET status = 'active', account_status = 'active', updated_at = :now WHERE user_id = :uid AND status = 'draft'")
            ->execute([':now' => $now, ':uid' => $userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        write_log((string) $settings['paths']['logs'], 'ERROR', 'Email verification failed', ['error' => $e->getMessage()]);
        set_flash_message('error', 'Could not verify your email right now. Please try again.');
        redirect_to('/login');
    }

    set_flash_message('success', 'Your email address is verified. Your page can now go live.');
    redirect_to(!empty($_SESSION['user_id']) ? '/dashboard' : '/login');
};
