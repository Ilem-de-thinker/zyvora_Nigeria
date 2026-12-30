<?php
declare(strict_types=1);

/**
 * Purpose: Export authenticated merchant products, orders, or enquiries as a formula-safe CSV at GET /dashboard/export/{type}.
 * Inputs: $params['type'] ('products'|'orders'|'enquiries').
 * Outputs: text/csv download stream scoped strictly to the authenticated merchant's business_id.
 * Security notes: Guarded by require_merchant(); prepared statements scoped to business_id; sanitize_csv_cell() prevents formula injection.
 * Uses: require_merchant, sanitize_csv_cell.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];
    $type = strtolower((string) ($params['type'] ?? ''));

    if (!in_array($type, ['products', 'orders', 'enquiries'], true)) {
        http_response_code(404);
        echo 'Export not found.';
        return;
    }

    $slug = preg_replace('/[^a-z0-9-]+/', '-', (string) $business['slug']) ?: 'store';
    $filename = $slug . '-' . $type . '-' . gmdate('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'wb');
    if ($out === false) {
        return;
    }
    fwrite($out, "\xEF\xBB\xBF");

    $writeRow = static function (array $cells) use ($out): void {
        fputcsv($out, array_map('sanitize_csv_cell', $cells), ',', '"', '\\');
    };

    if ($type === 'products') {
        $writeRow(['name', 'category', 'price_naira', 'compare_at_naira', 'stock_qty', 'variants', 'description', 'is_available', 'is_featured']);
        $stmt = $pdo->prepare(
            'SELECT p.name, c.name AS category_name, p.price_kobo, p.compare_at_kobo, p.stock_qty,
                    p.variants_text, p.description, p.is_available, p.is_featured
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id AND c.business_id = p.business_id
             WHERE p.business_id = :bid
             ORDER BY p.id DESC'
        );
        $stmt->execute([':bid' => $businessId]);
        foreach ($stmt->fetchAll() ?: [] as $r) {
            $writeRow([
                $r['name'],
                $r['category_name'] ?? '',
                number_format(((int) $r['price_kobo']) / 100, 2, '.', ''),
                $r['compare_at_kobo'] !== null ? number_format(((int) $r['compare_at_kobo']) / 100, 2, '.', '') : '',
                $r['stock_qty'] ?? '',
                $r['variants_text'] ?? '',
                $r['description'] ?? '',
                $r['is_available'],
                $r['is_featured'],
            ]);
        }
    } elseif ($type === 'orders') {
        $writeRow(['order_number', 'status', 'buyer_name', 'buyer_phone', 'buyer_email', 'delivery_method', 'delivery_area', 'subtotal_naira', 'delivery_fee_naira', 'platform_fee_naira', 'merchant_share_naira', 'total_naira', 'created_at']);
        $stmt = $pdo->prepare(
            'SELECT order_number, status, buyer_name, buyer_phone, buyer_email, delivery_method, delivery_area,
                    subtotal_kobo, delivery_fee_kobo, platform_fee_kobo, merchant_share_kobo, total_kobo, created_at
             FROM orders
             WHERE business_id = :bid
             ORDER BY id DESC'
        );
        $stmt->execute([':bid' => $businessId]);
        foreach ($stmt->fetchAll() ?: [] as $r) {
            $writeRow([
                $r['order_number'],
                $r['status'],
                $r['buyer_name'],
                $r['buyer_phone'],
                $r['buyer_email'],
                $r['delivery_method'] ?? 'delivery',
                $r['delivery_area'] ?? '',
                number_format(((int) $r['subtotal_kobo']) / 100, 2, '.', ''),
                number_format(((int) ($r['delivery_fee_kobo'] ?? 0)) / 100, 2, '.', ''),
                number_format(((int) $r['platform_fee_kobo']) / 100, 2, '.', ''),
                number_format(((int) $r['merchant_share_kobo']) / 100, 2, '.', ''),
                number_format(((int) $r['total_kobo']) / 100, 2, '.', ''),
                $r['created_at'],
            ]);
        }
    } else {
        $writeRow(['customer_name', 'phone', 'message', 'status', 'created_at']);
        $stmt = $pdo->prepare(
            'SELECT customer_name, phone, message, status, created_at
             FROM enquiries
             WHERE business_id = :bid
             ORDER BY id DESC'
        );
        $stmt->execute([':bid' => $businessId]);
        foreach ($stmt->fetchAll() ?: [] as $r) {
            $writeRow([$r['customer_name'], $r['phone'], $r['message'], $r['status'], $r['created_at']]);
        }
    }

    fclose($out);
};
