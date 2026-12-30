<?php
declare(strict_types=1);

/**
 * Purpose: Enable or disable optional TOTP 2FA for the authenticated admin at POST /admin/security/2fa.
 * Inputs: $settings (array), $pdo (PDO), $_POST (csrf_token, mode=enable|disable, code, password).
 * Outputs: Verifies TOTP code (on enable) or current password (on disable), updates users row, redirects to /admin/security.
 * Security notes: Guarded by require_admin() + CSRF; constant-time verify_totp_code(); clears setup secret from session after enabling.
 * Uses: require_admin, verify_post_csrf, verify_totp_code, log_admin_action, redirect_to, set_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $mode = (string) ($_POST['mode'] ?? '');
    $userId = (int) $admin['id'];

    if ($mode === 'enable') {
        $secret = (string) ($_SESSION['admin_2fa_setup_secret'] ?? '');
        $code = (string) ($_POST['code'] ?? '');
        if ($secret === '' || !verify_totp_code($secret, $code)) {
            set_flash_message('error', 'That 6-digit code did not match. Please try again.');
            redirect_to('/admin/security');
        }
        $pdo->prepare('UPDATE users SET totp_secret = :secret, totp_enabled = 1, updated_at = :now WHERE id = :id')
            ->execute([':secret' => $secret, ':now' => gmdate('c'), ':id' => $userId]);
        unset($_SESSION['admin_2fa_setup_secret']);
        if (function_exists('log_admin_action')) {
            log_admin_action($pdo, $userId, 'security.2fa_enabled', 'user', $userId, []);
        }
        set_flash_message('success', 'Two-factor authentication is now enabled for your admin account.');
        redirect_to('/admin/security');
    }

    if ($mode === 'disable') {
        $password = (string) ($_POST['password'] ?? '');
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $hash = (string) ($stmt->fetchColumn() ?: '');
        if ($password === '' || !password_verify($password, $hash)) {
            set_flash_message('error', 'Current password is incorrect.');
            redirect_to('/admin/security');
        }
        $pdo->prepare('UPDATE users SET totp_secret = NULL, totp_enabled = 0, updated_at = :now WHERE id = :id')
            ->execute([':now' => gmdate('c'), ':id' => $userId]);
        if (function_exists('log_admin_action')) {
            log_admin_action($pdo, $userId, 'security.2fa_disabled', 'user', $userId, []);
        }
        set_flash_message('success', 'Two-factor authentication has been turned off.');
        redirect_to('/admin/security');
    }

    set_flash_message('error', 'Invalid 2FA action.');
    redirect_to('/admin/security');
};
