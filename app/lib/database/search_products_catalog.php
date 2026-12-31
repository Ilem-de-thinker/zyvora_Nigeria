<?php
declare(strict_types=1);

/**
 * Purpose: Full server-side catalog search, filtering, sorting, pagination, and instant FTS5 suggestions.
 * Inputs: $pdo (PDO), $businessId (int), $filters (array).
 * Outputs: Paginated products with 1st/2nd images, blur data, facets, and total count.
 * Security notes: Every query uses prepared statements scoped strictly by business_id; FTS tokens stripped of syntax operators.
 * Uses: products, categories, product_images, product_variants, products_fts.
 */

/**
 * Clean a user search string into safe FTS5 prefix tokens.
 *
 * @param string $query Raw query text.
 * @return string Safe FTS5 MATCH string or empty string.
 */
function build_fts_query(string $query): string
{
    $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', trim($query)) ?? '';
    $words = array_values(array_filter(preg_split('/\s+/', $clean) ?: [], static fn(string $w): bool => mb_strlen($w) >= 2));
    if ($words === []) {
        return '';
    }
    return implode(' ', array_map(static fn(string $w): string => $w . '*', array_slice($words, 0, 6)));
}

/**
 * Return matching product IDs using FTS5 first, falling back to LIKE + mild prefix typo tolerance.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Store ID.
 * @param string $query Search query.
 * @return array<int, int>|null Null when query is empty.
 */
function search_matching_product_ids(PDO $pdo, int $businessId, string $query): ?array
{
    $trimmed = trim($query);
    if ($trimmed === '') {
        return null;
    }

    if (!db_is_mysql($pdo)) {
        $fts = build_fts_query($trimmed);
        if ($fts !== '') {
            try {
                $stmt = $pdo->prepare(
                    'SELECT product_id FROM products_fts WHERE business_id = :bid AND products_fts MATCH :q LIMIT 200'
                );
                $stmt->execute([':bid' => $businessId, ':q' => $fts]);
                $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
                if ($ids !== []) {
                    return $ids;
                }
            } catch (Throwable) {
                // Fall through to LIKE query.
            }
        }
    }

    // Gentle LIKE fallback also tries a 4-char prefix to recover minor typos (works identically on SQLite and MySQL).
    $like = '%' . $trimmed . '%';
    $shortPrefix = mb_strlen($trimmed) >= 5 ? '%' . mb_substr($trimmed, 0, 4) . '%' : $like;
    $stmt = $pdo->prepare(
        "SELECT id FROM products
         WHERE business_id = :bid AND COALESCE(status, 'published') != 'draft'
AND (name LIKE :q OR description LIKE :q2 OR COALESCE(brand, '') LIKE :q3 OR COALESCE(tags, '') LIKE :q4 OR name LIKE :pfx)
         LIMIT 200"
    );
    $stmt->execute([':bid' => $businessId, ':q' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like, ':pfx' => $shortPrefix]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
}

/**
 * Query a paginated, server-filtered product catalog with primary + hover images and swatch previews.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Store ID.
 * @param array<string, mixed> $filters Filter parameters from query string.
 * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
 */
function search_products_catalog(PDO $pdo, int $businessId, array $filters = []): array
{
    $conds = ['p.business_id = :bid', "COALESCE(p.status, 'published') != 'draft'"];
    $params = [':bid' => $businessId];

    $search = trim((string) ($filters['q'] ?? ''));
    if ($search !== '') {
        $matchIds = search_matching_product_ids($pdo, $businessId, $search);
        if ($matchIds === []) {
            return ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'per_page' => 24];
        }
        $placeholders = [];
        foreach (array_values($matchIds ?? []) as $idx => $id) {
            $ph = ':mid_' . $idx;
            $placeholders[] = $ph;
            $params[$ph] = $id;
        }
        if ($placeholders !== []) {
            $conds[] = 'p.id IN (' . implode(',', $placeholders) . ')';
        }
    }

    $catSlug = trim((string) ($filters['category'] ?? ''));
    if ($catSlug !== '') {
        $cStmt = $pdo->prepare('SELECT id FROM categories WHERE business_id = :bid AND slug = :slug LIMIT 1');
        $cStmt->execute([':bid' => $businessId, ':slug' => $catSlug]);
        $catId = $cStmt->fetchColumn();
        if ($catId !== false) {
            $childStmt = $pdo->prepare('SELECT id FROM categories WHERE business_id = :bid AND parent_id = :pid');
            $childStmt->execute([':bid' => $businessId, ':pid' => (int) $catId]);
            $catIds = array_merge([(int) $catId], array_map('intval', $childStmt->fetchAll(PDO::FETCH_COLUMN) ?: []));
            $phs = [];
            foreach ($catIds as $idx => $cid) {
                $ph = ':cid_' . $idx;
                $phs[] = $ph;
                $params[$ph] = $cid;
            }
            $conds[] = 'p.category_id IN (' . implode(',', $phs) . ')';
        } else {
            return ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'per_page' => 24];
        }
    }

    if (!empty($filters['collection']) && $filters['collection'] === 'new') {
        $conds[] = 'p.is_new = 1';
    } elseif (!empty($filters['collection']) && $filters['collection'] === 'bestsellers') {
        $conds[] = '(p.is_best_seller = 1 OR p.sold_count > 0)';
    } elseif (!empty($filters['collection']) && $filters['collection'] === 'deals') {
        $conds[] = '(p.compare_at_kobo IS NOT NULL AND p.compare_at_kobo > p.price_kobo)';
    } elseif (!empty($filters['collection']) && $filters['collection'] === 'gifts') {
        $conds[] = 'p.gift_wrap_allowed = 1';
    }

    if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
        $conds[] = 'p.price_kobo >= :min_p';
        $params[':min_p'] = max(0, (int) round((float) $filters['min_price'] * 100));
    }
    if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
        $conds[] = 'p.price_kobo <= :max_p';
        $params[':max_p'] = max(0, (int) round((float) $filters['max_price'] * 100));
    }
    if (!empty($filters['in_stock'])) {
        $conds[] = 'p.is_available = 1';
    }
    if (!empty($filters['discount'])) {
        $conds[] = '(p.compare_at_kobo IS NOT NULL AND p.compare_at_kobo > p.price_kobo)';
    }
    if (!empty($filters['free_delivery'])) {
        $conds[] = 'p.free_delivery = 1';
    }
    if (!empty($filters['min_rating']) && is_numeric($filters['min_rating'])) {
        $conds[] = 'p.rating_avg >= :min_r';
        $params[':min_r'] = (float) $filters['min_rating'];
    }
    $optFilter = trim((string) ($filters['option'] ?? ''));
    if ($optFilter !== '') {
        $conds[] = '(EXISTS (SELECT 1 FROM product_option_values pov WHERE pov.product_id = p.id AND pov.business_id = p.business_id AND LOWER(pov.value) = LOWER(:optv))
                     OR EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND pv.business_id = p.business_id AND pv.is_active = 1 AND LOWER(pv.name) LIKE LOWER(:optlike)))';
        $params[':optv'] = $optFilter;
        $params[':optlike'] = '%' . $optFilter . '%';
    }

    $where = implode(' AND ', $conds);
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM products p WHERE ' . $where);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $perPage = max(4, min(48, (int) ($filters['per_page'] ?? 20)));
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($pages, (int) ($filters['page'] ?? 1)));
    $offset = ($page - 1) * $perPage;

    $sort = (string) ($filters['sort'] ?? 'featured');
    $orderSql = match ($sort) {
        'price_asc' => 'p.is_available DESC, p.price_kobo ASC, p.id DESC',
        'price_desc' => 'p.is_available DESC, p.price_kobo DESC, p.id DESC',
        'newest' => 'p.is_new DESC, p.id DESC',
        'rating' => 'p.rating_avg DESC, p.rating_count DESC, p.id DESC',
        'discount' => '(CASE WHEN p.compare_at_kobo > p.price_kobo AND p.compare_at_kobo > 0 THEN ((p.compare_at_kobo - p.price_kobo) * 100.0 / p.compare_at_kobo) ELSE 0 END) DESC, p.id DESC',
        default => 'p.is_featured DESC, p.is_available DESC, p.sort_order ASC, p.id DESC',
    };

    $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS image_path,
                (SELECT pi.src_480 FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS src_480,
                (SELECT pi.src_960 FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS src_960,
                (SELECT pi.blur_data FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS blur_data,
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1 OFFSET 1) AS second_image_path
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id AND c.business_id = p.business_id
            WHERE ' . $where . '
            ORDER BY ' . $orderSql . '
            LIMIT ' . $perPage . ' OFFSET ' . $offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll() ?: [];

    // Attach swatch previews in one batch query.
    if ($items !== []) {
        $ids = array_map(static fn(array $r): int => (int) $r['id'], $items);
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $swStmt = $pdo->prepare(
            "SELECT product_id, value, swatch_hex, swatch_image, images_json
             FROM product_option_values
             WHERE business_id = ? AND swatch_hex IS NOT NULL AND TRIM(swatch_hex) != '' AND product_id IN ($ph)
             ORDER BY sort_order ASC, id ASC"
        );
        $swStmt->execute(array_merge([$businessId], $ids));
        $swMap = [];
        foreach ($swStmt->fetchAll() ?: [] as $sw) {
            $pid = (int) $sw['product_id'];
            if (count($swMap[$pid] ?? []) < 5) {
                $imgs = json_decode((string) ($sw['images_json'] ?? '[]'), true);
                $swMap[$pid][] = [
                    'value' => (string) $sw['value'],
                    'hex' => (string) $sw['swatch_hex'],
                    'image' => (string) (is_array($imgs) && !empty($imgs[0]) ? $imgs[0] : ($sw['swatch_image'] ?? '')),
                ];
            }
        }
        foreach ($items as &$item) {
            $item['swatches'] = $swMap[(int) $item['id']] ?? [];
        }
        unset($item);
    }

    return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
}

/**
 * Return distinct filterable option values (colours, sizes, materials) for a store's sidebar filters.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Store ID.
 * @return array<string, array<int, array{value: string, hex: string}>>
 */
function get_catalog_filter_facets(PDO $pdo, int $businessId): array
{
    $stmt = $pdo->prepare(
        "SELECT g.name AS group_name, v.value, COALESCE(MAX(v.swatch_hex), '') AS hex
         FROM product_option_values v
         JOIN product_option_groups g ON g.id = v.group_id AND g.business_id = v.business_id
         WHERE v.business_id = :bid
         GROUP BY g.name, v.value
         ORDER BY g.name ASC, v.value ASC
         LIMIT 120"
    );
    $stmt->execute([':bid' => $businessId]);
    $facets = [];
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $g = (string) $row['group_name'];
        $facets[$g][] = ['value' => (string) $row['value'], 'hex' => (string) $row['hex']];
    }
    return $facets;
}
