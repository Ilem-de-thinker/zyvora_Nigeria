<?php
declare(strict_types=1);

/**
 * Purpose: Render the merchant Billing & plan screen at GET /dashboard/billing.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders dashboard/billing.php with current plan, renewal date, item usage, and upgrade cards (wired in Prompt 7).
 * Security notes: Guarded by require_merchant(); reads prices strictly from server-side app/config/plans.php.
 * Uses: require_merchant, get_merchant_plan, check_plan_limit, prepare_plans_view, render_view.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    $businessId = (int) $business['id'];
    $resource = (string) $business['type'] === 'store' ? 'products' : 'services';

    $planRows = $pdo->query(
        'SELECT code, name, monthly_kobo, yearly_kobo, max_items, max_images, allow_custom_color
         FROM plans WHERE is_active = 1 ORDER BY monthly_kobo ASC, id ASC'
    )->fetchAll() ?: [];

    $plans = [];
    foreach ($planRows as $row) {
        $monthlyKobo = (int) $row['monthly_kobo'];
        $yearlyKobo = (int) $row['yearly_kobo'];
        $plans[] = [
            'code' => (string) $row['code'],
            'name' => (string) $row['name'],
            'monthly_kobo' => $monthlyKobo,
            'yearly_kobo' => $yearlyKobo,
            'max_items' => (int) $row['max_items'],
            'max_images' => max(1, (int) ($row['max_images'] ?? 6)),
            'allow_custom_color' => (bool) $row['allow_custom_color'],
            'monthly_display' => $monthlyKobo === 0 ? '₦0' : format_naira($monthlyKobo),
            'yearly_display' => $yearlyKobo === 0 ? '₦0' : format_naira($yearlyKobo),
            'is_free' => $monthlyKobo === 0 && $yearlyKobo === 0,
        ];
    }
    if ($plans === []) {
        $plans = prepare_plans_view((string) $settings['paths']['root']);
    }

    echo render_view((string) $settings['paths']['views'], 'dashboard/billing', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Billing — ' . (string) $business['name'],
        'activeSection' => 'billing',
        'user' => $user,
        'business' => $business,
        'plan' => get_merchant_plan($settings, $pdo, $businessId),
        'usage' => check_plan_limit($settings, $pdo, $businessId, $resource, 0),
        'resourceLabel' => $resource,
        'plans' => $plans,
        'csrfToken' => generate_csrf_token(),
        'flashes' => get_flash_message(),
    ]);
};
