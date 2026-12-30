<?php
declare(strict_types=1);

/**
 * Purpose: Render the full services list for a Business-type merchant at GET /{slug}/services.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]).
 * Outputs: Renders business/services.php, storefront/unavailable.php (503), or 404.
 * Security notes: Scoped to business_id; active services only; CSRF token generated for enquiry modal.
 * Uses: get_public_business, get_business_services, get_business_sections, get_storefront_theme, generate_csrf_token.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $found = get_public_business($pdo, (string) ($params['slug'] ?? ''));
    $viewsDir = (string) $settings['paths']['views'];

    if ($found === null || (string) $found['business']['type'] !== 'business') {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', [
            'appName' => (string) $settings['app_name'],
            'pageTitle' => 'Page not found',
            'errorCode' => '404',
            'errorHeading' => 'Business not found',
            'errorMessage' => 'We could not find a business page at that link.',
        ]);
        return;
    }

    $business = $found['business'];
    $loaded = load_page_settings($pdo, $business, 'published');
    $pageSettings = $loaded['data'];
    $themeCss = cache_page_css((string) $settings['paths']['root'], (int) $business['id'], $pageSettings);
    $theme = build_theme_tokens($pageSettings);

    if ($found['unavailable']) {
        http_response_code(503);
        echo render_view($viewsDir, 'storefront/unavailable', [
            'business' => $business,
            'theme' => $theme,
            'reason' => $found['reason'],
        ]);
        return;
    }

    $businessId = (int) $business['id'];
    $appUrl = rtrim((string) $settings['app_url'], '/');
    echo render_view($viewsDir, 'business/services', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'sections' => get_business_sections($business),
        'services' => get_business_services($pdo, $businessId, false, 60),
        'serviceVariantCounts' => get_service_variant_counts($pdo, $businessId),
        'serviceVariantPreviews' => get_service_variant_previews($pdo, $businessId),
        'csrfToken' => generate_csrf_token(),
        'appUrl' => $appUrl,
        'activePage' => 'services',
        'seoTitle' => 'Services — ' . (string) $business['name'],
        'seoDescription' => mb_substr(trim((string) ($business['tagline'] ?? '')), 0, 155),
        'seoImage' => $business['cover_path'] ? $appUrl . (string) $business['cover_path'] : '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'] . '/services',
    ]);
};
