<?php
declare(strict_types=1);

/**
 * Purpose: Enforce server-side merchant plan limits for products, services, and per-product images.
 * Inputs: $settings (array), $pdo (PDO), $businessId (int), $resource ('products'|'services'|'product_images'), $additional (int), optional $productId (int).
 * Outputs: Array ['ok' => bool, 'limit' => int, 'current' => int, 'message' => string].
 * Security notes: Always checks live SQLite counts scoped by business_id on the server; never trusts client counters.
 * Uses: get_merchant_plan, products, services, product_images tables.
 */

/**
 * Verify whether adding $additional items/images stays within the merchant's current plan limit.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @param string $resource Limit resource key: 'products', 'services', or 'product_images'.
 * @param int $additional Number of new records being added.
 * @param int $productId Target product ID when checking 'product_images'.
 * @return array{ok: bool, limit: int, current: int, message: string}
 */
function check_plan_limit(
    array $settings,
    PDO $pdo,
    int $businessId,
    string $resource,
    int $additional = 1,
    int $productId = 0
): array {
    $plan = get_merchant_plan($settings, $pdo, $businessId);

    if ($resource === 'product_images') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM product_images WHERE business_id = :bid AND product_id = :pid');
        $stmt->execute([':bid' => $businessId, ':pid' => $productId]);
        $current = (int) $stmt->fetchColumn();
        $limit = $plan['max_images'];
        $ok = ($current + $additional) <= $limit;

        return [
            'ok' => $ok,
            'limit' => $limit,
            'current' => $current,
            'message' => $ok ? '' : "Each product can have up to {$limit} images.",
        ];
    }

    $table = $resource === 'services' ? 'services' : 'products';
    $label = $resource === 'services' ? 'services' : 'products';
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE business_id = :bid");
    $stmt->execute([':bid' => $businessId]);
    $current = (int) $stmt->fetchColumn();
    $limit = $plan['max_items'];
    $ok = ($current + $additional) <= $limit;

    return [
        'ok' => $ok,
        'limit' => $limit,
        'current' => $current,
        'message' => $ok ? '' : "Your {$plan['name']} plan allows up to {$limit} {$label}. Upgrade in Billing to add more.",
    ];
}
