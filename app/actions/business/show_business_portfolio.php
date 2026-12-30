<?php
declare(strict_types=1);

/**
 * Purpose: Render the filterable portfolio gallery with lightbox at GET /{slug}/portfolio.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]), $_GET['category'].
 * Outputs: Renders business/portfolio.php, storefront/unavailable.php (503), or 404.
 * Security notes: Filter value matched strictly via prepared statement; outputs escaped.
 * Uses: get_public_business, get_business_portfolio, get_portfolio_categories, get_business_sections, get_storefront_theme, generate_csrf_token.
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
    $categories = get_portfolio_categories($pdo, $businessId);
    $activeCategory = trim((string) ($_GET['category'] ?? ''));
    if ($activeCategory !== '' && !in_array($activeCategory, $categories, true)) {
        $activeCategory = '';
    }

    $appUrl = rtrim((string) $settings['app_url'], '/');
    echo render_view($viewsDir, 'business/portfolio', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'sections' => get_business_sections($business),
        'categories' => $categories,
        'activeCategory' => $activeCategory,
        'portfolio' => get_business_portfolio($pdo, $businessId, $activeCategory, false, 60),
        'csrfToken' => generate_csrf_token(),
        'appUrl' => $appUrl,
        'activePage' => 'portfolio',
        'seoTitle' => 'Portfolio — ' . (string) $business['name'],
        'seoDescription' => mb_substr(trim((string) ($business['tagline'] ?? '')), 0, 155),
        'seoImage' => $business['cover_path'] ? $appUrl . (string) $business['cover_path'] : '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'] . '/portfolio',
    ]);
};
