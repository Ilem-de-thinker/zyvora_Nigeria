<?php
declare(strict_types=1);

/**
 * Purpose: Display onboarding step 3 — brand colour swatches, custom picker, and optional logo upload.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/onboarding_step_3.php or redirects to earlier steps / dashboard.
 * Security notes: Guarded by require_login(); issues CSRF token.
 * Uses: require_login, get_user_business, render_view, generate_csrf_token, get_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $user = require_login($pdo);
    if (get_user_business($pdo, $user['id']) !== null) {
        redirect_to('/dashboard');
    }

    $draft = is_array($_SESSION['onboarding'] ?? null) ? $_SESSION['onboarding'] : [];
    if (empty($draft['type']) || empty($draft['name']) || empty($draft['slug']) || empty($draft['whatsapp_number'])) {
        redirect_to('/onboarding/step-2');
    }

    $swatches = [
        '#1d352d' => 'Forest',
        '#1f2933' => 'Charcoal',
        '#6b3a2e' => 'Terracotta',
        '#2c4257' => 'Slate Blue',
        '#7a5c2e' => 'Bronze',
        '#4a3f35' => 'Espresso',
    ];

    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);

    echo render_view((string) $settings['paths']['views'], 'onboarding_step_3', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Step 3 of 3 — Brand style — Zyvora NG',
        'csrfToken' => generate_csrf_token(),
        'draft' => $draft,
        'swatches' => $swatches,
        'errors' => is_array($errors) ? $errors : [],
        'flashes' => get_flash_message(),
    ]);
};
