<?php
declare(strict_types=1);

/**
 * Purpose: Send subscription expiry reminder emails at 7 days and 1 day before renewal date.
 * Inputs: $settings (array), $email (string), $name (string), $businessName (string), $endsAt (string), $reminderType ('7d'|'1d').
 * Outputs: Result array from send_email().
 * Security notes: Contains no secret data; links safely to /dashboard/billing.
 * Uses: send_email.
 */

/**
 * Deliver one subscription expiry reminder email.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param string $email Recipient merchant email.
 * @param string $name Recipient name.
 * @param string $businessName Merchant business name.
 * @param string $endsAt ISO expiry timestamp.
 * @param string $reminderType '7d' or '1d'.
 * @return array{sent: bool, logged: bool, error: string|null}
 */
function send_expiry_reminder_email(
    array $settings,
    string $email,
    string $name,
    string $businessName,
    string $endsAt,
    string $reminderType
): array {
    $daysLabel = $reminderType === '1d' ? 'tomorrow' : 'in 7 days';
    $dateStr = substr($endsAt, 0, 10);
    $billingUrl = rtrim((string) ($settings['app_url'] ?? ''), '/') . '/dashboard/billing';

    return send_email(
        $settings,
        $email,
        $name,
        "Reminder: {$businessName} subscription renews {$daysLabel}",
        [
            "Hello {$name},",
            "Your Zyvora NG subscription for {$businessName} expires {$daysLabel} ({$dateStr}).",
            'Renew before it expires to keep your public page and directory listing active with no interruption.',
        ],
        'Renew subscription',
        $billingUrl
    );
}
