<?php
declare(strict_types=1);

/**
 * Purpose: Return one order's full details as JSON for the dashboard modal at GET /dashboard/orders/{id}.
 * Inputs: $params['id'] (order ID).
 * Outputs: JSON order detail with items, totals, and WhatsApp deep link, or HTTP 404 if not owned by this store.
 * Security notes: Strict business_id ownership check returning HTTP 404 for another merchant's order.
 * Uses: require_merchant, json_response, format_naira, make_whatsapp_link.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
    $businessId = (int) $business['id'];
    $orderId = (int) ($params['id'] ?? 0);

    $stmt = $pdo->prepare(
        'SELECT id, order_number, status_token, buyer_name, buyer_phone, buyer_email,
                delivery_address, delivery_city, delivery_state, delivery_note,
                subtotal_kobo, platform_fee_kobo, merchant_share_kobo, total_kobo,
                status, paid_at, dispute_note, refund_note, created_at
         FROM orders
         WHERE id = :id AND business_id = :bid
         LIMIT 1'
    );
    $stmt->execute([':id' => $orderId, ':bid' => $businessId]);
    $order = $stmt->fetch();

    if (!is_array($order)) {
        json_response(['ok' => false, 'error' => 'Order not found.'], 404);
        return;
    }

    $itemStmt = $pdo->prepare(
        'SELECT product_name, variant_text, unit_price_kobo, quantity, line_total_kobo
         FROM order_items
         WHERE order_id = :oid AND business_id = :bid
         ORDER BY id ASC'
    );
    $itemStmt->execute([':oid' => $orderId, ':bid' => $businessId]);
    $items = $itemStmt->fetchAll() ?: [];

    $waMsg = 'Hello ' . (string) $order['buyer_name'] . ', regarding your order ' . (string) $order['order_number']
        . ' from ' . (string) $business['name'] . '.';
    $waLink = make_whatsapp_link((string) $order['buyer_phone'], $waMsg);

    json_response([
        'ok' => true,
        'order' => [
            'id' => (int) $order['id'],
            'order_number' => (string) $order['order_number'],
            'buyer_name' => (string) $order['buyer_name'],
            'buyer_phone' => (string) $order['buyer_phone'],
            'buyer_email' => (string) $order['buyer_email'],
            'delivery_address' => (string) $order['delivery_address'],
            'delivery_city' => (string) $order['delivery_city'],
            'delivery_state' => (string) $order['delivery_state'],
            'delivery_note' => (string) ($order['delivery_note'] ?? ''),
            'total_kobo' => (int) $order['total_kobo'],
            'platform_fee_kobo' => (int) $order['platform_fee_kobo'],
            'merchant_share_kobo' => (int) $order['merchant_share_kobo'],
            'total_display' => format_naira((int) $order['total_kobo']),
            'fee_display' => format_naira((int) $order['platform_fee_kobo']),
            'net_display' => format_naira((int) $order['merchant_share_kobo']),
            'status' => (string) $order['status'],
            'paid_at' => (string) ($order['paid_at'] ?? ''),
            'dispute_note' => (string) ($order['dispute_note'] ?? ''),
            'refund_note' => (string) ($order['refund_note'] ?? ''),
            'whatsapp_url' => $waLink,
            'status_url' => '/' . (string) $business['slug'] . '/order/' . (string) $order['status_token'],
            'items' => array_map(static fn(array $i): array => [
                'product_name' => (string) $i['product_name'],
                'variant_text' => (string) ($i['variant_text'] ?? ''),
                'quantity' => (int) $i['quantity'],
                'line_display' => format_naira((int) $i['line_total_kobo']),
            ], $items),
        ],
    ]);
};
