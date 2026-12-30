<?php
declare(strict_types=1);

/**
 * Purpose: Render the Contact & enquiry page for a Business-type merchant at GET /{slug}/contact.
 * Inputs: $settings (array), $pdo (PDO), $params (['slug' => string]).
 * Outputs: Renders business/contact.php with CSRF token and flash alerts.
 * Security notes: Issues CSRF token for form POST and enquiry modal.
 * Uses: get_public_business, get_business_sections, get_storefront_theme, generate_csrf_token, get_flash_message.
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

    $errors = $_SESSION['biz_errors'] ?? [];
    $old = $_SESSION['biz_old'] ?? [];
    $lastWaUrl = (string) ($_SESSION['biz_wa_url'] ?? '');
    unset($_SESSION['biz_errors'], $_SESSION['biz_old'], $_SESSION['biz_wa_url']);
    $appUrl = rtrim((string) $settings['app_url'], '/');

    echo render_view($viewsDir, 'business/contact', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'sections' => get_business_sections($business),
        'csrfToken' => generate_csrf_token(),
        'errors' => is_array($errors) ? $errors : [],
        'old' => is_array($old) ? $old : [],
        'lastWaUrl' => $lastWaUrl,
        'flashes' => get_flash_message(),
        'appUrl' => $appUrl,
        'activePage' => 'contact',
        'seoTitle' => 'Contact — ' . (string) $business['name'],
        'seoDescription' => mb_substr(trim((string) ($business['tagline'] ?? '')), 0, 155),
        'seoImage' => $business['cover_path'] ? $appUrl . (string) $business['cover_path'] : '',
        'canonicalUrl' => $appUrl . '/' . (string) $business['slug'] . '/contact',
    ]);
};
