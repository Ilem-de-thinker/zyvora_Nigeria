<?php
declare(strict_types=1);

/**
 * Purpose: Display the isolated buyer checkout page at GET /{slug}/checkout for eligible verified stores.
 * Inputs: $settings (array), $pdo (PDO), $params['slug'].
 * Outputs: Renders storefront/checkout.php, 404 if store missing, or 403 unavailable page if unverified/suspended/disabled.
 * Security notes: Re-checks live KYC, active status, admin kill switch, subscription, and subaccount via is_store_payment_eligible(); never leaks subaccount code.
 * Uses: get_storefront_business, get_storefront_categories, get_storefront_theme, is_store_payment_eligible, generate_csrf_token, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = strtolower(trim((string) ($params['slug'] ?? '')));
    $found = get_storefront_business($pdo, $slug);
    $viewsDir = (string) $settings['paths']['views'];

    if ($found === null) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', [
            'appName' => (string) $settings['app_name'],
            'pageTitle' => 'Store not found',
        ]);
        return;
    }

    $business = $found['business'];
    $guard = require_payments_allowed($pdo, (int) $business['id'], true, true);
    if ($found['unavailable'] || !$guard['allowed']) {
        http_response_code(403);
        echo render_view($viewsDir, 'storefront/unavailable', [
            'storeName' => (string) $business['name'],
            'reason' => $found['unavailable']
                ? (string) $found['reason']
                : ($guard['reason'] !== '' ? $guard['reason'] : 'Online checkout is not enabled for this store right now. You can still order on WhatsApp.'),
            'whatsappNumber' => (string) ($business['whatsapp_number'] ?? ''),
        ]);
        return;
    }

    $categories = get_storefront_categories($pdo, (int) $business['id']);
    $loaded = load_page_settings($pdo, $business, 'published');
    $pageSettings = $loaded['data'];
    $themeCss = cache_page_css((string) $settings['paths']['root'], (int) $business['id'], $pageSettings);
    $theme = build_theme_tokens($pageSettings);

    echo render_view($viewsDir, 'storefront/checkout', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'categories' => $categories,
        'delivery' => get_delivery_options($business),
        'activePage' => 'checkout',
        'seoTitle' => 'Checkout — ' . (string) $business['name'],
        'csrfToken' => generate_csrf_token(),
        'checkoutError' => (string) ($_GET['error'] ?? ''),
    ]);
};
