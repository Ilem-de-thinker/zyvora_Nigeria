<?php
declare(strict_types=1);

/**
 * Purpose: Create or update one structured product variant (name, price delta, stock) at POST /dashboard/products/variants/save.
 * Inputs: POST (csrf_token, product_id, id optional, name, price_delta_naira, stock_qty).
 * Outputs: JSON {ok, variant} or 404 when product belongs to another merchant.
 * Security notes: Guarded by require_merchant('store'), CSRF verified, business_id scoped (404 on foreign product).
 * Uses: require_merchant, verify_csrf_token, parse_naira_to_kobo, json_response.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
    $businessId = (int) $business['id'];

    $csrf = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token($csrf)) {
        json_response(['ok' => false, 'error' => 'Session expired. Refresh and try again.'], 403);
        return;
    }

    $productId = (int) ($_POST['product_id'] ?? 0);
    $pCheck = $pdo->prepare('SELECT id FROM products WHERE id = :pid AND business_id = :bid LIMIT 1');
    $pCheck->execute([':pid' => $productId, ':bid' => $businessId]);
    if ($pCheck->fetchColumn() === false) {
        json_response(['ok' => false, 'error' => 'Product not found.'], 404);
        return;
    }

    $variantId = (int) ($_POST['id'] ?? 0);
    $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80);
    if ($name === '') {
        json_response(['ok' => false, 'error' => 'Enter a variant option name (e.g. Large / Black).'], 422);
        return;
    }

    $rawDelta = trim((string) ($_POST['price_delta_naira'] ?? '0'));
    $isNegative = str_starts_with($rawDelta, '-');
    $absKobo = (int) (parse_naira_to_kobo(ltrim($rawDelta, '+-')) ?? 0);
    $deltaKobo = $isNegative ? -$absKobo : $absKobo;

    $rawStock = trim((string) ($_POST['stock_qty'] ?? ''));
    $stockQty = $rawStock === '' ? null : max(0, (int) $rawStock);
    $now = gmdate('c');

    if ($variantId > 0) {
        $upd = $pdo->prepare(
            'UPDATE product_variants
             SET name = :name, price_delta_kobo = :delta, stock_qty = :stock, updated_at = :now
             WHERE id = :id AND product_id = :pid AND business_id = :bid'
        );
        $upd->execute([':name' => $name, ':delta' => $deltaKobo, ':stock' => $stockQty, ':now' => $now, ':id' => $variantId, ':pid' => $productId, ':bid' => $businessId]);
        if ($upd->rowCount() === 0) {
            json_response(['ok' => false, 'error' => 'Variant not found.'], 404);
            return;
        }
    } else {
        $pdo->prepare(
            'INSERT INTO product_variants (business_id, product_id, name, price_delta_kobo, stock_qty, is_active, sort_order, created_at, updated_at)
             VALUES (:bid, :pid, :name, :delta, :stock, 1, 0, :created_at, :updated_at)'
        )->execute([':bid' => $businessId, ':pid' => $productId, ':name' => $name, ':delta' => $deltaKobo, ':stock' => $stockQty, ':created_at' => $now, ':updated_at' => $now]);
        $variantId = (int) $pdo->lastInsertId();
    }

    json_response([
        'ok' => true,
        'variant' => [
            'id' => $variantId,
            'product_id' => $productId,
            'name' => $name,
            'price_delta_kobo' => $deltaKobo,
            'stock_qty' => $stockQty,
        ],
    ]);
};
