<?php
declare(strict_types=1);

/**
 * Purpose: Display the password reset request form at GET /forgot-password.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/auth_forgot_password.php.
 * Security notes: Issues a CSRF token for the POST request.
 * Uses: render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    echo render_view((string) $settings['paths']['views'], 'auth_forgot_password', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Forgot password — Zyvora NG',
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
