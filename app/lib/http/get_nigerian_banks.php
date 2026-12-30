<?php
declare(strict_types=1);

/**
 * Purpose: Provide a curated list of Nigerian bank codes for Paystack payout setup (with optional live Paystack fetch).
 * Inputs: $secretKey (string) optional Paystack secret key.
 * Outputs: Array of ['code' => string, 'name' => string] sorted alphabetically.
 * Security notes: Public bank directory data only; never logs or returns the secret key.
 * Uses: call_api.
 */

/**
 * Fetch Nigerian banks from Paystack when configured, falling back to a curated static list.
 *
 * @param string $secretKey Optional Paystack secret key.
 * @return array<int, array{code: string, name: string}>
 */
function get_nigerian_banks(string $secretKey = ''): array
{
    $key = trim($secretKey);
    if ($key !== '') {
        $res = call_api(
            'GET',
            'https://api.paystack.co/bank?country=nigeria&perPage=100',
            null,
            ['Authorization' => 'Bearer ' . $key],
            8.0
        );
        if ($res['ok'] && !empty($res['json']['status']) && is_array($res['json']['data'] ?? null)) {
            $banks = [];
            foreach ($res['json']['data'] as $row) {
                $code = trim((string) ($row['code'] ?? ''));
                $name = trim((string) ($row['name'] ?? ''));
                if ($code !== '' && $name !== '' && !empty($row['active'])) {
                    $banks[] = ['code' => $code, 'name' => $name];
                }
            }
            if ($banks !== []) {
                usort($banks, static fn(array $a, array $b): int => strcmp($a['name'], $b['name']));
                return $banks;
            }
        }
    }

    return [
        ['code' => '044', 'name' => 'Access Bank'],
        ['code' => '050', 'name' => 'Ecobank Nigeria'],
        ['code' => '070', 'name' => 'Fidelity Bank'],
        ['code' => '011', 'name' => 'First Bank of Nigeria'],
        ['code' => '214', 'name' => 'First City Monument Bank (FCMB)'],
        ['code' => '058', 'name' => 'Guaranty Trust Bank (GTBank)'],
        ['code' => '50211', 'name' => 'Kuda Bank'],
        ['code' => '999992', 'name' => 'OPay'],
        ['code' => '999991', 'name' => 'PalmPay'],
        ['code' => '076', 'name' => 'Polaris Bank'],
        ['code' => '101', 'name' => 'Providus Bank'],
        ['code' => '221', 'name' => 'Stanbic IBTC Bank'],
        ['code' => '232', 'name' => 'Sterling Bank'],
        ['code' => '033', 'name' => 'United Bank for Africa (UBA)'],
        ['code' => '032', 'name' => 'Union Bank of Nigeria'],
        ['code' => '035', 'name' => 'Wema Bank'],
        ['code' => '057', 'name' => 'Zenith Bank'],
    ];
}
