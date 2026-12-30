<?php
declare(strict_types=1);

/**
 * Purpose: Render a single service detail page at GET /{slug}/service/{serviceSlug}.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string, 'serviceSlug' => string]).
 * Outputs: Renders business/service.php, storefront/unavailable.php (503), or 404.
 * Security notes: Prepared statements scoped to business_id; escapes all output; CSRF token for enquiry modal.
 * Uses: get_public_business, get_business_service, get_business_services, get_business_sections, get_storefront_theme, generate_csrf_token.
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
    $service = get_business_service($pdo, $businessId, (string) ($params['serviceSlug'] ?? ''));
    if ($service === null) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', [
            'appName' => (string) $business['name'],
            'pageTitle' => 'Service not found',
            'errorCode' => '404',
            'errorHeading' => 'Service not found',
            'errorMessage' => 'This service is no longer available.',
        ]);
        return;
    }

    $allServices = get_business_services($pdo, $businessId, false, 12);
    $related = array_values(array_filter(
        $allServices,
        static fn(array $item): bool => (int) $item['id'] !== (int) $service['id']
    ));
    $related = array_slice($related, 0, 3);

    $appUrl = rtrim((string) $settings['app_url'], '/');
    $canonical = $appUrl . '/' . (string) $business['slug'] . '/service/' . (string) $service['slug'];
    $seoImage = !empty($service['image_path'])
        ? $appUrl . (string) $service['image_path']
        : ($business['cover_path'] ? $appUrl . (string) $business['cover_path'] : '');

    $serviceVariants = get_service_variants($pdo, $businessId, (int) $service['id']);

    echo render_view($viewsDir, 'business/service', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'sections' => get_business_sections($business),
        'service' => $service,
        'services' => $allServices,
        'serviceVariants' => $serviceVariants,
        'related' => $related,
        'csrfToken' => generate_csrf_token(),
        'appUrl' => $appUrl,
        'activePage' => 'services',
        'seoTitle' => (string) $service['name'] . ' — ' . (string) $business['name'],
        'seoDescription' => mb_substr(trim((string) ($service['description'] ?? '')), 0, 155),
        'seoImage' => $seoImage,
        'canonicalUrl' => $canonical,
    ]);
};
