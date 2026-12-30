<?php
declare(strict_types=1);

/**
 * Purpose: Guard dashboard actions by requiring login and a completed merchant business record.
 * Inputs: $pdo (PDO), optional $requiredType ('store'|'business'|null).
 * Outputs: Array ['user' => array, 'business' => array] or redirects / returns 404.
 * Security notes: Re-queries active user and strictly owns business via user_id; rejects mismatched business types.
 * Uses: require_login, get_user_business, redirect_to.
 */

/**
 * Require an authenticated merchant with a business record matching an optional business type.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param string|null $requiredType Optional 'store' or 'business' guard.
 * @return array{user: array<string, mixed>, business: array<string, mixed>}
 */
function require_merchant(PDO $pdo, ?string $requiredType = null): array
{
    $user = require_login($pdo);
    $business = get_user_business($pdo, (int) $user['id']);

    if ($business === null) {
        redirect_to('/onboarding/step-1');
    }

    if ($requiredType !== null && (string) $business['type'] !== $requiredType) {
        set_flash_message('warning', 'That section is only available for ' . ($requiredType === 'store' ? 'Store' : 'Business') . ' accounts.');
        redirect_to('/dashboard');
    }

    $noun = (string) $business['type'] === 'business' ? 'page' : 'store';
    $business['_subscription'] = check_subscription_status($pdo, (int) $business['id'], $noun);

    return [
        'user' => $user,
        'business' => $business,
    ];
}
