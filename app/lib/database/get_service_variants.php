<?php
declare(strict_types=1);

/**
 * Purpose: Query active service_variants scoped strictly to a Business merchant.
 * Inputs: $pdo (PDO), $businessId (int), $serviceId (int).
 * Outputs: Ordered list of service variant rows or count map indexed by service_id.
 * Security notes: Prepared statements scoped strictly by business_id.
 * Uses: service_variants table.
 */

/**
 * Fetch active variants/packages for one service owned by one business.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @param int $serviceId Target service ID.
 * @return array<int, array<string, mixed>>
 */
function get_service_variants(PDO $pdo, int $businessId, int $serviceId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, name, price_delta_kobo, duration_label, is_active, sort_order
         FROM service_variants
         WHERE business_id = :bid AND service_id = :sid AND is_active = 1
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([':bid' => $businessId, ':sid' => $serviceId]);
    $rows = $stmt->fetchAll();
    return is_array($rows) ? $rows : [];
}

/**
 * Return active variant counts indexed by service_id for one business.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @return array<int, int>
 */
function get_service_variant_counts(PDO $pdo, int $businessId): array
{
    $stmt = $pdo->prepare(
        'SELECT service_id, COUNT(*) AS cnt
         FROM service_variants
         WHERE business_id = :bid AND is_active = 1
         GROUP BY service_id'
    );
    $stmt->execute([':bid' => $businessId]);
    $map = [];
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $map[(int) $row['service_id']] = (int) $row['cnt'];
    }
    return $map;
}

/**
 * Return active variant counts and up to three option names indexed by service_id.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @return array<int, array{count: int, names: array<int, string>}>
 */
function get_service_variant_previews(PDO $pdo, int $businessId): array
{
    $stmt = $pdo->prepare(
        'SELECT service_id, name
         FROM service_variants
         WHERE business_id = :bid AND is_active = 1
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([':bid' => $businessId]);
    $out = [];
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $sid = (int) $row['service_id'];
        if (!isset($out[$sid])) {
            $out[$sid] = ['count' => 0, 'names' => []];
        }
        $out[$sid]['count']++;
        if (count($out[$sid]['names']) < 3) {
            $out[$sid]['names'][] = (string) $row['name'];
        }
    }
    return $out;
}

