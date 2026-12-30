<?php
declare(strict_types=1);

/**
 * Purpose: Load a public storefront business by slug.
 *          Only account_status='suspended_by_admin' makes a store unavailable; Starter and downgraded stores stay live.
 * Inputs: $pdo (PDO), $slug (string).
 * Outputs: Array ['business' => array, 'unavailable' => bool, 'reason' => string] or null if not found.
 * Security notes: Uses prepared statements; only exposes public store fields (never credentials or KYC PII).
 * Uses: businesses table, check_subscription_status, is_store_payment_eligible, is_business_kyc_verified.
 */

/**
 * Fetch a store-type business by slug and determine if it is currently available to visitors.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param string $slug Merchant slug from the URL path.
 * @return array{business: array<string, mixed>, unavailable: bool, reason: string}|null
 */
function get_storefront_business(PDO $pdo, string $slug): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, type, slug, name, category, whatsapp_number, brand_color, font_choice,
                bg_tone, logo_path, cover_path, about_text, announcement_text, tagline,
                delivery_note, refund_note, payment_note, contact_email, address_text,
                pickup_enabled, delivery_mode, delivery_flat_fee_kobo, delivery_areas_json,
                instagram_url, tiktok_url, facebook_url, whatsapp_clicks, footer_note, hero_headline,
                hours_text, map_url, phone_display, stats_json, faqs_json, why_choose_json,
                values_json, timeline_json, languages_json, help_me_buy_tone, help_me_buy_greeting,
                gift_wrap_fee_kobo, free_delivery_threshold_kobo, promo_tiles_json, returns_policy_text,
                storefront_content_json, wording_json, show_powered_by, currency_symbol, default_language,
                plan, account_status, kyc_status, status
         FROM businesses
         WHERE slug = :slug AND type = 'store'
         LIMIT 1"
    );
    $stmt->execute([':slug' => strtolower(trim($slug))]);
    $business = $stmt->fetch();

    if (!is_array($business)) {
        return null;
    }

    // ONLY admin suspension makes a storefront unavailable.
    $accountStatus = (string) ($business['account_status'] ?? '');
    if ($accountStatus === 'suspended_by_admin' || (string) $business['status'] === 'suspended') {
        return [
            'business' => $business,
            'unavailable' => true,
            'reason' => 'This store is currently unavailable. Please check back later.',
        ];
    }

    // Auto-downgrade lapsed paid plans to Starter while keeping the store live.
    check_subscription_status($pdo, (int) $business['id'], 'store');

    $paymentEligibility = is_store_payment_eligible($pdo, (int) $business['id']);
    $business['payments_enabled'] = (bool) $paymentEligibility['eligible'];
    $business['is_kyc_verified'] = (string) ($business['kyc_status'] ?? '') === 'approved'
        || is_business_kyc_verified($pdo, (int) $business['id']);

    return [
        'business' => $business,
        'unavailable' => false,
        'reason' => '',
    ];
}
