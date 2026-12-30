<?php
declare(strict_types=1);

/**
 * Purpose: Render the read-only Products management list for Store-type merchants at GET /dashboard/products.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders dashboard/products.php with product thumbnails, stock status, category, and modal forms.
 * Security notes: Guarded by require_merchant('store'); scoped strictly to business_id.
 * Uses: require_merchant, get_merchant_plan, check_plan_limit, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'store');
    $businessId = (int) $business['id'];

    $stmt = $pdo->prepare(
        'SELECT p.id, p.name, p.slug, p.price_kobo, p.compare_at_kobo, p.is_available,
                p.is_featured, p.stock_qty, p.category_id, c.name AS category_name,
                (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id AND pi.business_id = p.business_id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS thumb_path
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id AND c.business_id = p.business_id
         WHERE p.business_id = :bid
         ORDER BY p.sort_order ASC, p.id DESC'
    );
    $stmt->execute([':bid' => $businessId]);
    $products = $stmt->fetchAll() ?: [];

    $catStmt = $pdo->prepare('SELECT id, name FROM categories WHERE business_id = :bid ORDER BY sort_order ASC, name ASC');
    $catStmt->execute([':bid' => $businessId]);
    $categories = $catStmt->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'dashboard/products', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Products — ' . (string) $business['name'],
        'activeSection' => 'products',
        'user' => $user,
        'business' => $business,
        'products' => $products,
        'categories' => $categories,
        'variantCounts' => get_product_variant_counts($pdo, $businessId),
        'plan' => get_merchant_plan($settings, $pdo, $businessId),
        'limitInfo' => check_plan_limit($settings, $pdo, $businessId, 'products', 1),
        'aiEnabled' => is_ai_enabled($settings),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
