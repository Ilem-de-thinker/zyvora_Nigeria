<?php
declare(strict_types=1);

/**
 * Purpose: Atomically increment a privacy-friendly daily counter for a business (no cookies, no personal data).
 * Inputs: $pdo (PDO), $businessId (int), $metric (allowlisted column), optional $productId (int|null).
 * Outputs: None; upserts daily_analytics and optional product_daily_views rows for today (UTC YYYY-MM-DD).
 * Security notes: Strict allowlist maps metric names to static SQL column identifiers; parameterized business/product IDs.
 * Uses: daily_analytics and product_daily_views tables.
 */

/**
 * Increment one daily business analytics counter using an atomic SQLite upsert.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @param string $metric One of page_views, product_views, whatsapp_clicks, checkout_starts, paid_orders.
 * @param int|null $productId Optional product ID when recording product_views.
 * @return void
 */
function track_daily_stat(PDO $pdo, int $businessId, string $metric, ?int $productId = null): void
{
    if ($businessId <= 0) {
        return;
    }

    $allowed = ['page_views', 'product_views', 'whatsapp_clicks', 'checkout_starts', 'paid_orders'];
    if (!in_array($metric, $allowed, true)) {
        return;
    }

    $today = gmdate('Y-m-d');

    // Static column name comes strictly from the allowlist above; never from user input.
    $col = $metric;
    if (db_is_mysql($pdo)) {
        $sql = "INSERT INTO daily_analytics (business_id, stat_date, {$col}) VALUES (:bid, :d, 1)
                ON DUPLICATE KEY UPDATE {$col} = {$col} + 1";
        $prodSql = 'INSERT INTO product_daily_views (business_id, product_id, stat_date, views)
                    VALUES (:bid, :pid, :d, 1)
                    ON DUPLICATE KEY UPDATE views = views + 1';
    } else {
        $sql = "INSERT INTO daily_analytics (business_id, stat_date, {$col}) VALUES (:bid, :d, 1)
                ON CONFLICT(business_id, stat_date) DO UPDATE SET {$col} = {$col} + 1";
        $prodSql = 'INSERT INTO product_daily_views (business_id, product_id, stat_date, views)
                    VALUES (:bid, :pid, :d, 1)
                    ON CONFLICT(business_id, product_id, stat_date) DO UPDATE SET views = views + 1';
    }

    $pdo->prepare($sql)->execute([':bid' => $businessId, ':d' => $today]);

    // Track per-product anonymous view counts so merchants can see their top products.
    if ($metric === 'product_views' && $productId !== null && $productId > 0) {
        $pdo->prepare($prodSql)->execute([':bid' => $businessId, ':pid' => $productId, ':d' => $today]);
    }
}
