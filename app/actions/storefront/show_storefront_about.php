<?php
declare(strict_types=1);

/**
 * Purpose: Render the storefront About page at GET /{slug}/about.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]).
 * Outputs: Renders storefront/about.php, unavailable view, or 404.
 * Security notes: Prepared statements scoped to business_id; escaped output.
 * Uses: get_storefront_business, get_storefront_categories, get_storefront_theme.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $public = get_public_business($pdo, $slug);
    if ($public !== null && (string) $public['business']['type'] === 'business') {
        $handler = require (string) $settings['paths']['root'] . '/app/actions/business/show_business_about.php';
        $handler($settings, $pdo, $params);
        return;
    }

    $found = get_storefront_business($pdo, $slug);
    $viewsDir = (string) $settings['paths']['views'];
    if ($found === null) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Store not found', 'errorCode' => '404', 'errorHeading' => 'Store not found', 'errorMessage' => 'We could not find a store at that link.']);
        return;
    }
    $business = $found['business'];
    $loaded = load_page_settings($pdo, $business, 'published');
    $pageSettings = $loaded['data'];
    $themeCss = cache_page_css((string) $settings['paths']['root'], (int) $business['id'], $pageSettings);
    $theme = build_theme_tokens($pageSettings);
    if ($found['unavailable']) {
        http_response_code(503);
        echo render_view($viewsDir, 'storefront/unavailable', ['business' => $business, 'theme' => $theme, 'reason' => $found['reason']]);
        return;
    }
    $appUrl = rtrim((string) $settings['app_url'], '/');
    echo render_view($viewsDir, 'storefront/about', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'categories' => get_storefront_categories($pdo, (int) $business['id']),
        'appUrl' => $appUrl,
        'activePage' => 'about',
        'seoTitle' => 'About — ' . (string) $business['name'],
        'seoDescription' => mb_substr(trim((string) ($business['about_text'] ?: $business['tagline'] ?: '')), 0, 155),
        'seoImage' => $business['cover_path'] ? $appUrl . (string) $business['cover_path'] : '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'] . '/about',
    ]);
};
