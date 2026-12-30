<?php
declare(strict_types=1);

/**
 * Purpose: Compute a plain-language name similarity hint for admin KYC reviewers.
 * Inputs: Two strings (e.g., identity full name vs payout account name).
 * Outputs: ['score' => int (0-100), 'level' => 'high'|'medium'|'low'].
 * Security notes: Advisory hint ONLY — never auto-approves or auto-rejects a merchant.
 */

/**
 * Calculate order-insensitive token + character similarity between two names.
 *
 * @param string $a First name string.
 * @param string $b Second name string.
 * @return array{score: int, level: string}
 */
function kyc_name_similarity(string $a, string $b): array
{
    $norm = static function (string $s): string {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $s = preg_replace('/[^a-z0-9\s]/', ' ', $s) ?? '';
        $parts = array_values(array_filter(explode(' ', $s), static fn ($w): bool => $w !== ''));
        sort($parts);
        return implode(' ', $parts);
    };

    $na = $norm($a);
    $nb = $norm($b);
    if ($na === '' || $nb === '') {
        return ['score' => 0, 'level' => 'low'];
    }

    $pct = 0.0;
    similar_text($na, $nb, $pct);
    $score = (int) round($pct);
    $level = $score >= 80 ? 'high' : ($score >= 55 ? 'medium' : 'low');

    return ['score' => $score, 'level' => $level];
}
