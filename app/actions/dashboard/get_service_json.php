<?php
declare(strict_types=1);

/**
 * Purpose: Return a single service as JSON at GET /dashboard/services/{id}.
 * Inputs: $params (['id' => string]).
 * Outputs: JSON {ok: true, service: ...} or HTTP 404 when missing or owned by another merchant.
 * Security notes: Guarded by require_merchant('business'); strictly scoped to business_id.
 * Uses: require_merchant, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'business');
    $stmt = $pdo->prepare(
        'SELECT id, name, slug, description, price_kobo, price_label, duration_label, image_path, is_featured, is_active
         FROM services
         WHERE id = :id AND business_id = :bid
         LIMIT 1'
    );
    $stmt->execute([':id' => (int) ($params['id'] ?? 0), ':bid' => (int) $business['id']]);
    $service = $stmt->fetch();

    if (!is_array($service)) {
        json_response(['ok' => false, 'error' => 'Service not found.'], 404);
    }

    $variants = get_service_variants($pdo, (int) $business['id'], (int) $service['id']);
    json_response(['ok' => true, 'service' => $service, 'variants' => $variants]);
};
