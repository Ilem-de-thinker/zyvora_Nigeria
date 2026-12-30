<?php
declare(strict_types=1);

/**
 * Purpose: Optional external NIN verification provider hook (OFF by default).
 * Inputs: $settings (array), $nin (string), $fullName (string), $dob (string).
 * Outputs: ['status' => 'manual_review'|'verified'|'mismatch', 'provider' => string, 'note' => string].
 * Security notes: Disabled unless NIN_PROVIDER_ENABLED=true; never logs NIN or sends it anywhere while disabled.
 */

/**
 * Verify a NIN against an external provider if explicitly enabled in environment configuration.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param string $nin Validated 11-digit NIN.
 * @param string $fullName Merchant legal full name.
 * @param string $dob Date of birth (YYYY-MM-DD).
 * @return array{status: string, provider: string, note: string}
 */
function verify_nin_with_provider(array $settings, string $nin, string $fullName, string $dob): array
{
    $enabled = !empty($settings['kyc']['nin_provider_enabled']);
    if (!$enabled) {
        return [
            'status' => 'manual_review',
            'provider' => 'none',
            'note' => 'Automated NIN provider is off; queued for manual admin review.',
        ];
    }

    // Future provider integration hook (e.g., VerifyMe / Youverify / Dojah) plugs in here via server-side env keys.
    return [
        'status' => 'manual_review',
        'provider' => 'unconfigured',
        'note' => 'Provider adapter not configured; queued for manual admin review.',
    ];
}
