<?php
declare(strict_types=1);

/**
 * Purpose: Update an order's fulfillment status for the owning Store merchant at POST /dashboard/orders/status.
 * Inputs: $_POST (id, status, csrf_token).
 * Outputs: Updates orders.status scoped to business_id (returns 404 for foreign order), logs audit entry, redirects.
 * Security notes: CSRF + require_merchant('store') + strict business_id ownership returning HTTP 404; prevents marking unpaid order paid manually.
 * Uses: require_merchant, verify_post_csrf, write_audit_log, set_flash_message, redirect_to, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'store');
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];

    $orderId = (int) ($_POST['id'] ?? 0);
    $newStatus = strtolower(trim((string) ($_POST['status'] ?? '')));

    // Merchants can advance fulfilment or cancel/refund; only verified Paystack payments can mark an order 'paid'.
    $allowed = ['shipped', 'delivered', 'cancelled', 'refunded'];
    if (!in_array($newStatus, $allowed, true)) {
        set_flash_message('error', 'Choose a valid order status.');
        redirect_to('/dashboard/orders');
    }

    $stmt = $pdo->prepare('SELECT id, order_number, status, buyer_name, buyer_email, total_kobo, status_token FROM orders WHERE id = :id AND business_id = :bid LIMIT 1');
    $stmt->execute([':id' => $orderId, ':bid' => $businessId]);
    $order = $stmt->fetch();

    if (!is_array($order)) {
        http_response_code(404);
        echo render_view((string) $settings['paths']['views'], 'error_404', [
            'appName' => (string) $settings['app_name'],
            'pageTitle' => 'Order not found',
            'errorCode' => '404',
            'errorHeading' => 'Order not found',
            'errorMessage' => 'That order could not be found in your store.',
        ]);
        return;
    }

    $current = (string) $order['status'];
    if ($current === 'pending' && in_array($newStatus, ['shipped', 'delivered', 'refunded'], true)) {
        set_flash_message('error', 'Unpaid orders cannot be marked shipped, delivered, or refunded.');
        redirect_to('/dashboard/orders');
    }

    $pdo->prepare('UPDATE orders SET status = :status, updated_at = :now WHERE id = :id AND business_id = :bid')
        ->execute([':status' => $newStatus, ':now' => gmdate('c'), ':id' => $orderId, ':bid' => $businessId]);

    write_audit_log($pdo, 'order.status_updated', (int) $user['id'], $businessId, 'order', $orderId, [
        'order_number' => (string) $order['order_number'],
        'from' => $current,
        'to' => $newStatus,
    ]);

    send_order_status_email($settings, $order, $business, $newStatus);

    set_flash_message('success', 'Order ' . (string) $order['order_number'] . ' updated to ' . ucfirst($newStatus) . '.');
    redirect_to('/dashboard/orders');
};
