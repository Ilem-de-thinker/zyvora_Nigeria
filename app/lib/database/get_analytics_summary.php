<?php
declare(strict_types=1);

/**
 * Purpose: Build a complete 7-day or 30-day privacy-friendly analytics summary and top products list for one business.
 * Inputs: $pdo (PDO), $businessId (int), $days (7 or 30).
 * Outputs: Array with keys days, totals, series (daily filled rows), and top_products.
 * Security notes: Scopes every query strictly to business_id using prepared statements.
 * Uses: daily_analytics, product_daily_views, products, order_items, orders tables.
 */

/**
 * Fetch zero-filled daily analytics series, aggregate totals, and top products for a merchant.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Authenticated merchant business ID.
 * @param int $days Window length in days (clamped to 7 or 30).
 * @return array{days: int, totals: array<string, int>, series: array<int, array<string, int|string>>, top_products: array<int, array<string, int|string>>}
 */
function get_analytics_summary(PDO $pdo, int $businessId, int $days = 7): array
{
    $window = $days === 30 ? 30 : 7;
    $startDate = gmdate('Y-m-d', strtotime('-' . ($window - 1) . ' days'));

    $stmt = $pdo->prepare(
        'SELECT stat_date, page_views, product_views, whatsapp_clicks, checkout_starts, paid_orders
         FROM daily_analytics
         WHERE business_id = :bid AND stat_date >= :start
         ORDER BY stat_date ASC'
    );
    $stmt->execute([':bid' => $businessId, ':start' => $startDate]);
    $byDate = [];
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $byDate[(string) $row['stat_date']] = $row;
    }

    $series = [];
    $totals = [
        'page_views' => 0,
        'product_views' => 0,
        'whatsapp_clicks' => 0,
        'checkout_starts' => 0,
        'paid_orders' => 0,
    ];

    // Fill every day in the window so the SVG chart keeps an even time axis.
    for ($i = $window - 1; $i >= 0; $i--) {
        $date = gmdate('Y-m-d', strtotime('-' . $i . ' days'));
        $row = $byDate[$date] ?? [];
        $point = [
            'date' => $date,
            'label' => gmdate('j M', strtotime($date . 'T00:00:00Z')),
            'page_views' => (int) ($row['page_views'] ?? 0),
            'product_views' => (int) ($row['product_views'] ?? 0),
            'whatsapp_clicks' => (int) ($row['whatsapp_clicks'] ?? 0),
            'checkout_starts' => (int) ($row['checkout_starts'] ?? 0),
            'paid_orders' => (int) ($row['paid_orders'] ?? 0),
        ];
        foreach ($totals as $key => $val) {
            $totals[$key] = $val + (int) $point[$key];
        }
        $series[] = $point;
    }

    // Rank top 5 products by anonymous views, supplemented by paid units sold in the same window.
    $topStmt = $pdo->prepare(
        "SELECT p.id, p.name, p.slug,
                COALESCE(v.view_count, 0) AS views,
                COALESCE(o.order_units, 0) AS units_sold
         FROM products p
         LEFT JOIN (
             SELECT product_id, SUM(views) AS view_count
             FROM product_daily_views
             WHERE business_id = :bid_v AND stat_date >= :start_v
             GROUP BY product_id
         ) v ON v.product_id = p.id
         LEFT JOIN (
             SELECT oi.product_id, SUM(oi.quantity) AS order_units
             FROM order_items oi
             INNER JOIN orders ord ON ord.id = oi.order_id
             WHERE oi.business_id = :bid_o
               AND ord.status IN ('paid', 'shipped', 'delivered')
               AND substr(COALESCE(ord.paid_at, ord.created_at), 1, 10) >= :start_o
             GROUP BY oi.product_id
         ) o ON o.product_id = p.id
         WHERE p.business_id = :bid_p
         ORDER BY views DESC, units_sold DESC, p.id DESC
         LIMIT 5"
    );
    $topStmt->execute([
        ':bid_v' => $businessId,
        ':start_v' => $startDate,
        ':bid_o' => $businessId,
        ':start_o' => $startDate,
        ':bid_p' => $businessId,
    ]);
    $topProducts = $topStmt->fetchAll() ?: [];

    return [
        'days' => $window,
        'totals' => $totals,
        'series' => $series,
        'top_products' => $topProducts,
    ];
}
