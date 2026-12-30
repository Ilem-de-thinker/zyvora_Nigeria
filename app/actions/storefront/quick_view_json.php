<?php
declare(strict_types=1);

/**
 * Purpose: Return safe JSON product payload for the storefront Quick View modal at GET /{slug}/quick-view/{id}.
 * Inputs: $params['slug'], $params['id'].
 * Outputs: JSON {ok, product, images, variants} or 404 when missing or owned by another store.
 * Security notes: Scoped strictly by business_id; returns 404 for foreign/draft products.
 * Uses: get_storefront_business, get_product_variants, format_naira.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $productId = (int) ($params['id'] ?? 0);
    $found = get_storefront_business($pdo, $slug);
    if ($found === null || !empty($found['unavailable']) || $productId <= 0) {
        json_response(['ok' => false, 'error' => 'Not found.'], 404);
        return;
    }

    $bid = (int) $found['business']['id'];
    $stmt = $pdo->prepare(
        'SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id AND c.business_id = p.business_id
         WHERE p.id = :pid AND p.business_id = :bid AND COALESCE(p.status, "published") != "draft"
         LIMIT 1'
    );
    $stmt->execute([':pid' => $productId, ':bid' => $bid]);
    $product = $stmt->fetch();
    if (!is_array($product)) {
        json_response(['ok' => false, 'error' => 'Product not found.'], 404);
        return;
    }

    $imgStmt = $pdo->prepare('SELECT image_path, src_480, src_960, alt_text, variant_value FROM product_images WHERE business_id = :bid AND product_id = :pid ORDER BY sort_order ASC, id ASC LIMIT 8');
    $imgStmt->execute([':bid' => $bid, ':pid' => $productId]);
    $images = $imgStmt->fetchAll() ?: [];

    $variants = get_product_variants($pdo, $bid, $productId);
    $baseKobo = (int) $product['price_kobo'];
    $outVars = [];
    foreach ($variants as $v) {
        $vPrice = max(0, $baseKobo + (int) ($v['price_delta_kobo'] ?? 0));
        $outVars[] = [
            'id' => (int) $v['id'],
            'name' => (string) $v['name'],
            'price_kobo' => $vPrice,
            'price_text' => format_naira($vPrice),
            'stock_qty' => $v['stock_qty'] === null ? null : (int) $v['stock_qty'],
            'image' => (string) ($v['image_path'] ?? ''),
        ];
    }

    $highlights = json_decode((string) ($product['highlights_json'] ?? '[]'), true);
    json_response([
        'ok' => true,
        'product' => [
            'id' => (int) $product['id'],
            'name' => (string) $product['name'],
            'brand' => (string) ($product['brand'] ?? ''),
            'category' => (string) ($product['category_name'] ?? ''),
            'description' => mb_substr((string) ($product['short_description'] ?: $product['description'] ?: ''), 0, 260),
            'price_kobo' => $baseKobo,
            'price_text' => format_naira($baseKobo),
            'compare_text' => !empty($product['compare_at_kobo']) && (int) $product['compare_at_kobo'] > $baseKobo ? format_naira((int) $product['compare_at_kobo']) : '',
            'is_available' => (int) ($product['is_available'] ?? 1) === 1,
            'url' => '/' . $slug . '/product/' . (string) $product['slug'],
            'highlights' => is_array($highlights) ? array_slice(array_map('strval', $highlights), 0, 4) : [],
        ],
        'images' => $images,
        'variants' => $outVars,
    ]);
};
