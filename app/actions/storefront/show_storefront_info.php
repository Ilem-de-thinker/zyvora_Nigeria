<?php
declare(strict_types=1);

/**
 * Purpose: Render dedicated storefront pages for wishlist, basket, delivery & returns, policies, and FAQ.
 * Inputs: $settings, $pdo, $params (['slug' => string]).
 * Outputs: Renders storefront/info_page.php or 404.
 * Security notes: Scoped by business_id; published settings only; escapes all values.
 * Uses: get_storefront_business, load_page_settings, build_theme_tokens, cache_page_css, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $found = get_storefront_business($pdo, $slug);
    $viewsDir = (string) $settings['paths']['views'];
    if ($found === null) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Store not found']);
        return;
    }

    $business = $found['business'];
    $bid = (int) $business['id'];
    $loaded = load_page_settings($pdo, $business, 'published');
    $pageSettings = $loaded['data'];
    $themeCss = cache_page_css((string) $settings['paths']['root'], $bid, $pageSettings);
    $theme = build_theme_tokens($pageSettings);
    $categories = get_storefront_categories($pdo, $bid);

    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
    $section = match (true) {
        str_ends_with($path, '/wishlist') => 'wishlist',
        str_ends_with($path, '/basket') => 'basket',
        str_ends_with($path, '/delivery-returns') => 'delivery-returns',
        str_ends_with($path, '/policies') => 'policies',
        default => 'faq',
    };

    $titles = [
        'wishlist' => 'Saved items',
        'basket' => 'Your basket',
        'delivery-returns' => 'Delivery & returns',
        'policies' => 'Store policies',
        'faq' => 'Frequently asked questions',
    ];

    $upsells = $section === 'basket' ? search_products_catalog($pdo, $bid, ['per_page' => 4, 'sort' => 'featured'])['items'] : [];

    echo render_view($viewsDir, 'storefront/info_page', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'categories' => $categories,
        'infoPage' => $section,
        'pageHeading' => $titles[$section],
        'infoSection' => $section,
        'infoTitle' => $titles[$section],
        'upsells' => $upsells,
        'activePage' => $section === 'delivery-returns' ? 'delivery' : $section,
        'appUrl' => rtrim((string) $settings['app_url'], '/'),
        'seoTitle' => $titles[$section] . ' — ' . (string) $business['name'],
        'canonicalUrl' => rtrim((string) $settings['app_url'], '/') . '/' . $slug . '/' . $section,
    ]);
};
