<?php
declare(strict_types=1);

/**
 * Purpose: Display onboarding step 2 — business name, slug, Nigerian WhatsApp number, and category.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/onboarding_step_2.php or redirects to step 1 / dashboard.
 * Security notes: Guarded by require_login(); issues CSRF token.
 * Uses: require_login, get_user_business, render_view, generate_csrf_token, get_flash_message, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $user = require_login($pdo);
    if (get_user_business($pdo, $user['id']) !== null) {
        redirect_to('/dashboard');
    }

    $draft = is_array($_SESSION['onboarding'] ?? null) ? $_SESSION['onboarding'] : [];
    if (empty($draft['type'])) {
        redirect_to('/onboarding/step-1');
    }

    $categories = $draft['type'] === 'store'
        ? ['Fashion & Apparel', 'Food & Drinks', 'Beauty & Skincare', 'Electronics & Gadgets', 'Home & Living', 'Other']
        : ['Consulting & Coaching', 'Design & Creative', 'Beauty & Salon', 'Events & Photography', 'Repairs & Maintenance', 'Other'];

    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);

    echo render_view((string) $settings['paths']['views'], 'onboarding_step_2', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Step 2 of 3 — Business details — Zyvora NG',
        'csrfToken' => generate_csrf_token(),
        'draft' => $draft,
        'categories' => $categories,
        'errors' => is_array($errors) ? $errors : [],
        'flashes' => get_flash_message(),
    ]);
};
