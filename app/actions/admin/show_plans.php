<?php
declare(strict_types=1);

/**
 * Purpose: Display subscription plans editor at GET /admin/plans.
 * Inputs: $settings (array), $pdo (PDO).
 * Outputs: Renders admin/plans.php with integer kobo prices and edit modal triggers.
 * Security notes: Guarded by require_admin(); prices are stored and edited strictly in integer kobo.
 * Uses: require_admin, format_naira, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);

    $plans = $pdo->query(
        'SELECT id, code, name, monthly_kobo, yearly_kobo, max_items, max_images, is_active, updated_at
         FROM plans ORDER BY monthly_kobo ASC, id ASC'
    )->fetchAll() ?: [];

    echo render_view((string) $settings['paths']['views'], 'admin/plans', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Plans — Admin — Zyvora NG',
        'activeSection' => 'plans',
        'admin' => $admin,
        'plans' => $plans,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
