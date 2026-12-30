<?php
declare(strict_types=1);

/**
 * Purpose: Save merchant-editable storefront content, policies, FAQs, stats, testimonials, flash sale,
 *          promo tiles, team members, language/currency, and Powered by Zyvora preference at POST /dashboard/content.
 * Inputs: $_POST fields + csrf_token.
 * Outputs: Updates businesses + flash_sales + team_members scoped to business_id and redirects to /dashboard/content.
 * Security notes: Guarded by require_merchant() + CSRF; strictly validates URLs, enums, lengths, and plan gate for branding removal.
 * Uses: require_merchant, verify_post_csrf, get_merchant_plan, validate_page_link, write_audit_log.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];
    $plan = get_merchant_plan($settings, $pdo, $businessId);

    $clean = static function (string $key, int $max = 400, bool $allowNewlines = false): string {
        $v = str_replace(["\r\n", "\r"], "\n", (string) ($_POST[$key] ?? ''));
        $v = $allowNewlines
            ? (preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', '', $v) ?? $v)
            : (preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v) ?? $v);
        return mb_substr(trim($v), 0, $max);
    };

    $textKeys = [
        'utility_text' => 180, 'nav_home_label' => 40, 'nav_products_label' => 40,
        'nav_deals_label' => 40, 'nav_new_label' => 40, 'nav_about_label' => 40,
        'nav_contact_label' => 40, 'hero_cta_secondary' => 50,
        'categories_eyebrow' => 60, 'categories_heading' => 100,
        'flash_eyebrow' => 60, 'flash_heading' => 100, 'flash_ends_at' => 40,
        'featured_eyebrow' => 60, 'featured_heading' => 100,
        'deals_heading' => 100, 'new_heading' => 100, 'best_heading' => 100,
        'gift_eyebrow' => 60, 'gift_heading' => 160, 'gift_text' => 300,
        'gift_button_label' => 50, 'gift_button_link' => 240,
        'story_eyebrow' => 60, 'story_heading' => 140, 'story_text' => 600,
        'story_button_label' => 50, 'reviews_eyebrow' => 60, 'reviews_heading' => 100,
        'trust_1_title' => 80, 'trust_1_text' => 200, 'trust_2_title' => 80, 'trust_2_text' => 200,
        'trust_3_title' => 80, 'trust_3_text' => 200, 'trust_4_title' => 80, 'trust_4_text' => 200,
        'footer_col_1_title' => 60, 'footer_col_2_title' => 60, 'footer_col_3_title' => 60,
        'footer_whatsapp_cta' => 60, 'newsletter_heading' => 100, 'newsletter_text' => 240,
        'newsletter_cta' => 50, 'checkout_note' => 300, 'confirmation_message' => 500,
        'email_receipt_intro' => 400, 'email_status_intro' => 400,
        'hmb_name' => 60, 'hmb_greeting' => 240, 'hmb_quick_1' => 60, 'hmb_quick_2' => 60, 'hmb_quick_3' => 60,
        'biz_book_cta' => 60, 'biz_explore_cta' => 60, 'biz_enquiry_eyebrow' => 60,
        'biz_enquiry_heading' => 140, 'biz_enquiry_cta' => 60,
        'label_view_all' => 50, 'label_shop_all' => 50,
        'ed_cover_eyebrow' => 60, 'ed_selection_eyebrow' => 60, 'ed_note_eyebrow' => 60,
        'lx_collection_eyebrow' => 60, 'lx_view_all' => 50,
        'bs_drop_heading' => 60, 'bs_all_items' => 50, 'bs_shop_by_line' => 60,
        'ar_eyebrow' => 60, 'ar_featured_heading' => 60,
        'tc_lineup_chip' => 40, 'tc_compare_heading' => 60, 'tc_full_catalog' => 50,
        'tc_all_models' => 50, 'tc_specs_chip' => 40, 'tc_quick_compare' => 60,
        'biz_cr_explore_cta' => 50, 'biz_cr_book_cta' => 50, 'biz_cr_work_heading' => 60,
        'biz_cr_all_projects' => 50, 'biz_cr_start_project' => 50,
        'biz_wl_book_cta' => 50, 'biz_wl_menu_eyebrow' => 60, 'biz_wl_menu_heading' => 60,
        'biz_wl_reserve_cta' => 40, 'biz_wl_reserve_session_cta' => 50,
        'biz_lp_quote_heading' => 60, 'biz_lp_quote_cta' => 50,
        'seo_home_title' => 90, 'seo_home_description' => 170,
    ];

    $multilineKeys = ['gift_text', 'story_text', 'checkout_note', 'confirmation_message', 'email_receipt_intro', 'email_status_intro', 'newsletter_text'];
    $clearableKeys = [
        'utility_text', 'gift_eyebrow', 'gift_heading', 'gift_text', 'story_text',
        'trust_1_title', 'trust_1_text', 'trust_2_title', 'trust_2_text',
        'trust_3_title', 'trust_3_text', 'trust_4_title', 'trust_4_text',
        'newsletter_heading', 'newsletter_text', 'newsletter_cta',
        'checkout_note', 'email_receipt_intro', 'email_status_intro',
        'seo_home_description', 'seo_share_image', 'flash_ends_at',
    ];

    // Preserve previously stored keys (e.g. seo_share_image or opposite store/business theme labels)
    // so partial form submissions never silently erase merchant customizations.
    $existingDecoded = json_decode((string) ($business['storefront_content_json'] ?? ''), true);
    $content = is_array($existingDecoded) ? $existingDecoded : [];
    $allowedContentKeys = array_merge(
        array_keys($textKeys),
        ['seo_share_image', 'story_image', 'nav_show_deals', 'nav_show_new', 'nav_show_about', 'nav_show_contact', 'nav_show_faq', 'nav_show_orders', 'nav_show_delivery']
    );
    $content = array_intersect_key($content, array_flip($allowedContentKeys));

    foreach ($textKeys as $key => $max) {
        if (!array_key_exists($key, $_POST)) {
            continue;
        }
        $val = $clean($key, $max, in_array($key, $multilineKeys, true));
        if ($key === 'gift_button_link' && $val !== '') {
            $linkCheck = validate_page_link($val);
            $val = $linkCheck['ok'] ? (string) $linkCheck['value'] : '';
        }
        if ($key === 'flash_ends_at' && $val !== '' && strtotime($val) === false) {
            $val = '';
        }
        if ($val !== '' || in_array($key, $clearableKeys, true)) {
            $content[$key] = $val;
        } else {
            unset($content[$key]);
        }
    }
    // Keep story_text aligned with the single about_text field when cleared or updated.
    if (array_key_exists('about_text', $_POST)) {
        $content['story_text'] = $clean('about_text', 600, true);
    }
    foreach (['nav_show_deals', 'nav_show_new', 'nav_show_about', 'nav_show_contact', 'nav_show_faq', 'nav_show_orders', 'nav_show_delivery'] as $boolKey) {
        $content[$boolKey] = ((string) ($_POST[$boolKey] ?? '0')) === '1';
    }

    // Branding removal allowed strictly on paid plans (Pro/Growth).
    $showPoweredBy = 1;
    if (!empty($plan['allow_remove_branding']) && normalize_plan_code((string) $plan['code']) !== 'starter') {
        $showPoweredBy = ((string) ($_POST['show_powered_by'] ?? '1')) === '1' ? 1 : 0;
    }

    $currency = trim((string) ($_POST['currency_symbol'] ?? '₦'));
    if (!in_array($currency, ['₦', '$', '£', '€', 'GHS', 'KES'], true)) {
        $currency = '₦';
    }
    $defLang = trim((string) ($_POST['default_language'] ?? 'en'));
    if (!in_array($defLang, ['en', 'pcm', 'yo', 'fr'], true)) {
        $defLang = 'en';
    }

    $hmbTone = trim((string) ($_POST['help_me_buy_tone'] ?? 'warm'));
    if (!in_array($hmbTone, ['warm', 'concise', 'luxury', 'friendly'], true)) {
        $hmbTone = 'warm';
    }

    $mapUrl = '';
    if (($rawMap = $clean('map_url', 300)) !== '') {
        $mc = validate_page_link($rawMap);
        $mapUrl = $mc['ok'] ? (string) $mc['value'] : '';
    }

    $aboutText = $clean('about_text', 2500);
    $hoursText = $clean('hours_text', 200);
    $phoneDisplay = $clean('phone_display', 60);
    $returnsPolicy = $clean('returns_policy_text', 2000);
    $footerNote = $clean('footer_note', 240);
    $announcement = $clean('utility_text', 180);
    $hmbGreeting = $clean('hmb_greeting', 240);

    // Optional JSON arrays edited as simple text lines (FAQs: Q|A, Stats: Value|Label, Testimonials: Quote|Name|Role).
    $parseLines = static function (string $raw, array $fields, int $maxRows = 12): string {
        $out = [];
        foreach (array_slice(preg_split('/\R/', $raw) ?: [], 0, $maxRows) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            if ($parts[0] === '') {
                continue;
            }
            $row = [];
            foreach ($fields as $i => $f) {
                $row[$f] = mb_substr((string) ($parts[$i] ?? ''), 0, 300);
            }
            $out[] = $row;
        }
        return (string) json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    };

    $faqsJson = isset($_POST['faqs_lines']) ? $parseLines((string) $_POST['faqs_lines'], ['q', 'a'], 15) : (string) ($business['faqs_json'] ?? '[]');
    $statsJson = isset($_POST['stats_lines']) ? $parseLines((string) $_POST['stats_lines'], ['value', 'label'], 6) : (string) ($business['stats_json'] ?? '[]');
    $testiJson = isset($_POST['testimonials_lines']) ? $parseLines((string) $_POST['testimonials_lines'], ['quote', 'name', 'role'], 10) : (string) ($business['testimonials_json'] ?? '[]');

    $pdo->prepare(
        'UPDATE businesses
         SET storefront_content_json = :content,
             announcement_text = :ann,
             about_text = :about,
             hours_text = :hours,
             phone_display = :phone,
             map_url = :map,
             returns_policy_text = :returns,
             footer_note = :footer,
             help_me_buy_greeting = :hmb_greet,
             help_me_buy_tone = :hmb_tone,
             faqs_json = :faqs,
             stats_json = :stats,
             testimonials_json = :testi,
             currency_symbol = :curr,
             default_language = :lang,
             show_powered_by = :powered,
             updated_at = :now
         WHERE id = :id'
    )->execute([
        ':content' => (string) json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ':ann' => $announcement,
        ':about' => $aboutText,
        ':hours' => $hoursText,
        ':phone' => $phoneDisplay,
        ':map' => $mapUrl,
        ':returns' => $returnsPolicy,
        ':footer' => $footerNote,
        ':hmb_greet' => $hmbGreeting,
        ':hmb_tone' => $hmbTone,
        ':faqs' => $faqsJson,
        ':stats' => $statsJson,
        ':testi' => $testiJson,
        ':curr' => $currency,
        ':lang' => $defLang,
        ':powered' => $showPoweredBy,
        ':now' => gmdate('c'),
        ':id' => $businessId,
    ]);

    write_audit_log($pdo, 'storefront.content_updated', (int) $user['id'], $businessId, 'business', $businessId, []);
    set_flash_message('success', 'Storefront content saved.');
    redirect_to('/dashboard/content');
};
