<?php
declare(strict_types=1);

/**
 * Purpose: Display the choose-new-password form at GET /reset-password?token=...
 * Inputs: $_GET['token'].
 * Outputs: Renders app/views/auth_reset_password.php or redirects when token format is missing.
 * Security notes: Issues a CSRF token and passes only the token value back into the form escaped.
 * Uses: render_view, generate_csrf_token, get_flash_message, set_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $token = trim((string) ($_GET['token'] ?? ''));

    if ($token === '') {
        set_flash_message('error', 'That password reset link is invalid or has expired.');
        redirect_to('/forgot-password');
    }

    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);

    echo render_view((string) $settings['paths']['views'], 'auth_reset_password', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Reset password — Zyvora NG',
        'csrfToken' => generate_csrf_token(),
        'token' => $token,
        'errors' => is_array($errors) ? $errors : [],
        'flashes' => get_flash_message(),
    ]);
};
