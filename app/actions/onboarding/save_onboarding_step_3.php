<?php
declare(strict_types=1);

/**
 * Purpose: Finish onboarding step 3, resize optional logo upload, create the business row, and open /dashboard.
 * Inputs: $_POST (brand_color, csrf_token) and optional $_FILES['logo'].
 * Outputs: Inserts businesses row, clears onboarding session draft, redirects to /dashboard.
 * Security notes: Guarded by require_login() + CSRF; validates hex colour; verifies MIME/size/re-encodes logo via resize_image().
 * Uses: require_login, verify_post_csrf, get_user_business, make_slug, normalize_ng_phone, resize_image, redirect_to.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $user = require_login($pdo);
    verify_post_csrf($settings);

    if (get_user_business($pdo, $user['id']) !== null) {
        redirect_to('/dashboard');
    }

    $draft = is_array($_SESSION['onboarding'] ?? null) ? $_SESSION['onboarding'] : [];
    if (empty($draft['type']) || empty($draft['name']) || empty($draft['slug']) || empty($draft['whatsapp_number'])) {
        redirect_to('/onboarding/step-2');
    }

    $brandColor = strtolower(trim((string) ($_POST['brand_color'] ?? '#1d352d')));
    if (preg_match('/^#[0-9a-f]{6}$/', $brandColor) !== 1) {
        $brandColor = '#1d352d';
    }

    // Re-check slug availability right before INSERT in case another merchant claimed it mid-wizard.
    $reservedSlugs = require (string) $settings['paths']['root'] . '/app/config/reserved_slugs.php';
    $slugResult = make_slug((string) $draft['slug'], $reservedSlugs);
    $slug = $slugResult['slug'];
    $phone = normalize_ng_phone((string) $draft['whatsapp_number']);

    if ($slug === '' || $slugResult['is_reserved'] || $phone === null) {
        set_flash_message('error', 'Please review your business link and WhatsApp number.');
        redirect_to('/onboarding/step-2');
    }

    $existing = $pdo->prepare('SELECT id FROM businesses WHERE slug = :slug LIMIT 1');
    $existing->execute([':slug' => $slug]);
    if ($existing->fetch() !== false) {
        $_SESSION['form_errors'] = ['slug' => 'That link name was just taken. Please pick another.'];
        redirect_to('/onboarding/step-2');
    }

    // Optional logo upload: verify real MIME bytes, cap size, and re-encode under a random filename.
    $logoPath = null;
    $upload = $_FILES['logo'] ?? null;
    if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $_SESSION['form_errors'] = ['logo' => 'Logo upload failed. Please try a smaller image.'];
            redirect_to('/onboarding/step-3');
        }

        $resized = resize_image(
            (string) $upload['tmp_name'],
            (string) $settings['paths']['uploads'],
            600,
            (int) $settings['uploads']['max_bytes'],
            (array) $settings['uploads']['allowed_mimes']
        );

        if (!$resized['ok'] || $resized['filename'] === null) {
            $_SESSION['form_errors'] = ['logo' => $resized['error'] ?? 'Invalid logo image.'];
            redirect_to('/onboarding/step-3');
        }

        $logoPath = '/uploads/' . $resized['filename'];
    }

    $now = gmdate('c');
    $insert = $pdo->prepare(
        'INSERT INTO businesses
            (user_id, type, slug, name, category, whatsapp_number, brand_color, font_choice, bg_tone, delivery_mode, pickup_enabled, delivery_flat_fee_kobo, currency_symbol, whatsapp_clicks, is_online_only, locations_json, service_areas_text, default_language, logo_path, plan, account_status, kyc_status, status, created_at, updated_at)
         VALUES
            (:user_id, :type, :slug, :name, :category, :whatsapp_number, :brand_color, :font_choice, :bg_tone, :delivery_mode, :pickup_enabled, :delivery_flat_fee_kobo, :currency_symbol, :whatsapp_clicks, :is_online_only, :locations_json, :service_areas_text, :default_language, :logo_path, :plan, :account_status, :kyc_status, :status, :created_at, :updated_at)'
    );
    $insert->execute([
        ':user_id' => $user['id'],
        ':type' => (string) $draft['type'],
        ':slug' => $slug,
        ':name' => (string) $draft['name'],
        ':category' => (string) ($draft['category'] ?? ''),
        ':whatsapp_number' => $phone,
        ':brand_color' => $brandColor,
        ':font_choice' => 'editorial',
        ':bg_tone' => 'warm',
        ':delivery_mode' => 'flat',
        ':pickup_enabled' => 1,
        ':delivery_flat_fee_kobo' => 0,
        ':currency_symbol' => '₦',
        ':whatsapp_clicks' => 0,
        ':is_online_only' => 0,
        ':locations_json' => '[]',
        ':service_areas_text' => '',
        ':default_language' => 'en',
        ':logo_path' => $logoPath,
        ':plan' => 'starter',
        ':account_status' => 'active',
        ':kyc_status' => 'not_started',
        ':status' => 'active',
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);

    unset($_SESSION['onboarding']);
    set_flash_message(
        'success',
        'Your Starter store is live! Share your link right away, and verify your identity whenever you want to accept online payments.'
    );
    redirect_to('/dashboard');
};
