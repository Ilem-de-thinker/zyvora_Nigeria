<?php
declare(strict_types=1);

/**
 * Purpose: Display the sign-in form at GET /login.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/auth_login.php or redirects if already signed in.
 * Security notes: Issues a CSRF token for the login POST form.
 * Uses: render_view, redirect_to, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    if (!empty($_SESSION['user_id'])) {
        redirect_to('/dashboard');
    }

    $errors = $_SESSION['form_errors'] ?? [];
    $old = $_SESSION['form_old'] ?? [];
    unset($_SESSION['form_errors'], $_SESSION['form_old']);

    echo render_view((string) $settings['paths']['views'], 'auth_login', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Sign in — Zyvora NG',
        'csrfToken' => generate_csrf_token(),
        'errors' => is_array($errors) ? $errors : [],
        'old' => is_array($old) ? $old : [],
        'flashes' => get_flash_message(),
    ]);
};
