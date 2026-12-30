<?php
declare(strict_types=1);

/**
 * Purpose: Render the Contact form page at GET /contact.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_contact.php with CSRF token and any prior validation errors.
 * Security notes: Issues CSRF token for POST /contact.
 * Uses: render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $errors = $_SESSION['form_errors'] ?? [];
    $old = $_SESSION['form_old'] ?? [];
    unset($_SESSION['form_errors'], $_SESSION['form_old']);

    echo render_view((string) $settings['paths']['views'], 'page_contact', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Contact — Zyvora NG',
        'csrfToken' => generate_csrf_token(),
        'errors' => is_array($errors) ? $errors : [],
        'old' => is_array($old) ? $old : [],
        'flashes' => get_flash_message(),
    ]);
};
