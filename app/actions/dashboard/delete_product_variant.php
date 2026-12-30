<?php
declare(strict_types=1);

/**
 * Purpose: Delete one structured product variant owned by the authenticated merchant at POST /dashboard/products/variants/delete.
 * Inputs: POST (csrf_token, id).
 * Outputs: JSON {ok} or 404 when variant belongs to another merchant.
 * Security notes: Guarded by require_merchant('store'), CSRF verified, business_id scoped.
 * Uses: require_merchant, verify_csrf_token, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
    $businessId = (int) $business['id'];

    $csrf = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token($csrf)) {
        json_response(['ok' => false, 'error' => 'Session expired. Refresh and try again.'], 403);
        return;
    }

    $id = (int) ($_POST['id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM product_variants WHERE id = :id AND business_id = :bid');
    $del->execute([':id' => $id, ':bid' => $businessId]);
    if ($del->rowCount() === 0) {
        json_response(['ok' => false, 'error' => 'Variant not found.'], 404);
        return;
    }

    json_response(['ok' => true]);
};
