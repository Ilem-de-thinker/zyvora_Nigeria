<?php
declare(strict_types=1);

/**
 * Purpose: Render the owner-only live draft preview iframe at GET /dashboard/page/preview.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders storefront/home or business/home from draft_json with preview bridge script enabled.
 * Security notes: Guarded by require_merchant(); returns 404 if requested business_id or slug does not belong to owner.
 * Uses: require_merchant, load_page_settings, build_theme_css, build_theme_tokens.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    $ownerBusinessId = (int) $business['id'];

    // Block cross-merchant preview attempts with 404 so foreign existence is never leaked.
    if (isset($_GET['business_id']) && (int) $_GET['business_id'] !== $ownerBusinessId) {
        http_response_code(404);
        echo 'Preview not found.';
        return;
    }
    if (isset($_GET['slug']) && trim((string) $_GET['slug']) !== (string) $business['slug']) {
        http_response_code(404);
        echo 'Preview not found.';
        return;
    }

    $loaded = load_page_settings($pdo, $business, 'draft');
    $pageSettings = $loaded['data'];
    $themeCss = build_theme_css($pageSettings);
    $theme = build_theme_tokens($pageSettings);
    $viewsDir = (string) $settings['paths']['views'];
    $appUrl = rtrim((string) $settings['app_url'], '/');
    $type = (string) ($business['type'] ?? 'store') === 'business' ? 'business' : 'store';

    header('X-Frame-Options: SAMEORIGIN');
    header('Cache-Control: no-store, max-age=0');

    if ($type === 'business') {
        $services = get_business_services($pdo, $ownerBusinessId, true, 6);
        if ($services === []) {
            $services = get_business_services($pdo, $ownerBusinessId, false, 6);
        }
        $portfolio = get_business_portfolio($pdo, $ownerBusinessId, '', true, 6);
        if ($portfolio === []) {
            $portfolio = get_business_portfolio($pdo, $ownerBusinessId, '', false, 6);
        }
        $tmStmt = $pdo->prepare('SELECT * FROM team_members WHERE business_id = :bid ORDER BY sort_order ASC, id ASC LIMIT 8');
        $tmStmt->execute([':bid' => $ownerBusinessId]);
        $teamMembers = $tmStmt->fetchAll() ?: [];
        $plStmt = $pdo->prepare('SELECT * FROM partner_logos WHERE business_id = :bid ORDER BY sort_order ASC, id ASC LIMIT 12');
        $plStmt->execute([':bid' => $ownerBusinessId]);
        $partnerLogos = $plStmt->fetchAll() ?: [];
        echo render_view($viewsDir, 'business/home', [
            'business' => $business,
            'pageSettings' => $pageSettings,
            'theme' => $theme,
            'themeCss' => $themeCss,
            'viewsDir' => $viewsDir,
            'sections' => get_business_sections($business),
            'services' => $services,
            'serviceVariantCounts' => get_service_variant_counts($pdo, $ownerBusinessId),
            'serviceVariantPreviews' => get_service_variant_previews($pdo, $ownerBusinessId),
            'portfolio' => $portfolio,
            'teamMembers' => $teamMembers,
            'partnerLogos' => $partnerLogos,
            'steps' => get_business_steps($business),
            'testimonials' => get_business_testimonials($business),
            'csrfToken' => generate_csrf_token(),
            'errors' => [],
            'old' => [],
            'lastWaUrl' => '',
            'flashes' => [],
            'appUrl' => $appUrl,
            'activePage' => 'home',
            'isPreview' => true,
            'seoTitle' => 'Preview — ' . (string) $business['name'],
            'seoDescription' => '',
            'seoImage' => '',
            'canonicalUrl' => $appUrl . '/' . (string) $business['slug'],
        ]);
        return;
    }

    $categories = get_storefront_categories($pdo, $ownerBusinessId);
    $categoryTree = build_category_tree($categories);
    $featured = get_storefront_products($pdo, $ownerBusinessId, '', '', true, 8);
    if ($featured === []) {
        $featured = get_storefront_products($pdo, $ownerBusinessId, '', '', false, 8);
    }
    $variantCounts = get_product_variant_counts($pdo, $ownerBusinessId);
    $variantPreviews = get_product_variant_previews($pdo, $ownerBusinessId);
    $revStmt = $pdo->prepare(
        'SELECT r.*, p.name AS product_name, p.slug AS product_slug
         FROM product_reviews r
         LEFT JOIN products p ON p.id = r.product_id AND p.business_id = r.business_id
         WHERE r.business_id = :bid AND r.is_approved = 1
         ORDER BY r.is_verified_buyer DESC, r.id DESC
         LIMIT 6'
    );
    $revStmt->execute([':bid' => $ownerBusinessId]);
    $reviews = $revStmt->fetchAll() ?: [];

    echo render_view($viewsDir, 'storefront/home', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'viewsDir' => $viewsDir,
        'categories' => $categories,
        'categoryTree' => $categoryTree,
        'featured' => $featured,
        'reviews' => $reviews,
        'variantCounts' => $variantCounts,
        'variantPreviews' => $variantPreviews,
        'appUrl' => $appUrl,
        'activePage' => 'home',
        'isPreview' => true,
        'seoTitle' => 'Preview — ' . (string) $business['name'],
        'seoDescription' => '',
        'seoImage' => '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'],
    ]);
};
