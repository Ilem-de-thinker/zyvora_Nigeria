<?php
declare(strict_types=1);

/**
 * Purpose: Display the read-only Store orders list and earnings summary at GET /dashboard/orders.
 * Inputs: $_GET['status'] optional filter.
 * Outputs: Renders dashboard/orders.php scoped strictly to the authenticated merchant's business_id.
 * Security notes: Guarded by require_merchant('store'); prepared statements strictly scoped to business_id.
 * Uses: require_merchant, format_naira, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'store');
    $businessId = (int) $business['id'];

    $allowedStatuses = ['pending', 'paid', 'shipped', 'delivered', 'cancelled', 'refunded'];
    $statusFilter = strtolower(trim((string) ($_GET['status'] ?? '')));
    if (!in_array($statusFilter, $allowedStatuses, true)) {
        $statusFilter = '';
    }

    $sql = 'SELECT id, order_number, buyer_name, buyer_phone, total_kobo, platform_fee_kobo,
                   merchant_share_kobo, status, paid_at, created_at
            FROM orders
            WHERE business_id = :bid';
    $bind = [':bid' => $businessId];

    if ($statusFilter !== '') {
        $sql .= ' AND status = :status';
        $bind[':status'] = $statusFilter;
    }
    $sql .= ' ORDER BY id DESC LIMIT 100';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($bind);
    $orders = $stmt->fetchAll() ?: [];

    $sumStmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS paid_count,
            COALESCE(SUM(total_kobo), 0) AS gross_kobo,
            COALESCE(SUM(platform_fee_kobo), 0) AS fee_kobo,
            COALESCE(SUM(merchant_share_kobo), 0) AS net_kobo
         FROM orders
         WHERE business_id = :bid AND status IN ('paid', 'shipped', 'delivered')"
    );
    $sumStmt->execute([':bid' => $businessId]);
    $earnings = $sumStmt->fetch() ?: ['paid_count' => 0, 'gross_kobo' => 0, 'fee_kobo' => 0, 'net_kobo' => 0];

    echo render_view((string) $settings['paths']['views'], 'dashboard/orders', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Orders — ' . (string) $business['name'] . ' — Zyvora NG',
        'activeSection' => 'orders',
        'user' => $user,
        'business' => $business,
        'orders' => $orders,
        'earnings' => $earnings,
        'statusFilter' => $statusFilter,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
