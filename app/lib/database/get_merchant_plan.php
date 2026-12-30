<?php
declare(strict_types=1);

/**
 * Purpose: Resolve a merchant's effective plan details (active paid, grace, or Starter fallback).
 * Inputs: $settings (array), $pdo (PDO), $businessId (int).
 * Outputs: Array describing plan code, name, limits (max_items, max_images), allow_custom_color, allow_remove_branding, status, billing_cycle, ends_at, grace_ends_at.
 * Security notes: Uses prepared statements scoped by business_id; never trusts client-supplied plan data.
 * Uses: subscriptions, plans tables, check_subscription_status, normalize_plan_code.
 */

/**
 * Return the active (or Starter fallback on downgrade) plan and renewal metadata for a merchant.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Merchant business ID.
 * @return array{code: string, name: string, max_items: int, max_images: int, allow_custom_color: bool, allow_remove_branding: bool, status: string, billing_cycle: string, ends_at: string|null, grace_ends_at: string|null}
 */
function get_merchant_plan(array $settings, PDO $pdo, int $businessId): array
{
    $subCheck = check_subscription_status($pdo, $businessId);

    // If paid subscription is active or within 7-day grace window, return its plan limits.
    if (in_array($subCheck['status'], ['active', 'grace'], true)) {
        $stmt = $pdo->prepare(
            'SELECT s.billing_cycle, s.ends_at,
                    p.code, p.name, p.max_items, p.max_images, p.allow_custom_color,
                    COALESCE(p.allow_remove_branding, 0) AS allow_remove_branding
             FROM subscriptions s
             INNER JOIN plans p ON p.id = s.plan_id
             WHERE s.business_id = :business_id
             ORDER BY s.id DESC
             LIMIT 1'
        );
        $stmt->execute([':business_id' => $businessId]);
        $row = $stmt->fetch();

        if (is_array($row)) {
            return [
                'code' => normalize_plan_code((string) $row['code']),
                'name' => (string) $row['name'],
                'max_items' => (int) $row['max_items'],
                'max_images' => max(1, (int) ($row['max_images'] ?? 6)),
                'allow_custom_color' => (bool) $row['allow_custom_color'],
                'allow_remove_branding' => (bool) ($row['allow_remove_branding'] ?? false),
                'status' => $subCheck['status'],
                'billing_cycle' => (string) $row['billing_cycle'],
                'ends_at' => $row['ends_at'] !== null ? (string) $row['ends_at'] : null,
                'grace_ends_at' => $subCheck['grace_ends_at'],
            ];
        }
    }

    // Default or downgraded merchants resolve cleanly to Starter (free forever) from plans table/config.
    $freeStmt = $pdo->query("SELECT code, name, max_items, max_images, allow_custom_color, COALESCE(allow_remove_branding, 0) AS allow_remove_branding FROM plans WHERE code IN ('free', 'starter') LIMIT 1");
    $freeRow = $freeStmt ? $freeStmt->fetch() : false;
    if (is_array($freeRow)) {
        return [
            'code' => 'starter',
            'name' => (string) ($freeRow['name'] ?: 'Starter'),
            'max_items' => (int) $freeRow['max_items'],
            'max_images' => max(1, (int) ($freeRow['max_images'] ?? 6)),
            'allow_custom_color' => (bool) $freeRow['allow_custom_color'],
            'allow_remove_branding' => (bool) ($freeRow['allow_remove_branding'] ?? false),
            'status' => $subCheck['status'],
            'billing_cycle' => 'free',
            'ends_at' => $subCheck['ends_at'],
            'grace_ends_at' => $subCheck['grace_ends_at'],
        ];
    }

    $plans = require (string) $settings['paths']['root'] . '/app/config/plans.php';
    $free = $plans[0] ?? ['code' => 'starter', 'name' => 'Starter', 'max_items' => 10, 'max_images' => 6, 'allow_custom_color' => false, 'allow_remove_branding' => false];

    return [
        'code' => 'starter',
        'name' => (string) $free['name'],
        'max_items' => (int) $free['max_items'],
        'max_images' => (int) ($free['max_images'] ?? 6),
        'allow_custom_color' => (bool) ($free['allow_custom_color'] ?? false),
        'allow_remove_branding' => (bool) ($free['allow_remove_branding'] ?? false),
        'status' => $subCheck['status'],
        'billing_cycle' => 'free',
        'ends_at' => $subCheck['ends_at'],
        'grace_ends_at' => $subCheck['grace_ends_at'],
    ];
}
