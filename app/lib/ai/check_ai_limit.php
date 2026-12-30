<?php
declare(strict_types=1);

/**
 * Purpose: Enforce per-plan monthly AI usage limits using the ai_jobs table.
 * Inputs: $settings (array), $pdo (PDO), $businessId (int), $addCount (int).
 * Outputs: Array ['ok' => bool, 'used' => int, 'limit' => int, 'message' => string].
 * Security notes: Queries SQLite strictly scoped by business_id; limits derive from server plan code.
 * Uses: get_merchant_plan, ai_jobs table.
 */

/**
 * Check whether a merchant has remaining monthly AI quota on their active plan.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param PDO $pdo Active SQLite PDO connection.
 * @param int $businessId Merchant business ID.
 * @param int $addCount Number of AI jobs about to be queued.
 * @return array{ok: bool, used: int, limit: int, message: string}
 */
function check_ai_limit(array $settings, PDO $pdo, int $businessId, int $addCount = 1): array
{
    $plan = get_merchant_plan($settings, $pdo, $businessId);
    $code = (string) ($plan['code'] ?? 'free');

    // Inactive/lapsed paid plans fall back to zero AI quota until renewed.
    $status = (string) ($plan['status'] ?? 'active');
    if ($status === 'lapsed') {
        $limit = 0;
    } else {
        $limit = match ($code) {
            'growth' => 250,
            'pro' => 50,
            default => 0,
        };
    }

    $monthStart = gmdate('Y-m-01\T00:00:00+00:00');
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM ai_jobs WHERE business_id = :bid AND created_at >= :since'
    );
    $stmt->execute([':bid' => $businessId, ':since' => $monthStart]);
    $used = (int) $stmt->fetchColumn();

    if ($limit === 0) {
        return [
            'ok' => false,
            'used' => $used,
            'limit' => 0,
            'message' => 'AI tools are available on active Pro and Growth plans.',
        ];
    }

    if (($used + $addCount) > $limit) {
        return [
            'ok' => false,
            'used' => $used,
            'limit' => $limit,
            'message' => 'You have reached your monthly AI limit (' . $limit . ' jobs). Upgrade your plan for more.',
        ];
    }

    return [
        'ok' => true,
        'used' => $used,
        'limit' => $limit,
        'message' => '',
    ];
}
