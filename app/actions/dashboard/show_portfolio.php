<?php
declare(strict_types=1);

/**
 * Purpose: Render the Portfolio gallery management screen at GET /dashboard/portfolio.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders dashboard/portfolio.php with image grid and create/edit/delete modals.
 * Security notes: Guarded by require_merchant('business'); scoped strictly to business_id.
 * Uses: require_merchant, render_view, generate_csrf_token, get_flash_message.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'business');
    $stmt = $pdo->prepare(
        'SELECT id, title, description, image_path, client_name, completed_on, category, is_featured
         FROM portfolio_items
         WHERE business_id = :bid
         ORDER BY sort_order ASC, id DESC'
    );
    $stmt->execute([':bid' => (int) $business['id']]);
    $items = $stmt->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'dashboard/portfolio', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Portfolio — ' . (string) $business['name'],
        'activeSection' => 'portfolio',
        'user' => $user,
        'business' => $business,
        'items' => $items,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
