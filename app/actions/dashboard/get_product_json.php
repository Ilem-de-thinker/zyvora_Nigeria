<?php
declare(strict_types=1);

/**
 * Purpose: Return a single product and its ordered images as JSON at GET /dashboard/products/{id}.
 * Inputs: $settings (array), $pdo (PDO), $params (['id' => string]).
 * Outputs: JSON {ok: true, product: ..., images: ...} or HTTP 404 when missing or owned by another merchant.
 * Security notes: Guarded by require_merchant('store'); queries strictly include business_id and return 404 on mismatch.
 * Uses: require_merchant, json_response, products and product_images tables.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['business' => $business] = require_merchant($pdo, 'store');
    $businessId = (int) $business['id'];
    $productId = (int) ($params['id'] ?? 0);

    $stmt = $pdo->prepare(
        'SELECT id, category_id, name, slug, description, price_kobo, compare_at_kobo,
                variants_text, stock_qty, is_available, is_featured
         FROM products
         WHERE id = :id AND business_id = :bid
         LIMIT 1'
    );
    $stmt->execute([':id' => $productId, ':bid' => $businessId]);
    $product = $stmt->fetch();

    if (!is_array($product)) {
        json_response(['ok' => false, 'error' => 'Product not found.'], 404);
    }

    $imgStmt = $pdo->prepare(
        'SELECT id, image_path, sort_order
         FROM product_images
         WHERE product_id = :pid AND business_id = :bid
         ORDER BY sort_order ASC, id ASC'
    );
    $imgStmt->execute([':pid' => $productId, ':bid' => $businessId]);
    $images = $imgStmt->fetchAll() ?: [];
    $variants = get_product_variants($pdo, $businessId, $productId);

    json_response(['ok' => true, 'product' => $product, 'images' => $images, 'variants' => $variants]);
};
