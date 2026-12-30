<?php
declare(strict_types=1);

/**
 * Purpose: Fetch storefront 2-level categories and products with images, scoped strictly to one business_id.
 * Inputs: $pdo (PDO), $businessId (int), optional filters.
 * Outputs: Associative arrays of categories/trees or products.
 * Security notes: Every query uses prepared statements scoped strictly by business_id.
 * Uses: categories, products, product_images tables.
 */

/**
 * Load all categories (including parent_id, media, and description) belonging to one storefront business.
 */
function get_storefront_categories(PDO $pdo, int $businessId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, parent_id, name, slug, description, image_path, banner_path, is_featured, sort_order
         FROM categories
         WHERE business_id = :business_id
         ORDER BY COALESCE(parent_id, 0) ASC, sort_order ASC, name ASC'
    );
    $stmt->execute([':business_id' => $businessId]);
    return $stmt->fetchAll() ?: [];
}

/**
 * Organize flat category rows into a 2-level tree with children arrays for mega-menus.
 */
function build_category_tree(array $categories): array
{
    $roots = [];
    $children = [];
    foreach ($categories as $cat) {
        $pid = (int) ($cat['parent_id'] ?? 0);
        if ($pid > 0) {
            $children[$pid][] = $cat;
        } else {
            $cat['children'] = [];
            $roots[(int) $cat['id']] = $cat;
        }
    }
    foreach ($children as $pid => $subs) {
        if (isset($roots[$pid])) {
            $roots[$pid]['children'] = $subs;
        }
    }
    return array_values($roots);
}

/**
 * Load products for a storefront with optional category filter, search query, featured flag, and limit.
 */
function get_storefront_products(
    PDO $pdo,
    int $businessId,
    string $categorySlug = '',
    string $search = '',
    bool $featuredOnly = false,
    int $limit = 60,
    string $sort = 'featured'
): array {
    $conditions = ['p.business_id = :business_id', 'COALESCE(p.status, "published") != "draft"', 'COALESCE(p.hidden_by_plan, 0) = 0'];
    $params = [':business_id' => $businessId];

    if ($featuredOnly) {
        $conditions[] = 'p.is_featured = 1';
    }
    if ($categorySlug !== '') {
        $conditions[] = 'c.slug = :category_slug';
        $params[':category_slug'] = $categorySlug;
    }
    if ($search !== '') {
        $conditions[] = '(p.name LIKE :search OR p.description LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    $orderSql = match ($sort) {
        'price_asc' => 'p.is_available DESC, p.price_kobo ASC, p.id DESC',
        'price_desc' => 'p.is_available DESC, p.price_kobo DESC, p.id DESC',
        'newest' => 'p.is_new DESC, p.id DESC',
        default => 'p.is_featured DESC, p.sort_order ASC, p.id DESC',
    };

    $safeLimit = max(1, min(100, $limit));
    $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                   (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS image_path,
                   (SELECT pi.src_480 FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS src_480,
                   (SELECT pi.src_960 FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS src_960,
                   (SELECT pi.blur_data FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS blur_data,
                   (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1 OFFSET 1) AS second_image_path
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id AND c.business_id = p.business_id
            WHERE ' . implode(' AND ', $conditions) . '
            ORDER BY ' . $orderSql . '
            LIMIT ' . $safeLimit;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll() ?: [];
}
