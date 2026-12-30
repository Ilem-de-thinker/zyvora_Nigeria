<?php
declare(strict_types=1);

/**
 * Purpose: Read central platform fee configuration from the platform_settings table.
 * Inputs: $pdo (PDO).
 * Outputs: Associative array ['fee_bps' => int, 'flat_kobo' => int].
 * Security notes: Prepared statements only; clamps values to safe non-negative integer bounds.
 * Uses: platform_settings table.
 */

/**
 * Load platform checkout fee settings stored as integer basis points and flat kobo.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @return array{fee_bps: int, flat_kobo: int}
 */
function get_platform_fee_config(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        "SELECT setting_key, setting_value
         FROM platform_settings
         WHERE setting_key IN ('platform_fee_bps', 'platform_fee_flat_kobo')"
    );
    $stmt->execute();
    $rows = $stmt->fetchAll() ?: [];

    $feeBps = 250;
    $flatKobo = 0;

    foreach ($rows as $row) {
        $key = (string) ($row['setting_key'] ?? '');
        $val = (int) ($row['setting_value'] ?? 0);
        if ($key === 'platform_fee_bps') {
            $feeBps = max(0, min(5000, $val));
        } elseif ($key === 'platform_fee_flat_kobo') {
            $flatKobo = max(0, min(100000000, $val));
        }
    }

    return [
        'fee_bps' => $feeBps,
        'flat_kobo' => $flatKobo,
    ];
}
