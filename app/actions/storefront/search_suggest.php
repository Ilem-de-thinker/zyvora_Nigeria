<?php
declare(strict_types=1);

/**
 * Purpose: Instant storefront search suggestions JSON endpoint at GET /{slug}/search-suggest.
 * Inputs: $params['slug'], $_GET['q'], optional $_GET['category'].
 * Outputs: JSON {ok, products: [...], categories: [...]}.
 * Security notes: Prepared statements scoped strictly by business_id; strips FTS syntax via build_fts_query().
 * Uses: get_storefront_business, search_products_catalog, format_naira.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $slug = (string) ($params['slug'] ?? '');
    $found = get_storefront_business($pdo, $slug);
    if ($found === null || !empty($found['unavailable'])) {
        json_response(['ok' => false, 'products' => [], 'categories' => []], 404);
        return;
    }

    $bid = (int) $found['business']['id'];
    $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
    $cat = mb_substr(trim((string) ($_GET['category'] ?? '')), 0, 60);

    if ($q === '') {
        json_response(['ok' => true, 'products' => [], 'categories' => []]);
        return;
    }

    $res = search_products_catalog($pdo, $bid, [
        'q' => $q,
        'category' => $cat,
        'per_page' => 6,
        'sort' => 'featured',
    ]);

    $products = [];
    foreach ($res['items'] as $item) {
        $products[] = [
            'id' => (int) $item['id'],
            'name' => (string) $item['name'],
            'category' => (string) ($item['category_name'] ?? ''),
            'price_text' => format_naira((int) $item['price_kobo']),
            'image' => (string) ($item['src_480'] ?: $item['image_path'] ?: ''),
            'url' => '/' . $slug . '/product/' . (string) $item['slug'],
        ];
    }

    $cStmt = $pdo->prepare('SELECT name, slug FROM categories WHERE business_id = :bid AND name LIKE :q ORDER BY sort_order ASC LIMIT 4');
    $cStmt->execute([':bid' => $bid, ':q' => '%' . $q . '%']);
    $categories = [];
    foreach ($cStmt->fetchAll() ?: [] as $row) {
        $categories[] = [
            'name' => (string) $row['name'],
            'url' => '/' . $slug . '/products?category=' . rawurlencode((string) $row['slug']),
        ];
    }

    json_response(['ok' => true, 'products' => $products, 'categories' => $categories]);
};
