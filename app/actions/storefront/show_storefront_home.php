<?php
declare(strict_types=1);

/**
 * Purpose: Render the isolated public storefront home page at GET /{slug} using ONLY published page_settings.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]).
 * Outputs: Renders storefront/home.php, storefront/unavailable.php, or 404 page.
 * Security notes: Scopes all queries by business_id; reads published_json only; approved reviews only; escapes output.
 * Uses: get_storefront_business, build_category_tree, search_products_catalog, get_storefront_i18n, load_page_settings.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $public = get_public_business($pdo, $slug);
    if ($public !== null && (string) $public['business']['type'] === 'business') {
        $handler = require (string) $settings['paths']['root'] . '/app/actions/business/show_business_home.php';
        $handler($settings, $pdo, $params);
        return;
    }

    $found = get_storefront_business($pdo, $slug);
    $viewsDir = (string) $settings['paths']['views'];

    if ($found === null) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', [
            'appName' => (string) $settings['app_name'],
            'pageTitle' => 'Page not found',
            'errorCode' => '404',
            'errorHeading' => 'Store not found',
            'errorMessage' => 'We could not find a store at that link.',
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
    track_daily_stat($pdo, $businessId, 'page_views');

    $lang = resolve_storefront_lang($business, isset($_GET['lang']) ? (string) $_GET['lang'] : null);
    $i18n = get_storefront_i18n($lang);

    $categories = get_storefront_categories($pdo, $businessId);
    $categoryTree = build_category_tree($categories);

    // Rich catalog rows with hover 2nd image and swatch previews.
    $featuredRes = search_products_catalog($pdo, $businessId, ['sort' => 'featured', 'per_page' => 12]);
    $featured = $featuredRes['items'];
    $dealsRes = search_products_catalog($pdo, $businessId, ['collection' => 'deals', 'sort' => 'discount', 'per_page' => 12]);
    $newRes = search_products_catalog($pdo, $businessId, ['collection' => 'new', 'sort' => 'newest', 'per_page' => 12]);
    $bestRes = search_products_catalog($pdo, $businessId, ['collection' => 'bestsellers', 'sort' => 'rating', 'per_page' => 12]);
    $giftRes = search_products_catalog($pdo, $businessId, ['collection' => 'gifts', 'sort' => 'featured', 'per_page' => 8]);

    // Up to 4 parent category horizontal rows.
    $categoryRows = [];
    foreach (array_slice($categoryTree, 0, 4) as $rootCat) {
        $catItems = search_products_catalog($pdo, $businessId, ['category' => (string) $rootCat['slug'], 'per_page' => 10])['items'];
        if (count($catItems) >= 2) {
            $categoryRows[] = ['category' => $rootCat, 'items' => $catItems];
        }
    }

    // Active flash sale (only displayed when present and not ended).
    $flashSale = null;
    $flashItems = [];
    $fsStmt = $pdo->prepare(
        "SELECT * FROM flash_sales WHERE business_id = :bid AND is_active = 1 AND ends_at > :now ORDER BY ends_at ASC LIMIT 1"
    );
    $fsStmt->execute([':bid' => $businessId, ':now' => gmdate('c')]);
    $fsRow = $fsStmt->fetch();
    if (is_array($fsRow)) {
        $flashSale = $fsRow;
        $flashItems = $dealsRes['items'] !== [] ? array_slice($dealsRes['items'], 0, 8) : array_slice($featured, 0, 8);
    }

    // Approved reviews only (real or explicitly marked sample).
    $revStmt = $pdo->prepare(
        'SELECT r.*, p.name AS product_name, p.slug AS product_slug
         FROM product_reviews r
         LEFT JOIN products p ON p.id = r.product_id AND p.business_id = r.business_id
         WHERE r.business_id = :bid AND r.is_approved = 1
         ORDER BY r.is_verified_buyer DESC, r.id DESC
         LIMIT 6'
    );
    $revStmt->execute([':bid' => $businessId]);
    $reviews = $revStmt->fetchAll() ?: [];

    $promoTiles = json_decode((string) ($business['promo_tiles_json'] ?? '[]'), true);
    if (!is_array($promoTiles)) {
        $promoTiles = [];
    }

    $variantCounts = get_product_variant_counts($pdo, $businessId);
    $variantPreviews = get_product_variant_previews($pdo, $businessId);

    $appUrl = rtrim((string) $settings['app_url'], '/');
    $ps = is_array($pageSettings['settings'] ?? null) ? $pageSettings['settings'] : [];
    $sfMeta = function_exists('get_storefront_content') ? get_storefront_content($business) : [];
    $seoTitle = trim((string) ($ps['seo_title'] ?? '')) !== ''
        ? (string) $ps['seo_title']
        : (trim((string) ($sfMeta['seo_home_title'] ?? '')) !== '' ? (string) $sfMeta['seo_home_title'] : (string) $business['name']);
    $rawSeoDesc = trim((string) ($ps['seo_description'] ?? ''));
    if ($rawSeoDesc === '') {
        $rawSeoDesc = trim((string) ($sfMeta['seo_home_description'] ?? ''));
    }
    if ($rawSeoDesc === '') {
        $rawSeoDesc = trim((string) ($business['tagline'] ?: $business['about_text'] ?: ''));
    }
    $seoDesc = mb_substr($rawSeoDesc, 0, 155);
    $shareImg = trim((string) ($ps['share_image'] ?? '')) !== ''
        ? (string) $ps['share_image']
        : (string) ($business['cover_path'] ?? '');

    echo render_view($viewsDir, 'storefront/home', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'viewsDir' => $viewsDir,
        'categories' => $categories,
        'categoryTree' => $categoryTree,
        'featured' => $featured,
        'deals' => $dealsRes['items'],
        'newArrivals' => $newRes['items'],
        'bestSellers' => $bestRes['items'],
        'giftItems' => $giftRes['items'],
        'categoryRows' => $categoryRows,
        'flashSale' => $flashSale,
        'flashItems' => $flashItems,
        'reviews' => $reviews,
        'promoTiles' => $promoTiles,
        'variantCounts' => $variantCounts,
        'variantPreviews' => $variantPreviews,
        'lang' => $lang,
        'i18n' => $i18n,
        'appUrl' => $appUrl,
        'activePage' => 'home',
        'isPreview' => false,
        'seoTitle' => $seoTitle,
        'seoDescription' => $seoDesc,
        'seoImage' => $shareImg !== '' ? $appUrl . $shareImg : '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'],
    ]);
};
