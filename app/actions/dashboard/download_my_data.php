<?php
declare(strict_types=1);

/**
 * Purpose: Export an authenticated merchant's own platform data as a downloadable JSON file at GET /dashboard/settings/download-data.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: application/json attachment scoped strictly to the logged-in user and business_id.
 * Security notes: Guarded by require_merchant(); excludes secrets (password_hash, totp_secret, internal KYC file paths, subaccount secrets).
 * Uses: require_merchant.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $userId = (int) $user['id'];
    $businessId = (int) $business['id'];

    $fetchAll = static function (string $sql, array $bind) use ($pdo): array {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($bind);
        return $stmt->fetchAll() ?: [];
    };

    $userStmt = $pdo->prepare(
        'SELECT id, name, email, role, status, email_verified_at, terms_accepted_at, deletion_requested_at, deletion_scheduled_at, created_at
         FROM users WHERE id = :id LIMIT 1'
    );
    $userStmt->execute([':id' => $userId]);
    $safeUser = $userStmt->fetch() ?: [];

    // Exclude internal payout codes and secrets when building the portable export.
    $safeBusiness = $business;
    unset($safeBusiness['_subscription'], $safeBusiness['paystack_subaccount_code']);

    $export = [
        'exported_at' => gmdate('c'),
        'platform' => (string) ($settings['app_name'] ?? 'Zyvora Nigeria'),
        'account' => $safeUser,
        'business' => $safeBusiness,
        'categories' => $fetchAll('SELECT id, name, slug, sort_order, created_at FROM categories WHERE business_id = :bid ORDER BY id ASC', [':bid' => $businessId]),
        'products' => $fetchAll('SELECT id, category_id, name, slug, description, price_kobo, compare_at_kobo, is_available, is_featured, variants_text, stock_qty, created_at, updated_at FROM products WHERE business_id = :bid ORDER BY id ASC', [':bid' => $businessId]),
        'product_variants' => $fetchAll('SELECT id, product_id, name, price_delta_kobo, stock_qty, is_active FROM product_variants WHERE business_id = :bid ORDER BY id ASC', [':bid' => $businessId]),
        'services' => $fetchAll('SELECT id, category_id, name, slug, description, price_kobo, price_label, duration_label, is_active, is_featured, created_at FROM services WHERE business_id = :bid ORDER BY id ASC', [':bid' => $businessId]),
        'portfolio_items' => $fetchAll('SELECT id, title, description, image_path, client_name, completed_on, category, is_featured, created_at FROM portfolio_items WHERE business_id = :bid ORDER BY id ASC', [':bid' => $businessId]),
        'enquiries' => $fetchAll('SELECT id, customer_name, phone, message, status, created_at FROM enquiries WHERE business_id = :bid ORDER BY id ASC', [':bid' => $businessId]),
        'orders' => $fetchAll(
            'SELECT id, order_number, status, buyer_name, buyer_phone, buyer_email, delivery_method, delivery_area,
                    delivery_address, delivery_city, delivery_state, delivery_note, subtotal_kobo, delivery_fee_kobo,
                    platform_fee_kobo, merchant_share_kobo, total_kobo, paid_at, created_at
             FROM orders WHERE business_id = :bid ORDER BY id ASC',
            [':bid' => $businessId]
        ),
        'daily_analytics' => $fetchAll(
            'SELECT stat_date, page_views, product_views, whatsapp_clicks, checkout_starts, paid_orders
             FROM daily_analytics WHERE business_id = :bid ORDER BY stat_date ASC',
            [':bid' => $businessId]
        ),
        'kyc_submissions' => $fetchAll(
            'SELECT document_type, status, reviewer_note, created_at FROM kyc_submissions WHERE business_id = :bid ORDER BY id ASC',
            [':bid' => $businessId]
        ),
    ];

    $slug = preg_replace('/[^a-z0-9-]+/', '-', (string) $business['slug']) ?: 'account';
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="zyvora-data-' . $slug . '-' . gmdate('Y-m-d') . '.json"');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
};
