<?php
declare(strict_types=1);

/**
 * Purpose: Render dedicated Business subpages: Team, Pricing, Booking, and Portfolio Case Study detail.
 * Inputs: $settings, $pdo, $params (['slug', optional 'itemSlug']).
 * Outputs: Renders business/subpage.php or 404.
 * Security notes: Prepared statements scoped strictly by business_id; escapes all output.
 * Uses: get_public_business, load_page_settings, build_theme_tokens, cache_page_css, get_business_services.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $itemSlug = (string) ($params['itemSlug'] ?? '');
    $found = get_public_business($pdo, $slug);
    $viewsDir = (string) $settings['paths']['views'];
    if ($found === null || (string) $found['business']['type'] !== 'business') {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Page not found']);
        return;
    }

    $business = $found['business'];
    $bid = (int) $business['id'];
    $loaded = load_page_settings($pdo, $business, 'published');
    $pageSettings = $loaded['data'];
    $themeCss = cache_page_css((string) $settings['paths']['root'], $bid, $pageSettings);
    $theme = build_theme_tokens($pageSettings);
    $sections = get_business_sections($business);

    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
    $mode = $itemSlug !== '' ? 'case_study' : match (true) {
        str_ends_with($path, '/team') => 'team',
        str_ends_with($path, '/pricing') => 'pricing',
        default => 'booking',
    };

    $caseStudy = null;
    if ($mode === 'case_study') {
        $stmt = $pdo->prepare('SELECT * FROM portfolio_items WHERE business_id = :bid AND (slug = :s OR id = :id) LIMIT 1');
        $stmt->execute([':bid' => $bid, ':s' => $itemSlug, ':id' => is_numeric($itemSlug) ? (int) $itemSlug : 0]);
        $caseStudy = $stmt->fetch() ?: null;
        if (!$caseStudy) {
            http_response_code(404);
            echo render_view($viewsDir, 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Project not found']);
            return;
        }
    }

    $tStmt = $pdo->prepare('SELECT * FROM team_members WHERE business_id = :bid ORDER BY sort_order ASC, id ASC');
    $tStmt->execute([':bid' => $bid]);
    $team = $tStmt->fetchAll() ?: [];

    $services = get_business_services($pdo, $bid, false, 40);
    $packagesMap = [];
    foreach ($services as $svc) {
        $packagesMap[(int) $svc['id']] = get_service_variants($pdo, $bid, (int) $svc['id']);
    }

    $pricingGroups = [];
    foreach ($services as $svc) {
        $pkgs = $packagesMap[(int) $svc['id']] ?? [];
        if ($pkgs !== []) {
            $pricingGroups[] = ['service' => $svc, 'packages' => $pkgs];
        }
    }

    $titles = [
        'team' => 'Our team',
        'pricing' => 'Packages & pricing',
        'booking' => 'Book a consultation',
        'case_study' => (string) ($caseStudy['title'] ?? 'Case study'),
    ];

    echo render_view($viewsDir, 'business/subpage', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'sections' => $sections,
        'subpage' => $mode,
        'mode' => $mode,
        'pageHeading' => $titles[$mode],
        'teamMembers' => $team,
        'pricingGroups' => $pricingGroups,
        'project' => $caseStudy,
        'services' => $services,
        'packagesMap' => $packagesMap,
        'activePage' => $mode === 'case_study' ? 'portfolio' : $mode,
        'csrfToken' => generate_csrf_token(),
        'appUrl' => rtrim((string) $settings['app_url'], '/'),
        'seoTitle' => $titles[$mode] . ' — ' . (string) $business['name'],
        'canonicalUrl' => rtrim((string) $settings['app_url'], '/') . '/' . $slug . ($mode === 'case_study' ? '/portfolio/' . $itemSlug : '/' . $mode),
    ]);
};
