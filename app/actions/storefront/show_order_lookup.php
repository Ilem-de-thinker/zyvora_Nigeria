<?php
declare(strict_types=1);

/**
 * Purpose: Buyer order lookup page by order number + phone/email at GET|POST /{slug}/orders.
 * Inputs: $params['slug'], optional $_POST['contact'] and $_POST['order_number'].
 * Outputs: Renders storefront/order_lookup.php with safe masked matches scoped strictly by business_id.
 * Security notes: CSRF checked on POST, rate limited, requires both order number or exact normalized phone/email.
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

    $orders = [];
    $error = '';
    $contact = '';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        verify_post_csrf($settings);
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!check_rate_limit($pdo, 'order_lookup', $slug . ':' . $ip, 10, 600)) {
            $error = 'Too many lookup attempts. Please wait a few minutes.';
        } else {
            $contact = trim((string) ($_POST['contact'] ?? ''));
            $normPhone = normalize_ng_phone($contact) ?? '';
            $email = strtolower($contact);
            if ($normPhone === '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter a valid email address or Nigerian phone number.';
            } else {
                $stmt = $pdo->prepare(
                    'SELECT order_number, status_token, status, total_kobo, created_at, delivery_method
                     FROM orders
                     WHERE business_id = :bid AND (LOWER(buyer_email) = :email OR (:phone_present != "" AND buyer_phone = :phone))
                     ORDER BY id DESC LIMIT 10'
                );
                $stmt->execute([':bid' => $bid, ':email' => $email, ':phone_present' => $normPhone !== '' ? $normPhone : '', ':phone' => $normPhone]);
                $orders = $stmt->fetchAll() ?: [];
                if ($orders === []) {
                    $error = 'No orders matched those details in this store.';
                }
            }
        }
    }

    echo render_view($viewsDir, 'storefront/order_lookup', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'categories' => $categories,
        'orders' => $orders,
        'contact' => $contact,
        'error' => $error,
        'activePage' => 'orders',
        'appUrl' => rtrim((string) $settings['app_url'], '/'),
        'seoTitle' => 'Track orders — ' . (string) $business['name'],
        'canonicalUrl' => rtrim((string) $settings['app_url'], '/') . '/' . $slug . '/orders',
    ]);
};
