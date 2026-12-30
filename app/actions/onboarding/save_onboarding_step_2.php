<?php
declare(strict_types=1);

/**
 * Purpose: Validate and save business details from onboarding step 2 at POST /onboarding/step-2.
 * Inputs: $_POST (name, slug, whatsapp_number, category, csrf_token).
 * Outputs: Stores draft details in session and redirects to /onboarding/step-3.
 * Security notes: Guarded by require_login() + CSRF; enforces reserved slug list, uniqueness, and 234 phone normalization.
 * Uses: require_login, verify_post_csrf, get_user_business, validate_input, make_slug, normalize_ng_phone, reserved_slugs.
 */

use Respect\Validation\Validator as v;

return static function (array $settings, PDO $pdo, array $params = []): void {
    $user = require_login($pdo);
    verify_post_csrf($settings);

    if (get_user_business($pdo, $user['id']) !== null) {
        redirect_to('/dashboard');
    }

    $draft = is_array($_SESSION['onboarding'] ?? null) ? $_SESSION['onboarding'] : [];
    if (empty($draft['type'])) {
        redirect_to('/onboarding/step-1');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $rawSlug = trim((string) ($_POST['slug'] ?? ''));
    $rawPhone = trim((string) ($_POST['whatsapp_number'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));

    $errors = validate_input(
        ['name' => $name, 'category' => $category],
        [
            'name' => ['rule' => v::stringType()->length(2, 100), 'message' => 'Please enter your business name (2–100 characters).'],
            'category' => ['rule' => v::stringType()->length(2, 60), 'message' => 'Please select a category.'],
        ]
    );

    $reservedSlugs = require (string) $settings['paths']['root'] . '/app/config/reserved_slugs.php';
    $slugResult = make_slug($rawSlug !== '' ? $rawSlug : $name, $reservedSlugs);
    $slug = $slugResult['slug'];

    if ($slug === '' || strlen($slug) < 3) {
        $errors['slug'] = 'Choose a link name of at least 3 letters or numbers.';
    } elseif ($slugResult['is_reserved']) {
        $errors['slug'] = 'That link name is reserved. Please pick another.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM businesses WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        if ($stmt->fetch() !== false) {
            $errors['slug'] = 'That link name is already taken. Please try another.';
        }
    }

    $normalizedPhone = normalize_ng_phone($rawPhone);
    if ($normalizedPhone === null) {
        $errors['whatsapp_number'] = 'Enter a valid Nigerian WhatsApp number (e.g., 08012345678 or +2348012345678).';
    }

    // Preserve submitted draft values so merchants do not retype fields on validation failure.
    $_SESSION['onboarding'] = array_merge($draft, [
        'name' => $name,
        'slug' => $slug,
        'whatsapp_number' => $normalizedPhone ?? $rawPhone,
        'category' => $category,
    ]);

    if ($errors !== []) {
        $_SESSION['form_errors'] = $errors;
        redirect_to('/onboarding/step-2');
    }

    redirect_to('/onboarding/step-3');
};
