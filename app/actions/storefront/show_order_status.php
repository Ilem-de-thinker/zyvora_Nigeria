<?php
declare(strict_types=1);

/**
 * Purpose: Display a buyer's private order status page reached strictly by random token at GET /{slug}/order/{token}.
 * Inputs: $params['slug'], $params['token'] (random hex token, never integer order ID).
 * Outputs: Renders storefront/order_status.php or HTTP 404 if token does not match this store.
 * Security notes: Scoped by both business_id and unguessable 48-hex status_token; never exposes subaccount codes or internal notes.
 * Uses: get_storefront_business, get_storefront_categories, get_storefront_theme, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = strtolower(trim((string) ($params['slug'] ?? '')));
    $token = strtolower(trim((string) ($params['token'] ?? '')));
    $viewsDir = (string) $settings['paths']['views'];

    $found = get_storefront_business($pdo, $slug);
    if ($found === null || !preg_match('/^[a-f0-9]{24,64}$/', $token)) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Order not found']);
        return;
    }

    $business = $found['business'];
    $businessId = (int) $business['id'];

    $ordStmt = $pdo->prepare(
        'SELECT id, order_number, status_token, buyer_name, delivery_address, delivery_city, delivery_state,
                subtotal_kobo, total_kobo, status, paid_at, created_at
         FROM orders
         WHERE status_token = :tok AND business_id = :bid
         LIMIT 1'
    );
    $ordStmt->execute([':tok' => $token, ':bid' => $businessId]);
    $order = $ordStmt->fetch();

    if (!is_array($order)) {
        http_response_code(404);
        echo render_view($viewsDir, 'error_404', ['appName' => (string) $settings['app_name'], 'pageTitle' => 'Order not found']);
        return;
    }

    $itemStmt = $pdo->prepare(
        'SELECT product_name, variant_text, unit_price_kobo, quantity, line_total_kobo
         FROM order_items
         WHERE order_id = :oid AND business_id = :bid
         ORDER BY id ASC'
    );
    $itemStmt->execute([':oid' => (int) $order['id'], ':bid' => $businessId]);
    $items = $itemStmt->fetchAll() ?: [];

    $loaded = load_page_settings($pdo, $business, 'published');
    $pageSettings = $loaded['data'];
    $themeCss = cache_page_css((string) $settings['paths']['root'], $businessId, $pageSettings);
    $theme = build_theme_tokens($pageSettings);

    echo render_view($viewsDir, 'storefront/order_status', [
        'business' => $business,
        'pageSettings' => $pageSettings,
        'theme' => $theme,
        'themeCss' => $themeCss,
        'categories' => get_storefront_categories($pdo, $businessId),
        'activePage' => 'order',
        'seoTitle' => 'Order ' . (string) $order['order_number'] . ' — ' . (string) $business['name'],
        'order' => $order,
        'items' => $items,
        'paymentFlag' => strtolower(trim((string) ($_GET['payment'] ?? ''))),
    ]);
};
