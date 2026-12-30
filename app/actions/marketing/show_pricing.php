<?php
declare(strict_types=1);

/**
 * Purpose: Render the Pricing page at GET /pricing using plans from app/config/plans.php.
 * Inputs: $settings (array), $pdo (PDO), $params (array).
 * Outputs: Renders app/views/page_pricing.php with monthly/yearly kobo-formatted plan prices.
 * Security notes: Reads prices solely from server config (integer kobo).
 * Uses: prepare_plans_view, render_view, app/views/page_pricing.php.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $plans = prepare_plans_view((string) $settings['paths']['root']);

    echo render_view((string) $settings['paths']['views'], 'page_pricing', [
        'appName' => (string) $settings['app_name'],
        'pageTitle' => 'Pricing — Zyvora NG',
        'activeNav' => 'pricing',
        'plans' => $plans,
    ]);
};
