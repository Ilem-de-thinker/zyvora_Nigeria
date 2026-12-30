<?php
declare(strict_types=1);

/**
 * Purpose: Render the storefront Contact & enquiry page at GET /{slug}/contact.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]).
 * Outputs: Renders storefront/contact.php with CSRF token and flash notices.
 * Security notes: Issues CSRF token for POST /{slug}/contact.
 * Uses: get_storefront_business, get_storefront_categories, get_storefront_theme, generate_csrf_token.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $public = get_public_business($pdo, $slug);
    if ($public !== null && (string) $public['business']['type'] === 'business') {
        $handler = require (string) $settings['paths']['root'] . '/app/actions/business/show_business_contact.php';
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

    $errors = $_SESSION['sf_errors'] ?? [];
    $old = $_SESSION['sf_old'] ?? [];
    unset($_SESSION['sf_errors'], $_SESSION['sf_old']);
    $appUrl = rtrim((string) $settings['app_url'], '/');

    echo render_view($viewsDir, 'storefront/contact', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'categories' => get_storefront_categories($pdo, (int) $business['id']),
        'appUrl' => $appUrl,
        'activePage' => 'contact',
        'csrfToken' => generate_csrf_token(),
        'errors' => is_array($errors) ? $errors : [],
        'old' => is_array($old) ? $old : [],
        'flashes' => get_flash_message(),
        'seoTitle' => 'Contact — ' . (string) $business['name'],
        'seoDescription' => mb_substr(trim((string) ($business['tagline'] ?? '')), 0, 155),
        'seoImage' => $business['cover_path'] ? $appUrl . (string) $business['cover_path'] : '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'] . '/contact',
    ]);
};
