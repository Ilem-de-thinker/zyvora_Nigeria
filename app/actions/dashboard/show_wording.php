<?php
declare(strict_types=1);

/**
 * Purpose: Render the Store Wording overrides screen at GET /dashboard/wording.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders app/views/dashboard/wording.php showing every editable label and its current value.
 * Security notes: Guarded by require_merchant(); escapes all values in view.
 * Uses: require_merchant, get_storefront_i18n, get_storefront_wording, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $defaults = get_storefront_i18n('en');
    $current = get_storefront_wording($business, $defaults);

    $rawOverrides = json_decode((string) ($business['wording_json'] ?? '{}'), true);
    $overrides = is_array($rawOverrides) ? $rawOverrides : [];

    echo render_view((string) $settings['paths']['views'], 'dashboard/wording', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Store wording — Dashboard',
        'activeSection' => 'wording',
        'user' => $user,
        'business' => $business,
        'defaults' => $defaults,
        'current' => $current,
        'overrides' => $overrides,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
