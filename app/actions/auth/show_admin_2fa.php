<?php
declare(strict_types=1);

/**
 * Purpose: Render the admin 2FA verification challenge page at GET /login/2fa.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders auth_2fa.php when pending_2fa_user_id is present in session, otherwise redirects to /login.
 * Security notes: Never authenticates user until valid TOTP code passes POST /login/2fa.
 * Uses: render_view, generate_csrf_token, get_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    if (empty($_SESSION['pending_2fa_user_id'])) {
        redirect_to('/login');
    }

    echo render_view((string) $settings['paths']['views'], 'auth_2fa', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Two-factor verification — Zyvora NG',
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
