<?php
declare(strict_types=1);

/**
 * Purpose: Render a single 3-column storefront product detail page at GET /{slug}/product/{productSlug}.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string, 'productSlug' => string]).
 * Outputs: Renders storefront/product.php with full gallery, option groups, swatches, reviews, Q&A, FBT, and JSON-LD.
 * Security notes: Scopes all queries strictly to business_id; approved reviews/Q&A only; returns 404 for unknown products.
 * Uses: get_storefront_business, search_products_catalog, get_product_variants, build_category_tree, get_storefront_i18n.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $productSlug = (string) ($params['productSlug'] ?? '');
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

    $businessId = (int) $business['id'];
    $lang = resolve_storefront_lang($business, isset($_GET['lang']) ? (string) $_GET['lang'] : null);
    $i18n = get_storefront_i18n($lang);

    $cleanProdSlug = strtolower(trim($productSlug));
    if ($cleanProdSlug === '' || $cleanProdSlug === 'array') {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Product not found', 'errorCode' => '404', 'errorHeading' => 'Product not found', 'errorMessage' => 'That product is no longer available.']);
        return;
    }

    $stmt = $pdo->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.parent_id AS category_parent_id
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id AND c.business_id = p.business_id
         WHERE p.business_id = :business_id AND (p.slug = :slug OR LOWER(p.slug) = LOWER(:slug2) OR (CAST(:id AS INTEGER) > 0 AND p.id = CAST(:id2 AS INTEGER)))
         LIMIT 1'
    );
    $stmt->execute([
        ':business_id' => $businessId,
        ':slug' => $cleanProdSlug,
        ':slug2' => $cleanProdSlug,
        ':id' => ctype_digit($cleanProdSlug) ? (int) $cleanProdSlug : 0,
        ':id2' => ctype_digit($cleanProdSlug) ? (int) $cleanProdSlug : 0,
    ]);
    $product = $stmt->fetch();

    if (!is_array($product)) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Product not found', 'errorCode' => '404', 'errorHeading' => 'Product not found', 'errorMessage' => 'That product is no longer available.']);
        return;
    }

    $productId = (int) $product['id'];
    track_daily_stat($pdo, $businessId, 'product_views', $productId);

    $imgStmt = $pdo->prepare(
        'SELECT id, image_path, src_480, src_960, src_1600, blur_data, alt_text, focal_x, focal_y, variant_value
         FROM product_images
         WHERE business_id = :bid AND product_id = :pid
         ORDER BY sort_order ASC, id ASC'
    );
    $imgStmt->execute([':bid' => $businessId, ':pid' => $productId]);
    $images = $imgStmt->fetchAll() ?: [];

    // Option groups & values (colour swatches, sizes, scents, etc.).
    $gStmt = $pdo->prepare('SELECT * FROM product_option_groups WHERE business_id = :bid AND product_id = :pid ORDER BY sort_order ASC, id ASC');
    $gStmt->execute([':bid' => $businessId, ':pid' => $productId]);
    $optionGroups = $gStmt->fetchAll() ?: [];
    if ($optionGroups !== []) {
        $vStmt = $pdo->prepare('SELECT * FROM product_option_values WHERE business_id = :bid AND product_id = :pid ORDER BY sort_order ASC, id ASC');
        $vStmt->execute([':bid' => $businessId, ':pid' => $productId]);
        $allVals = $vStmt->fetchAll() ?: [];
        foreach ($optionGroups as &$g) {
            $gid = (int) $g['id'];
            $g['values'] = array_values(array_filter($allVals, static fn(array $v): bool => (int) $v['group_id'] === $gid));
        }
        unset($g);
    }

    $structuredVariants = get_product_variants($pdo, $businessId, $productId);
    $rawVariants = preg_split('/[,\r\n]+/', (string) ($product['variants_text'] ?? '')) ?: [];
    $variants = array_values(array_filter(array_map('trim', $rawVariants), static fn(string $v): bool => $v !== ''));

    // Approved reviews & star rating breakdown.
    $rStmt = $pdo->prepare(
        'SELECT * FROM product_reviews WHERE business_id = :bid AND product_id = :pid AND is_approved = 1 ORDER BY is_verified_buyer DESC, id DESC LIMIT 40'
    );
    $rStmt->execute([':bid' => $businessId, ':pid' => $productId]);
    $reviews = $rStmt->fetchAll() ?: [];
    $ratingBreakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    foreach ($reviews as $rv) {
        $star = max(1, min(5, (int) $rv['rating']));
        $ratingBreakdown[$star]++;
    }

    // Approved Q&A items.
    $qStmt = $pdo->prepare(
        'SELECT * FROM product_questions WHERE business_id = :bid AND product_id = :pid AND is_approved = 1 ORDER BY id DESC LIMIT 30'
    );
    $qStmt->execute([':bid' => $businessId, ':pid' => $productId]);
    $questions = $qStmt->fetchAll() ?: [];

    // Related products (same category) + frequently bought together (other items).
    $sameCat = search_products_catalog($pdo, $businessId, ['category' => (string) ($product['category_slug'] ?? ''), 'per_page' => 10])['items'];
    $related = array_slice(array_values(array_filter($sameCat, static fn(array $p): bool => (int) $p['id'] !== $productId)), 0, 4);
    if (count($related) < 4) {
        $more = search_products_catalog($pdo, $businessId, ['per_page' => 8])['items'];
        $seen = array_merge([$productId], array_map(static fn(array $r): int => (int) $r['id'], $related));
        foreach ($more as $m) {
            if (!in_array((int) $m['id'], $seen, true)) {
                $related[] = $m;
                $seen[] = (int) $m['id'];
            }
            if (count($related) >= 4) {
                break;
            }
        }
    }
    $fbtItems = array_slice($related, 0, 2);

    $categories = get_storefront_categories($pdo, $businessId);
    $categoryTree = build_category_tree($categories);
    $appUrl = rtrim((string) $settings['app_url'], '/');
    $productUrl = $appUrl . '/' . (string) $business['slug'] . '/product/' . (string) $product['slug'];
    $leadImage = isset($images[0]['image_path']) ? $appUrl . (string) $images[0]['image_path'] : ($business['cover_path'] ? $appUrl . (string) $business['cover_path'] : '');

    echo render_view($viewsDir, 'storefront/product', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'categories' => $categories,
        'categoryTree' => $categoryTree,
        'product' => $product,
        'images' => $images,
        'optionGroups' => $optionGroups,
        'variants' => $variants,
        'structuredVariants' => $structuredVariants,
        'reviews' => $reviews,
        'ratingBreakdown' => $ratingBreakdown,
        'questions' => $questions,
        'related' => $related,
        'fbtItems' => $fbtItems,
        'variantCounts' => get_product_variant_counts($pdo, $businessId),
        'variantPreviews' => get_product_variant_previews($pdo, $businessId),
        'lang' => $lang,
        'i18n' => $i18n,
        'appUrl' => $appUrl,
        'productUrl' => $productUrl,
        'activePage' => 'products',
        'seoTitle' => trim((string) ($product['seo_title'] ?? '')) ?: (string) $product['name'] . ' — ' . (string) $business['name'],
        'seoDescription' => mb_substr(trim((string) ($product['seo_description'] ?: $product['short_description'] ?: $product['description'] ?: '')), 0, 155),
        'seoImage' => $leadImage,
        'canonicalUrl' => $productUrl,
        'ogType' => 'product',
    ]);
};
