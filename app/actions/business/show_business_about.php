<?php
declare(strict_types=1);

/**
 * Purpose: Render the About page for a Business-type merchant at GET /{slug}/about.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]).
 * Outputs: Renders business/about.php, storefront/unavailable.php (503), or 404.
 * Security notes: Prepared statements scoped by business_id; escaped output.
 * Uses: get_public_business, get_business_sections, get_business_steps, get_business_testimonials, get_storefront_theme, generate_csrf_token.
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

    $appUrl = rtrim((string) $settings['app_url'], '/');
    echo render_view($viewsDir, 'business/about', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'sections' => get_business_sections($business),
        'steps' => get_business_steps($business),
        'testimonials' => get_business_testimonials($business),
        'csrfToken' => generate_csrf_token(),
        'appUrl' => $appUrl,
        'activePage' => 'about',
        'seoTitle' => 'About — ' . (string) $business['name'],
        'seoDescription' => mb_substr(trim((string) ($business['about_text'] ?: $business['tagline'] ?: '')), 0, 155),
        'seoImage' => $business['cover_path'] ? $appUrl . (string) $business['cover_path'] : '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'] . '/about',
    ]);
};
