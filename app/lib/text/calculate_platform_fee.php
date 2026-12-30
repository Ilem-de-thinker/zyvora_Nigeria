<?php
declare(strict_types=1);

/**
 * Purpose: Compute platform fee and merchant share strictly in integer kobo (no float money math).
 * Inputs: $totalKobo (int), $feeBps (int, basis points where 100 = 1.00%), $flatKobo (int).
 * Outputs: Array ['platform_fee_kobo' => int, 'merchant_share_kobo' => int, 'fee_bps' => int].
 * Security notes: Integer arithmetic only; guarantees platform_fee_kobo + merchant_share_kobo === totalKobo.
 * Uses: None.
 */

/**
 * Calculate the exact platform fee and merchant settlement share in integer kobo.
 *
 * @param int $totalKobo Order total in integer kobo (>= 0).
 * @param int $feeBps Fee rate in basis points (e.g., 250 = 2.50%; max 5000 = 50.00%).
 * @param int $flatKobo Optional flat fee in integer kobo (>= 0).
 * @return array{platform_fee_kobo: int, merchant_share_kobo: int, fee_bps: int}
 */
function calculate_platform_fee(int $totalKobo, int $feeBps, int $flatKobo = 0): array
{
    $safeTotal = max(0, $totalKobo);
    $safeBps = max(0, min(5000, $feeBps));
    $safeFlat = max(0, $flatKobo);

    if ($safeTotal === 0) {
        return [
            'platform_fee_kobo' => 0,
            'merchant_share_kobo' => 0,
            'fee_bps' => $safeBps,
        ];
    }

    // Half-up integer rounding: floor((total * bps + 5000) / 10000).
    $percentFee = intdiv(($safeTotal * $safeBps) + 5000, 10000);
    $rawFee = $percentFee + $safeFlat;
    $feeKobo = max(0, min($safeTotal, $rawFee));
    $merchantShare = $safeTotal - $feeKobo;

    return [
        'platform_fee_kobo' => $feeKobo,
        'merchant_share_kobo' => $merchantShare,
        'fee_bps' => $safeBps,
    ];
}
