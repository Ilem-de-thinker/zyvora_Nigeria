<?php
declare(strict_types=1);

/**
 * Purpose: Query product_variants scoped to a store and check whether a business is KYC-verified.
 * Inputs: $pdo (PDO), $businessId (int), $productId (int).
 * Outputs: Variant rows array and boolean KYC verification flag.
 * Security notes: Prepared statements scoped strictly by business_id.
 * Uses: product_variants and kyc_submissions tables.
 */

/**
 * Fetch active variants for one product owned by one business.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @param int $productId Target product ID.
 * @return array<int, array<string, mixed>>
 */
function get_product_variants(PDO $pdo, int $businessId, int $productId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, name, price_delta_kobo, stock_qty, is_active, sort_order
         FROM product_variants
         WHERE business_id = :bid AND product_id = :pid AND is_active = 1
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([':bid' => $businessId, ':pid' => $productId]);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * Return true if the business holds an admin-approved KYC submission.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Business ID to check.
 * @return bool
 */
function is_business_kyc_verified(PDO $pdo, int $businessId): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1 FROM kyc_submissions WHERE business_id = :bid AND status = 'approved' LIMIT 1"
    );
    $stmt->execute([':bid' => $businessId]);
    return $stmt->fetchColumn() !== false;
}

/**
 * Return active structured variant counts indexed by product_id for one business.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Store business ID.
 * @return array<int, int>
 */
function get_product_variant_counts(PDO $pdo, int $businessId): array
{
    $stmt = $pdo->prepare(
        'SELECT product_id, COUNT(*) AS cnt
         FROM product_variants
         WHERE business_id = :bid AND is_active = 1
         GROUP BY product_id'
    );
    $stmt->execute([':bid' => $businessId]);
    $map = [];
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $map[(int) $row['product_id']] = (int) $row['cnt'];
    }
    return $map;
}

/**
 * Return count and compact option names per product_id for storefront product cards.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Store business ID.
 * @return array<int, array{count: int, names: array<int, string>}>
 */
function get_product_variant_previews(PDO $pdo, int $businessId): array
{
    $stmt = $pdo->prepare(
        'SELECT product_id, name
         FROM product_variants
         WHERE business_id = :bid AND is_active = 1
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([':bid' => $businessId]);
    $out = [];
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $pid = (int) $row['product_id'];
        if (!isset($out[$pid])) {
            $out[$pid] = ['count' => 0, 'names' => []];
        }
        $out[$pid]['count']++;
        if (count($out[$pid]['names']) < 3) {
            $out[$pid]['names'][] = (string) $row['name'];
        }
    }
    return $out;
}

