<?php
declare(strict_types=1);

/**
 * Purpose: Evaluate a merchant's plan/subscription state with a 7-day grace period and automatic downgrade to Starter.
 *          A plan NEVER pauses or hides a store — only admin suspension (account_status='suspended_by_admin') can.
 * Inputs: $pdo (PDO), $businessId (int), optional $noun ('store'|'page').
 * Outputs: Status array with is_accessible always true for plan checks, renewal banner flag, downgraded flag, plan_name, grace_ends_at, ends_at.
 * Security notes: Uses prepared statements scoped to business_id; read-only except safe plan downgrade sync when past grace.
 * Uses: businesses, subscriptions, plans tables, enforce_plan_limits.
 */

/**
 * Check whether a merchant is on Starter (free forever), an active paid plan, in 7-day grace, or auto-downgraded to Starter.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Merchant business ID.
 * @param string $noun Friendly label ('store' or 'page').
 * @return array{status: string, plan_code: string, is_accessible: bool, show_renewal_banner: bool, downgraded: bool, grace_ends_at: string|null, ends_at: string|null, plan_name: string, reason: string}
 */
function check_subscription_status(PDO $pdo, int $businessId, string $noun = 'store'): array
{
    $stmt = $pdo->prepare(
        'SELECT s.id, s.status, s.ends_at, p.code AS plan_code, p.name AS plan_name
         FROM subscriptions s
         INNER JOIN plans p ON p.id = s.plan_id
         WHERE s.business_id = :business_id
         ORDER BY s.id DESC
         LIMIT 1'
    );
    $stmt->execute([':business_id' => $businessId]);
    $sub = $stmt->fetch();

    if (!is_array($sub)) {
        return [
            'status' => 'starter',
            'plan_code' => 'starter',
            'is_accessible' => true,
            'show_renewal_banner' => false,
            'downgraded' => false,
            'grace_ends_at' => null,
            'ends_at' => null,
            'plan_name' => 'Starter',
            'reason' => '',
        ];
    }

    $subStatus = (string) $sub['status'];
    $planCode = normalize_plan_code((string) ($sub['plan_code'] ?? 'starter'));
    $planName = (string) $sub['plan_name'];
    $endsAtStr = $sub['ends_at'] !== null ? (string) $sub['ends_at'] : null;
    $endsAtTs = $endsAtStr !== null ? strtotime($endsAtStr) : false;
    $nowTs = time();
    $graceSeconds = 7 * 86400;
    $graceEndsAt = $endsAtTs !== false ? gmdate('c', $endsAtTs + $graceSeconds) : null;

    // Pending checkout or Starter tier always stays live on Starter with zero expiry.
    if ($subStatus === 'pending' || $planCode === 'starter') {
        return [
            'status' => 'starter',
            'plan_code' => 'starter',
            'is_accessible' => true,
            'show_renewal_banner' => false,
            'downgraded' => false,
            'grace_ends_at' => null,
            'ends_at' => null,
            'plan_name' => 'Starter',
            'reason' => '',
        ];
    }

    if ($subStatus === 'active' && ($endsAtTs === false || $endsAtTs >= $nowTs)) {
        return [
            'status' => 'active',
            'plan_code' => $planCode,
            'is_accessible' => true,
            'show_renewal_banner' => false,
            'downgraded' => false,
            'grace_ends_at' => $graceEndsAt,
            'ends_at' => $endsAtStr,
            'plan_name' => $planName,
            'reason' => '',
        ];
    }

    // 7-day grace window keeps full paid features while showing a polite renewal banner.
    if (
        in_array($subStatus, ['active', 'past_due'], true)
        && $endsAtTs !== false
        && $nowTs <= ($endsAtTs + $graceSeconds)
    ) {
        return [
            'status' => 'grace',
            'plan_code' => $planCode,
            'is_accessible' => true,
            'show_renewal_banner' => true,
            'downgraded' => false,
            'grace_ends_at' => $graceEndsAt,
            'ends_at' => $endsAtStr,
            'plan_name' => $planName,
            'reason' => '',
        ];
    }

    // Past 7-day grace: auto-downgrade to Starter — store stays LIVE, extra items stay hidden but preserved.
    $pdo->prepare("UPDATE businesses SET plan = 'starter', show_powered_by = 1, updated_at = :now WHERE id = :bid AND plan != 'starter'")
        ->execute([':now' => gmdate('c'), ':bid' => $businessId]);
    if ($subStatus !== 'expired' && $subStatus !== 'cancelled') {
        $pdo->prepare("UPDATE subscriptions SET status = 'expired', updated_at = :now WHERE id = :sid")
            ->execute([':now' => gmdate('c'), ':sid' => (int) $sub['id']]);
    }
    $freeMaxStmt = $pdo->query("SELECT max_items FROM plans WHERE code IN ('free', 'starter') LIMIT 1");
    $starterMax = max(1, (int) ($freeMaxStmt ? ($freeMaxStmt->fetchColumn() ?: 10) : 10));
    apply_hidden_by_plan_flag($pdo, 'products', $businessId, $starterMax);
    apply_hidden_by_plan_flag($pdo, 'services', $businessId, $starterMax);

    return [
        'status' => 'downgraded',
        'plan_code' => 'starter',
        'is_accessible' => true,
        'show_renewal_banner' => true,
        'downgraded' => true,
        'grace_ends_at' => $graceEndsAt,
        'ends_at' => $endsAtStr,
        'plan_name' => 'Starter',
        'reason' => 'Your ' . $planName . ' plan ended, so this ' . $noun . ' moved to Starter. It is still live, and extra items are safely kept until you renew.',
    ];
}
