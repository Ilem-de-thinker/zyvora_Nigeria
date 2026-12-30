<?php
declare(strict_types=1);

/**
 * Purpose: Display the merchant registration form at GET /register.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/auth_register.php or redirects if already signed in.
 * Security notes: Issues a CSRF token for the registration POST form.
 * Uses: app/lib/http/render_view.php, app/lib/http/redirect_to.php, app/lib/security/generate_csrf_token.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    if (!empty($_SESSION['user_id'])) {
        redirect_to('/dashboard');
    }

    $errors = $_SESSION['form_errors'] ?? [];
    $old = $_SESSION['form_old'] ?? [];
    unset($_SESSION['form_errors'], $_SESSION['form_old']);

    echo render_view((string) $settings['paths']['views'], 'auth_register', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Create account — Zyvora NG',
        'csrfToken' => generate_csrf_token(),
        'errors' => is_array($errors) ? $errors : [],
        'old' => is_array($old) ? $old : [],
        'flashes' => get_flash_message(),
    ]);
};
