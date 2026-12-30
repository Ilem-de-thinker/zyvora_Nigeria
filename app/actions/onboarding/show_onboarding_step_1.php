<?php
declare(strict_types=1);

/**
 * Purpose: Display onboarding step 1 — choose business type (Store or Business).
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/onboarding_step_1.php or redirects to /dashboard if business already exists.
 * Security notes: Guarded by require_login(); issues CSRF token.
 * Uses: require_login, get_user_business, render_view, generate_csrf_token, get_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $user = require_login($pdo);
    if (get_user_business($pdo, $user['id']) !== null) {
        redirect_to('/dashboard');
    }

    $selected = (string) ($_SESSION['onboarding']['type'] ?? '');
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);

    echo render_view((string) $settings['paths']['views'], 'onboarding_step_1', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Step 1 of 3 — Business type — Zyvora NG',
        'csrfToken' => generate_csrf_token(),
        'selectedType' => $selected,
        'errors' => is_array($errors) ? $errors : [],
        'flashes' => get_flash_message(),
    ]);
};
