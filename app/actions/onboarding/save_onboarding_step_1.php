<?php
declare(strict_types=1);

/**
 * Purpose: Save business type choice from onboarding step 1 at POST /onboarding/step-1.
 * Inputs: $_POST (type: 'store'|'business', csrf_token).
 * Outputs: Stores draft type in session and redirects to /onboarding/step-2.
 * Security notes: Guarded by require_login(), verify_post_csrf(), and strict allowlist.
 * Uses: require_login, verify_post_csrf, get_user_business, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $user = require_login($pdo);
    verify_post_csrf($settings);

    if (get_user_business($pdo, $user['id']) !== null) {
        redirect_to('/dashboard');
    }

    $type = strtolower(trim((string) ($_POST['type'] ?? '')));
    if (!in_array($type, ['store', 'business'], true)) {
        $_SESSION['form_errors'] = ['type' => 'Please choose either Store or Business.'];
        redirect_to('/onboarding/step-1');
    }

    if (!isset($_SESSION['onboarding']) || !is_array($_SESSION['onboarding'])) {
        $_SESSION['onboarding'] = [];
    }
    $_SESSION['onboarding']['type'] = $type;

    redirect_to('/onboarding/step-2');
};
