<?php
declare(strict_types=1);

/**
 * Purpose: Display merchant delivery options and store policies editor at GET /dashboard/delivery.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders dashboard/delivery.php with pickup, flat/area fees, and delivery/refund/contact notes.
 * Security notes: Guarded by require_merchant('store'); scoped strictly to authenticated owner's business_id.
 * Uses: require_merchant, get_delivery_options, generate_csrf_token, get_flash_message, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo, 'store');

    echo render_view((string) $settings['paths']['views'], 'dashboard/delivery', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Delivery & policies — ' . (string) $business['name'],
        'activeSection' => 'delivery',
        'user' => $user,
        'business' => $business,
        'delivery' => get_delivery_options($business),
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
