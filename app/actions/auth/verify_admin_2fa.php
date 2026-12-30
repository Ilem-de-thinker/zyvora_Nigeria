<?php
declare(strict_types=1);

/**
 * Purpose: Verify a submitted 6-digit TOTP code during admin login at POST /login/2fa.
 * Inputs: $settings (array), $pdo (PDO), $_POST (csrf_token, code).
 * Outputs: Completes login with session_regenerate_id(true) and redirects to /admin (or back on invalid code).
 * Security notes: CSRF check, rate limiting, constant-time verify_totp_code(), clears pending_2fa_user_id only on success/expiry.
 * Uses: verify_post_csrf, check_rate_limit, verify_totp_code, redirect_to, set_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    verify_post_csrf($settings);

    $pendingId = (int) ($_SESSION['pending_2fa_user_id'] ?? 0);
    $pendingAt = (int) ($_SESSION['pending_2fa_at'] ?? 0);
    if ($pendingId <= 0 || ($pendingAt > 0 && time() - $pendingAt > 300)) {
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_at']);
        set_flash_message('error', 'Your sign-in session expired. Please sign in again.');
        redirect_to('/login');
    }

    if (!check_rate_limit($pdo, 'login_2fa', 'u:' . $pendingId, 6, 300)) {
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_at']);
        set_flash_message('error', 'Too many verification attempts. Please sign in again.');
        redirect_to('/login');
    }

    $stmt = $pdo->prepare(
        "SELECT id, name, role, status, totp_secret, totp_enabled FROM users WHERE id = :id AND status = 'active' LIMIT 1"
    );
    $stmt->execute([':id' => $pendingId]);
    $user = $stmt->fetch();

    if (!is_array($user) || (int) ($user['totp_enabled'] ?? 0) !== 1 || empty($user['totp_secret'])) {
        unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_at']);
        redirect_to('/login');
    }

    if (!verify_totp_code((string) $user['totp_secret'], (string) ($_POST['code'] ?? ''))) {
        set_flash_message('error', 'Invalid 6-digit authentication code. Please try again.');
        redirect_to('/login/2fa');
    }

    unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_at']);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = (string) $user['role'];
    $_SESSION['user_name'] = (string) $user['name'];

    redirect_to((string) $user['role'] === 'admin' ? '/admin' : '/dashboard');
};
