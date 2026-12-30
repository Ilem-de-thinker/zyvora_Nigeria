<?php
declare(strict_types=1);

/**
 * Purpose: Load any public merchant page (store or business) by slug.
 *          Only account_status='suspended_by_admin' shows the unavailable page; Starter and downgraded stores stay live.
 * Inputs: $pdo (PDO), $slug (string).
 * Outputs: Array ['business' => array, 'unavailable' => bool, 'reason' => string] or null if not found.
 * Security notes: Uses prepared statements; only selects public merchant columns (never credentials or KYC PII).
 * Uses: businesses table, check_subscription_status, is_business_kyc_verified.
 */

/**
 * Fetch a store- or business-type merchant by slug and verify whether an admin has suspended it.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param string $slug Merchant URL slug.
 * @return array{business: array<string, mixed>, unavailable: bool, reason: string}|null
 */
function get_public_business(PDO $pdo, string $slug): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, type, slug, name, category, whatsapp_number, brand_color, font_choice,
                bg_tone, logo_path, cover_path, about_text, announcement_text, tagline,
                hero_headline, delivery_note, refund_note, payment_note, contact_email, address_text,
                pickup_enabled, delivery_mode, delivery_flat_fee_kobo, delivery_areas_json,
                instagram_url, tiktok_url, facebook_url, whatsapp_clicks,
                how_i_work_json, testimonials_json, sections_json, footer_note,
                hours_text, map_url, phone_display, stats_json, faqs_json, why_choose_json,
                values_json, timeline_json, languages_json, help_me_buy_tone, help_me_buy_greeting,
                gift_wrap_fee_kobo, free_delivery_threshold_kobo, promo_tiles_json, returns_policy_text,
                storefront_content_json, wording_json, show_powered_by, currency_symbol, default_language,
                plan, account_status, kyc_status, status
         FROM businesses
         WHERE slug = :slug AND type IN ('store', 'business')
         LIMIT 1"
    );
    $stmt->execute([':slug' => strtolower(trim($slug))]);
    $business = $stmt->fetch();

    if (!is_array($business)) {
        return null;
    }

    $noun = (string) $business['type'] === 'business' ? 'page' : 'store';

    // ONLY admin suspension makes a public store or business page unavailable.
    $accountStatus = (string) ($business['account_status'] ?? '');
    if ($accountStatus === 'suspended_by_admin' || (string) $business['status'] === 'suspended') {
        return [
            'business' => $business,
            'unavailable' => true,
            'reason' => 'This ' . $noun . ' is currently unavailable. Please check back later.',
        ];
    }

    // Keep lapsed paid plans automatically synced to Starter without ever taking the page offline.
    check_subscription_status($pdo, (int) $business['id'], $noun);

    $business['is_kyc_verified'] = (string) ($business['kyc_status'] ?? '') === 'approved'
        || is_business_kyc_verified($pdo, (int) $business['id']);

    return [
        'business' => $business,
        'unavailable' => false,
        'reason' => '',
    ];
}
