<?php
declare(strict_types=1);

/**
 * Purpose: Canonical defaults and merger for all merchant-editable storefront content, wording overrides,
 *          branding visibility, and the Page Editor content checklist.
 * Inputs: $business (array), optional $i18n (array), optional $pageSettings (array).
 * Outputs: Normalized associative arrays with zero hard-coded merchant copy left uneditable.
 * Security notes: Decodes JSON safely with strict string sanitization and allowlists; views always escape on output.
 * Uses: get_storefront_i18n, normalize_plan_code.
 */

/**
 * Return default editable storefront content structure merged with merchant columns and JSON.
 *
 * @param array<string, mixed> $business Merchant row from businesses table.
 * @return array<string, mixed>
 */
function get_storefront_content(array $business): array
{
    $name = (string) ($business['name'] ?? 'Store');
    $defaults = [
        'utility_text' => trim((string) ($business['announcement_text'] ?? '')),
        'nav_home_label' => 'Home',
        'nav_products_label' => 'All products',
        'nav_deals_label' => 'Deals',
        'nav_new_label' => 'New in',
        'nav_about_label' => 'About',
        'nav_contact_label' => 'Contact',
        'nav_show_deals' => true,
        'nav_show_new' => true,
        'nav_show_about' => true,
        'nav_show_contact' => true,
        'nav_show_faq' => true,
        'nav_show_orders' => true,
        'nav_show_delivery' => true,
        'hero_cta_secondary' => 'View deals',
        'categories_eyebrow' => 'Browse',
        'categories_heading' => 'Shop by category',
        'flash_eyebrow' => 'Limited offer',
        'flash_heading' => 'Flash deals',
        'flash_ends_at' => '',
        'featured_eyebrow' => 'Featured',
        'featured_heading' => 'Featured products',
        'deals_heading' => 'Deals',
        'new_heading' => 'New arrivals',
        'best_heading' => 'Best sellers',
        'gift_eyebrow' => '',
        'gift_heading' => '',
        'gift_text' => '',
        'gift_button_label' => 'Shop gifts',
        'gift_button_link' => '',
        'story_eyebrow' => 'About',
        'story_heading' => 'About ' . $name,
        'story_text' => trim((string) ($business['about_text'] ?? '')),
        'story_button_label' => 'Read more',
        'story_image' => '',
        'reviews_eyebrow' => 'Reviews',
        'reviews_heading' => 'Customer reviews',
        'trust_1_title' => '',
        'trust_1_text' => trim((string) ($business['delivery_note'] ?? '')),
        'trust_2_title' => '',
        'trust_2_text' => trim((string) ($business['payment_note'] ?? '')),
        'trust_3_title' => '',
        'trust_3_text' => '',
        'trust_4_title' => '',
        'trust_4_text' => '',
        'footer_col_1_title' => 'Shop',
        'footer_col_2_title' => 'Customer care',
        'footer_col_3_title' => 'Company',
        'footer_whatsapp_cta' => 'Chat on WhatsApp',
        'newsletter_heading' => '',
        'newsletter_text' => '',
        'newsletter_cta' => '',
        'checkout_note' => '',
        'confirmation_message' => 'Thank you for your order! Your order has been recorded.',
        'email_receipt_intro' => '',
        'email_status_intro' => '',
        'hmb_name' => 'Help me buy',
        'hmb_greeting' => trim((string) ($business['help_me_buy_greeting'] ?? 'Tell me what you are looking for.')),
        'hmb_quick_1' => 'Best sellers',
        'hmb_quick_2' => 'New arrivals',
        'hmb_quick_3' => 'On sale',
        'biz_book_cta' => 'Book a consultation',
        'biz_explore_cta' => 'Explore services',
        'biz_enquiry_eyebrow' => 'Enquiry',
        'biz_enquiry_heading' => 'Get in touch',
        'biz_enquiry_cta' => 'Send enquiry',
        'label_view_all' => 'View all',
        'label_shop_all' => 'Shop all',
        'ed_cover_eyebrow' => 'Featured Cover Story',
        'ed_selection_eyebrow' => "Editor's Selection",
        'ed_note_eyebrow' => "Editor's Note",
        'lx_collection_eyebrow' => 'The Collection',
        'lx_view_all' => 'View all pieces',
        'bs_drop_heading' => 'LATEST DROP',
        'bs_all_items' => 'ALL ITEMS',
        'bs_shop_by_line' => 'SHOP BY LINE',
        'ar_eyebrow' => 'Fresh from the Studio',
        'ar_featured_heading' => 'Featured pieces',
        'tc_lineup_chip' => 'LINEUP',
        'tc_compare_heading' => 'Compare models',
        'tc_full_catalog' => 'Full catalog',
        'tc_all_models' => 'All Models',
        'tc_specs_chip' => 'SPECS AT A GLANCE',
        'tc_quick_compare' => 'Quick comparison',
        'biz_cr_explore_cta' => 'Explore Work',
        'biz_cr_book_cta' => 'Book a Call',
        'biz_cr_work_heading' => 'Selected Works',
        'biz_cr_all_projects' => 'All projects',
        'biz_cr_start_project' => 'Start a project',
        'biz_wl_book_cta' => 'Book an appointment',
        'biz_wl_menu_eyebrow' => 'Treatment Menu',
        'biz_wl_menu_heading' => 'Services & sessions',
        'biz_wl_reserve_cta' => 'Reserve',
        'biz_wl_reserve_session_cta' => 'Reserve your session',
        'biz_lp_quote_heading' => 'Request a quote',
        'biz_lp_quote_cta' => 'Send Quote Request',
        'seo_home_title' => $name,
        'seo_home_description' => trim((string) ($business['tagline'] ?? '')),
        'seo_share_image' => trim((string) ($business['cover_path'] ?? '')),
    ];

    // Neutral UI labels that may fall back to defaults when cleared; content/claim keys stay empty when cleared.
    $clearableKeys = [
        'utility_text', 'gift_eyebrow', 'gift_heading', 'gift_text', 'story_text',
        'trust_1_title', 'trust_1_text', 'trust_2_title', 'trust_2_text',
        'trust_3_title', 'trust_3_text', 'trust_4_title', 'trust_4_text',
        'newsletter_heading', 'newsletter_text', 'newsletter_cta',
        'checkout_note', 'email_receipt_intro', 'email_status_intro',
        'seo_home_description', 'seo_share_image', 'flash_ends_at',
    ];

    $raw = (string) ($business['storefront_content_json'] ?? '');
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($defaults as $key => $defVal) {
                if (!array_key_exists($key, $decoded)) {
                    continue;
                }
                if (is_bool($defVal)) {
                    $defaults[$key] = (bool) $decoded[$key];
                } else {
                    $rawVal = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', '', (string) $decoded[$key]) ?? (string) $decoded[$key];
                    $val = trim($rawVal);
                    if ($val !== '' || in_array($key, $clearableKeys, true)) {
                        $defaults[$key] = mb_substr($val, 0, 600);
                    }
                }
            }
        }
    }

    return $defaults;
}

/**
 * Merge merchant wording overrides (businesses.wording_json) on top of dictionary labels.
 *
 * @param array<string, mixed> $business Merchant row from businesses table.
 * @param array<string, string> $baseI18n Base dictionary array from get_storefront_i18n().
 * @return array<string, string>
 */
function get_storefront_wording(array $business, array $baseI18n): array
{
    $out = $baseI18n;
    $raw = (string) ($business['wording_json'] ?? '');
    if ($raw === '') {
        return $out;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $out;
    }
    foreach ($decoded as $k => $v) {
        $key = (string) $k;
        $val = trim((string) $v);
        if ($val !== '' && preg_match('/^[a-z0-9_]{2,40}$/', $key) === 1) {
            $out[$key] = mb_substr($val, 0, 120);
        }
    }
    return $out;
}

/**
 * Determine whether the "Powered by Zyvora" mark should render on the public storefront.
 * Starter plan always displays it; paid plans (Pro/Growth) may toggle it off.
 *
 * @param array<string, mixed> $business Merchant row from businesses table.
 * @return bool
 */
function should_show_powered_by(array $business): bool
{
    $plan = normalize_plan_code((string) ($business['plan'] ?? 'starter'));
    if ($plan === 'starter') {
        return true;
    }
    return (int) ($business['show_powered_by'] ?? 1) === 1;
}

/**
 * Compute missing/empty storefront content items for the Page Editor Content Checklist panel.
 *
 * @param array<string, mixed> $business Merchant row.
 * @param array<string, mixed> $pageSettings Draft page settings.
 * @param array<string, mixed> $content Normalized storefront content.
 * @return array<int, array{label: string, hint: string, href: string, ok: bool}>
 */
function get_content_checklist(array $business, array $pageSettings, array $content): array
{
    $hero = null;
    foreach ($pageSettings['sections'] ?? [] as $s) {
        if (is_array($s) && ($s['key'] ?? '') === 'hero') {
            $hero = $s;
            break;
        }
    }
    $isStore = (string) ($business['type'] ?? 'store') === 'store';
    $hasHeroImg = trim((string) ($hero['image'] ?? $business['cover_path'] ?? '')) !== '';
    $hasAbout = trim((string) ($business['about_text'] ?? $content['story_text'] ?? '')) !== '';
    $hasPolicy = trim((string) ($business['delivery_note'] ?? '')) !== '' && trim((string) ($business['refund_note'] ?? '')) !== '';
    $hasLogo = trim((string) ($business['logo_path'] ?? '')) !== '';
    $hasSeo = trim((string) ($pageSettings['settings']['seo_description'] ?? $content['seo_home_description'] ?? '')) !== '';
    $hasContact = trim((string) ($business['contact_email'] ?? '')) !== '' || trim((string) ($business['whatsapp_number'] ?? '')) !== '';
    $hasHours = trim((string) ($business['hours_text'] ?? '')) !== '';

    return [
        ['label' => 'Hero image', 'hint' => 'Add a strong main banner photo.', 'href' => '/dashboard/page', 'ok' => $hasHeroImg],
        ['label' => 'Brand logo', 'hint' => 'Upload your logo for the header.', 'href' => '/dashboard/settings', 'ok' => $hasLogo],
        ['label' => 'About / brand story', 'hint' => 'Tell shoppers who you are.', 'href' => '/dashboard/content#story', 'ok' => $hasAbout],
        ['label' => $isStore ? 'Delivery & refund policies' : 'Booking & refund terms', 'hint' => 'Explain timelines and returns.', 'href' => $isStore ? '/dashboard/delivery' : '/dashboard/content#policies', 'ok' => $hasPolicy],
        ['label' => 'Contact details', 'hint' => 'Add email or WhatsApp number.', 'href' => '/dashboard/settings', 'ok' => $hasContact],
        ['label' => 'Opening hours', 'hint' => 'Show when customers can reach you.', 'href' => '/dashboard/content#contact', 'ok' => $hasHours],
        ['label' => 'SEO description', 'hint' => 'Add a summary for search & shares.', 'href' => '/dashboard/content#seo', 'ok' => $hasSeo],
    ];
}
