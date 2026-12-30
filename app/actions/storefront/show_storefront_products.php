<?php
declare(strict_types=1);

/**
 * Purpose: Render the full filterable, sortable, paginated storefront catalog at GET /{slug}/products.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]), query parameters for filters/sort/view/page.
 * Outputs: Renders storefront/products.php, unavailable view, or 404.
 * Security notes: Prepared statements scoped strictly by business_id; allowlisted sort/view values; escaped output.
 * Uses: get_storefront_business, search_products_catalog, get_catalog_filter_facets, build_category_tree, get_storefront_i18n.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $found = get_storefront_business($pdo, $slug);
    $viewsDir = (string) $settings['paths']['views'];

    if ($found === null) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', [
            'appName' => (string) $settings['app_name'],
            'pageTitle' => 'Store not found',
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
        echo render_view($viewsDir, 'storefront/unavailable', ['business' => $business, 'theme' => $theme, 'reason' => $found['reason']]);
        return;
    }

    $businessId = (int) $business['id'];
    $lang = resolve_storefront_lang($business, isset($_GET['lang']) ? (string) $_GET['lang'] : null);
    $i18n = get_storefront_i18n($lang);

    $rawSort = trim((string) ($_GET['sort'] ?? 'featured'));
    $sort = in_array($rawSort, ['featured', 'price_asc', 'price_desc', 'newest', 'rating', 'discount'], true) ? $rawSort : 'featured';
    $viewMode = (string) ($_GET['view'] ?? 'grid') === 'list' ? 'list' : 'grid';

    $filters = [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'category' => trim((string) ($_GET['category'] ?? '')),
        'collection' => trim((string) ($_GET['collection'] ?? '')),
        'min_price' => trim((string) ($_GET['min_price'] ?? '')),
        'max_price' => trim((string) ($_GET['max_price'] ?? '')),
        'min_rating' => trim((string) ($_GET['rating'] ?? '')),
        'in_stock' => !empty($_GET['in_stock']),
        'discount' => !empty($_GET['discount']),
        'free_delivery' => !empty($_GET['free_delivery']),
        'option' => trim((string) ($_GET['option'] ?? '')),
        'sort' => $sort,
        'page' => max(1, (int) ($_GET['page'] ?? 1)),
        'per_page' => 20,
    ];

    $categories = get_storefront_categories($pdo, $businessId);
    $categoryTree = build_category_tree($categories);
    $catalog = search_products_catalog($pdo, $businessId, $filters);
    $facets = get_catalog_filter_facets($pdo, $businessId);
    $variantCounts = get_product_variant_counts($pdo, $businessId);
    $variantPreviews = get_product_variant_previews($pdo, $businessId);

    // Resolve active category record for heading/description/banner.
    $activeCatRow = null;
    if ($filters['category'] !== '') {
        foreach ($categories as $c) {
            if ((string) $c['slug'] === $filters['category']) {
                $activeCatRow = $c;
                break;
            }
        }
    }

    $appUrl = rtrim((string) $settings['app_url'], '/');
    $heading = $activeCatRow !== null
        ? (string) $activeCatRow['name']
        : match ($filters['collection']) {
            'deals' => 'Top deals',
            'new' => 'New arrivals',
            'bestsellers' => 'Best sellers',
            'gifts' => 'Gift collection',
            default => ($filters['q'] !== '' ? 'Results for “' . $filters['q'] . '”' : 'All products'),
        };

    echo render_view($viewsDir, 'storefront/products', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'categories' => $categories,
        'categoryTree' => $categoryTree,
        'activeCatRow' => $activeCatRow,
        'products' => $catalog['items'],
        'totalCount' => $catalog['total'],
        'currentPage' => $catalog['page'],
        'totalPages' => $catalog['pages'],
        'facets' => $facets,
        'filters' => $filters,
        'viewMode' => $viewMode,
        'variantCounts' => $variantCounts,
        'variantPreviews' => $variantPreviews,
        'activeCategory' => $filters['category'],
        'searchQuery' => $filters['q'],
        'activeSort' => $sort,
        'catalogHeading' => $heading,
        'lang' => $lang,
        'i18n' => $i18n,
        'appUrl' => $appUrl,
        'activePage' => 'products',
        'seoTitle' => $heading . ' — ' . (string) $business['name'],
        'seoDescription' => trim((string) ($business['tagline'] ?? '')) !== ''
            ? mb_substr($heading . ' — ' . (string) $business['name'] . '. ' . trim((string) $business['tagline']), 0, 155)
            : '',
        'seoImage' => $business['cover_path'] ? $appUrl . (string) $business['cover_path'] : '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'] . '/products',
    ]);
};
