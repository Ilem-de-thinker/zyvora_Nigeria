<?php
declare(strict_types=1);

/**
 * Purpose: Read app/config/plans.php and add display strings formatted from integer kobo.
 * Inputs: $basePath (string) project root directory.
 * Outputs: Array of plan records ready for partials/pricing_card.php.
 * Security notes: Static config read only; never accepts client-supplied prices.
 * Uses: app/config/plans.php, app/lib/text/format_naira.php.
 */

/**
 * Load plans from config and format monthly/yearly Naira labels using integer kobo math.
 *
 * @param string $basePath Absolute path to the project root directory.
 * @return array<int, array<string, mixed>>
 */
function prepare_plans_view(string $basePath): array
{
    $plans = require rtrim($basePath, '/') . '/app/config/plans.php';
    $formatted = [];

    foreach ($plans as $plan) {
        $monthlyKobo = (int) ($plan['monthly_kobo'] ?? 0);
        $yearlyKobo = (int) ($plan['yearly_kobo'] ?? 0);
        $code = (string) ($plan['code'] ?? '');

        $formatted[] = array_merge($plan, [
            'is_free' => $monthlyKobo === 0 && $yearlyKobo === 0,
            'monthly_display' => $monthlyKobo === 0 ? '₦0' : format_naira($monthlyKobo),
            'yearly_display' => $yearlyKobo === 0 ? '₦0' : format_naira($yearlyKobo),
            'featured' => $code === 'pro',
        ]);
    }

    return $formatted;
}
