<?php
declare(strict_types=1);

/**
 * Purpose: Render the Categories list for a merchant at GET /dashboard/categories.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders dashboard/categories.php with create/edit/delete modals.
 * Security notes: Guarded by require_merchant(); scoped strictly to business_id.
 * Uses: require_merchant, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $stmt = $pdo->prepare(
        'SELECT c.id, c.name, c.slug, c.sort_order,
                (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.business_id = c.business_id) AS product_count
         FROM categories c
         WHERE c.business_id = :bid
         ORDER BY c.sort_order ASC, c.name ASC'
    );
    $stmt->execute([':bid' => (int) $business['id']]);
    $categories = $stmt->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'dashboard/categories', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Categories — ' . (string) $business['name'],
        'activeSection' => 'categories',
        'user' => $user,
        'business' => $business,
        'categories' => $categories,
        'aiEnabled' => is_ai_enabled($settings),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
