<?php
declare(strict_types=1);

/**
 * Purpose: Show all platform store order transactions and subscription payments at GET /admin/transactions.
 * Inputs: $_GET['status'] optional filter, $_GET['q'] optional search.
 * Outputs: Renders admin/transactions.php with totals, orders table, and dispute/refund note modal support.
 * Security notes: Guarded by require_admin(); prepared statements only; escapes all output in view.
 * Uses: require_admin, format_naira, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);

    $allowedStatuses = ['pending', 'paid', 'shipped', 'delivered', 'cancelled', 'refunded'];
    $status = strtolower(trim((string) ($_GET['status'] ?? '')));
    if (!in_array($status, $allowedStatuses, true)) {
        $status = '';
    }
    $search = trim((string) ($_GET['q'] ?? ''));

    $conds = [];
    $bind = [];
    if ($status !== '') {
        $conds[] = 'o.status = :status';
        $bind[':status'] = $status;
    }
    if ($search !== '') {
        $conds[] = '(o.order_number LIKE :q OR o.buyer_email LIKE :q OR o.paystack_reference LIKE :q OR b.name LIKE :q)';
        $bind[':q'] = '%' . $search . '%';
    }
    $where = $conds !== [] ? ' WHERE ' . implode(' AND ', $conds) : '';

    $stmt = $pdo->prepare(
        'SELECT o.id, o.business_id, o.order_number, o.paystack_reference, o.buyer_name, o.buyer_email,
                o.total_kobo, o.platform_fee_kobo, o.merchant_share_kobo, o.status,
                o.dispute_note, o.refund_note, o.admin_note, o.paid_at, o.created_at,
                b.name AS store_name, b.slug AS store_slug
         FROM orders o
         INNER JOIN businesses b ON b.id = o.business_id' . $where . '
         ORDER BY o.id DESC
         LIMIT 150'
    );
    $stmt->execute($bind);
    $transactions = $stmt->fetchAll() ?: [];

    $sum = $pdo->query(
        "SELECT
            COUNT(*) AS paid_count,
            COALESCE(SUM(total_kobo), 0) AS gross_kobo,
            COALESCE(SUM(platform_fee_kobo), 0) AS fees_kobo,
            COALESCE(SUM(merchant_share_kobo), 0) AS merchant_kobo
         FROM orders
         WHERE status IN ('paid', 'shipped', 'delivered')"
    )->fetch() ?: ['paid_count' => 0, 'gross_kobo' => 0, 'fees_kobo' => 0, 'merchant_kobo' => 0];

    echo render_view((string) $settings['paths']['views'], 'admin/transactions', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Transactions — Admin — Zyvora NG',
        'activeSection' => 'transactions',
        'admin' => $admin,
        'transactions' => $transactions,
        'summary' => $sum,
        'statusFilter' => $status,
        'search' => $search,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
