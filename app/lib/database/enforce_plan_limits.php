<?php
declare(strict_types=1);

/**
 * Purpose: Enforce plan limits from plans config on the server and non-destructively hide/unhide items beyond limits.
 * Inputs: $settings (array), $pdo (PDO), $businessId (int), $planCode (string).
 * Outputs: Associative summary of effective plan limits and how many products/services were hidden or restored.
 * Security notes: Scoped strictly by business_id using prepared statements; never deletes merchant data.
 * Uses: get_merchant_plan, plans, products, services tables.
 */

/**
 * Normalize legacy plan codes ('free' -> 'starter') for consistent platform checks.
 *
 * @param string $code Raw plan code from DB or config.
 * @return string Normalized plan code.
 */
function normalize_plan_code(string $code): string
{
    $clean = strtolower(trim($code));
    if ($clean === '' || $clean === 'free') {
        return 'starter';
    }
    return $clean;
}

/**
 * Enforce active plan item limits by marking excess products/services hidden_by_plan=1 (never deleting them).
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Owning business ID.
 * @param string|null $overridePlan Optional normalized plan code override.
 * @return array{plan: string, max_items: int, products_hidden: int, services_hidden: int}
 */
function enforce_plan_limits(array $settings, PDO $pdo, int $businessId, ?string $overridePlan = null): array
{
    $plan = get_merchant_plan($settings, $pdo, $businessId);
    $planCode = normalize_plan_code($overridePlan ?? (string) $plan['code']);
    $maxItems = max(1, (int) $plan['max_items']);

    if ($overridePlan !== null) {
        $lookupCode = $planCode === 'starter' ? ['free', 'starter'] : [$planCode];
        $stmt = $pdo->prepare('SELECT max_items FROM plans WHERE code IN (?, ?) LIMIT 1');
        $stmt->execute([$lookupCode[0], $lookupCode[1] ?? $lookupCode[0]]);
        $rowMax = $stmt->fetchColumn();
        if ($rowMax !== false) {
            $maxItems = max(1, (int) $rowMax);
        }
    }

    $productsHidden = apply_hidden_by_plan_flag($pdo, 'products', $businessId, $maxItems);
    $servicesHidden = apply_hidden_by_plan_flag($pdo, 'services', $businessId, $maxItems);

    return [
        'plan' => $planCode,
        'max_items' => $maxItems,
        'products_hidden' => $productsHidden,
        'services_hidden' => $servicesHidden,
    ];
}

/**
 * Keep the oldest/featured $maxItems visible and mark extra items hidden_by_plan=1 (restoring when upgraded).
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param string $table Allowlisted table ('products'|'services').
 * @param int $businessId Owning business ID.
 * @param int $maxItems Maximum visible items permitted by the current plan.
 * @return int Number of rows currently hidden by plan limits.
 */
function apply_hidden_by_plan_flag(PDO $pdo, string $table, int $businessId, int $maxItems): int
{
    if (!in_array($table, ['products', 'services'], true)) {
        return 0;
    }
    $sel = $pdo->prepare(
        "SELECT id FROM {$table} WHERE business_id = :bid ORDER BY is_featured DESC, sort_order ASC, id ASC"
    );
    $sel->execute([':bid' => $businessId]);
    $ids = array_map('intval', $sel->fetchAll(PDO::FETCH_COLUMN) ?: []);

    $keepIds = array_slice($ids, 0, $maxItems);
    $hideIds = array_slice($ids, $maxItems);

    if ($keepIds !== []) {
        $ph = implode(',', array_fill(0, count($keepIds), '?'));
        $pdo->prepare("UPDATE {$table} SET hidden_by_plan = 0 WHERE business_id = ? AND id IN ({$ph})")
            ->execute(array_merge([$businessId], $keepIds));
    }
    if ($hideIds !== []) {
        $ph = implode(',', array_fill(0, count($hideIds), '?'));
        $pdo->prepare("UPDATE {$table} SET hidden_by_plan = 1 WHERE business_id = ? AND id IN ({$ph})")
            ->execute(array_merge([$businessId], $hideIds));
    }

    return count($hideIds);
}
