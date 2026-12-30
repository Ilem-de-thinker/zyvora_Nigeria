<?php
declare(strict_types=1);

/**
 * Purpose: Render the isolated Business-type public home page at GET /{slug} using ONLY published page_settings.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]).
 * Outputs: Renders business/home.php, storefront/unavailable.php (503), or 404.
 * Security notes: Prepared statements scoped by business_id; reads published_json only; escapes all output; honors subscription pause.
 * Uses: get_public_business, get_business_services, get_business_portfolio, load_page_settings, cache_page_css, generate_csrf_token.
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
    track_daily_stat($pdo, $businessId, 'page_views');
    $services = get_business_services($pdo, $businessId, true, 6);
    if ($services === []) {
        $services = get_business_services($pdo, $businessId, false, 6);
    }
    $portfolio = get_business_portfolio($pdo, $businessId, '', true, 6);
    if ($portfolio === []) {
        $portfolio = get_business_portfolio($pdo, $businessId, '', false, 6);
    }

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

    $errors = $_SESSION['biz_errors'] ?? [];
    $old = $_SESSION['biz_old'] ?? [];
    $lastWaUrl = (string) ($_SESSION['biz_wa_url'] ?? '');
    unset($_SESSION['biz_errors'], $_SESSION['biz_old'], $_SESSION['biz_wa_url']);

    $tmStmt = $pdo->prepare('SELECT * FROM team_members WHERE business_id = :bid ORDER BY sort_order ASC, id ASC LIMIT 8');
    $tmStmt->execute([':bid' => $businessId]);
    $teamMembers = $tmStmt->fetchAll() ?: [];
    $plStmt = $pdo->prepare('SELECT * FROM partner_logos WHERE business_id = :bid ORDER BY sort_order ASC, id ASC LIMIT 12');
    $plStmt->execute([':bid' => $businessId]);
    $partnerLogos = $plStmt->fetchAll() ?: [];

    echo render_view($viewsDir, 'business/home', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'viewsDir' => $viewsDir,
        'sections' => get_business_sections($business),
        'services' => $services,
        'serviceVariantCounts' => get_service_variant_counts($pdo, $businessId),
        'serviceVariantPreviews' => get_service_variant_previews($pdo, $businessId),
        'portfolio' => $portfolio,
        'teamMembers' => $teamMembers,
        'partnerLogos' => $partnerLogos,
        'steps' => get_business_steps($business),
        'testimonials' => get_business_testimonials($business),
        'csrfToken' => generate_csrf_token(),
        'errors' => is_array($errors) ? $errors : [],
        'old' => is_array($old) ? $old : [],
        'lastWaUrl' => $lastWaUrl,
        'flashes' => get_flash_message(),
        'appUrl' => $appUrl,
        'activePage' => 'home',
        'isPreview' => false,
        'seoTitle' => $seoTitle,
        'seoDescription' => $seoDesc,
        'seoImage' => $shareImg !== '' ? $appUrl . $shareImg : '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'],
    ]);
};
