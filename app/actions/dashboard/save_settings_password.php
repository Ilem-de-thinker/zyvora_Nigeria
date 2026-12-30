<?php
declare(strict_types=1);

/**
 * Purpose: Set initial password for Google-only users or change password for password-enabled merchants at POST /dashboard/settings/password.
 * Inputs: $_POST (current_password optional when has_password=0, new_password, confirm_password, csrf_token).
 * Outputs: Updates password_hash using PASSWORD_DEFAULT, sets has_password=1, regenerates session ID, redirects to /dashboard/settings.
 * Security notes: CSRF check, verifies current password via password_verify() whenever has_password=1, minimum 8 chars, never logs passwords.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user] = require_merchant($pdo);
    verify_post_csrf($settings);

    $current = (string) ($_POST['current_password'] ?? '');
    $next = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (strlen($next) < 8 || $next !== $confirm) {
        set_flash_message('error', 'New password must be at least 8 characters and match confirmation.');
        redirect_to('/dashboard/settings');
    }

    $stmt = $pdo->prepare('SELECT password_hash, has_password FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $user['id']]);
    $row = $stmt->fetch() ?: [];
    $hash = (string) ($row['password_hash'] ?? '');
    $hasPassword = (int) ($row['has_password'] ?? 1) === 1;

    if ($hasPassword && ($hash === '' || !password_verify($current, $hash))) {
        set_flash_message('error', 'Your current password is incorrect.');
        redirect_to('/dashboard/settings');
    }

    $pdo->prepare('UPDATE users SET password_hash = :hash, has_password = 1, updated_at = :now WHERE id = :id')
        ->execute([':hash' => password_hash($next, PASSWORD_DEFAULT), ':now' => gmdate('c'), ':id' => (int) $user['id']]);
    session_regenerate_id(true);

    set_flash_message('success', $hasPassword ? 'Password changed successfully.' : 'Password added. You can now sign in with email or Google.');
    redirect_to('/dashboard/settings');
};
