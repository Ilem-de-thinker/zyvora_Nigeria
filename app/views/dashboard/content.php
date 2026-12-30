<?php
declare(strict_types=1);

/**
 * Purpose: Merchant dashboard screen for editing all storefront/business copy, nav, sections, policies,
 *          FAQs, stats, testimonials, Help me buy, checkout/email notes, SEO, language/currency, and branding toggle.
 * Inputs: $business, $plan, $content, $csrfToken.
 * Outputs: Clean calm Bootstrap form posted to /dashboard/content.
 * Security notes: Escapes all values via $this->esc(); CSRF hidden token included.
 */

$this->layout('layouts/dashboard', [
    'appName' => $appName,
    'pageTitle' => $pageTitle,
    'activeSection' => 'content',
    'user' => $user,
    'business' => $business,
    'csrfToken' => $csrfToken,
    'flashes' => $flashes,
]);

$isStore = (string) ($business['type'] ?? 'store') === 'store';
$canRemoveBranding = !empty($plan['allow_remove_branding']) && normalize_plan_code((string) ($plan['code'] ?? 'starter')) !== 'starter';
$toLines = static function (string $json, array $keys): string {
    $rows = json_decode($json, true);
    if (!is_array($rows)) {
        return '';
    }
    $lines = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $lines[] = implode(' | ', array_map(static fn ($k) => (string) ($row[$k] ?? ''), $keys));
    }
    return implode("\n", $lines);
};
$faqsLines = $toLines((string) ($business['faqs_json'] ?? '[]'), ['q', 'a']);
$statsLines = $toLines((string) ($business['stats_json'] ?? '[]'), ['value', 'label']);
$testiLines = $toLines((string) ($business['testimonials_json'] ?? '[]'), ['quote', 'name', 'role']);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1">Storefront content</h1>
        <p class="text-muted small mb-0">Edit every heading, menu item, trust note, policy, and message shown on your live page.</p>
    </div>
    <a href="/<?= $this->esc((string) $business['slug']) ?>" target="_blank" rel="noopener" class="btn mp-btn-outline btn-sm">Preview live page</a>
</div>

<form method="post" action="/dashboard/content" class="d-grid gap-4">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h2 class="h6 fw-semibold mb-3">Top bar, navigation &amp; language</h2>
        <div class="row g-3">
            <div class="col-12"><label class="form-label small fw-semibold">Announcement / utility bar text</label><input type="text" name="utility_text" class="form-control" maxlength="180" value="<?= $this->esc((string) $content['utility_text']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Home label</label><input type="text" name="nav_home_label" class="form-control form-control-sm" value="<?= $this->esc((string) $content['nav_home_label']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Products label</label><input type="text" name="nav_products_label" class="form-control form-control-sm" value="<?= $this->esc((string) $content['nav_products_label']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Deals label</label><input type="text" name="nav_deals_label" class="form-control form-control-sm" value="<?= $this->esc((string) $content['nav_deals_label']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">New in label</label><input type="text" name="nav_new_label" class="form-control form-control-sm" value="<?= $this->esc((string) $content['nav_new_label']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">About label</label><input type="text" name="nav_about_label" class="form-control form-control-sm" value="<?= $this->esc((string) $content['nav_about_label']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Contact label</label><input type="text" name="nav_contact_label" class="form-control form-control-sm" value="<?= $this->esc((string) $content['nav_contact_label']) ?>"></div>
            <div class="col-12 d-flex flex-wrap gap-3 pt-1">
                <?php foreach (['nav_show_deals' => 'Show Deals', 'nav_show_new' => 'Show New in', 'nav_show_about' => 'Show About', 'nav_show_contact' => 'Show Contact', 'nav_show_faq' => 'Show FAQ', 'nav_show_orders' => 'Show Orders', 'nav_show_delivery' => 'Show Delivery link'] as $bk => $bl): ?>
                    <label class="form-check-label small"><input type="checkbox" name="<?= $bk ?>" value="1" class="form-check-input me-1" <?= !empty($content[$bk]) ? 'checked' : '' ?>><?= $this->esc($bl) ?></label>
                <?php endforeach; ?>
            </div>
            <div class="col-6 col-md-3"><label class="form-label small">Default language</label>
                <select name="default_language" class="form-select form-select-sm">
                    <?php foreach (['en' => 'English', 'pcm' => 'Pidgin', 'yo' => 'Yorùbá', 'fr' => 'French'] as $lc => $ln): ?>
                        <option value="<?= $lc ?>" <?= ((string) ($business['default_language'] ?? 'en')) === $lc ? 'selected' : '' ?>><?= $this->esc($ln) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3"><label class="form-label small">Currency symbol</label>
                <select name="currency_symbol" class="form-select form-select-sm">
                    <?php foreach (['₦', '$', '£', '€', 'GHS', 'KES'] as $sym): ?>
                        <option value="<?= $this->esc($sym) ?>" <?= ((string) ($business['currency_symbol'] ?? '₦')) === $sym ? 'selected' : '' ?>><?= $this->esc($sym) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h2 class="h6 fw-semibold mb-3">Home section headings &amp; gift banner</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label small">Secondary hero button</label><input type="text" name="hero_cta_secondary" class="form-control form-control-sm" value="<?= $this->esc((string) $content['hero_cta_secondary']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Categories heading</label><input type="text" name="categories_heading" class="form-control form-control-sm" value="<?= $this->esc((string) $content['categories_heading']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Flash deals heading</label><input type="text" name="flash_heading" class="form-control form-control-sm" value="<?= $this->esc((string) $content['flash_heading']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Flash end date (ISO)</label><input type="text" name="flash_ends_at" class="form-control form-control-sm" placeholder="2026-12-31T23:59:00Z" value="<?= $this->esc((string) $content['flash_ends_at']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Featured heading</label><input type="text" name="featured_heading" class="form-control form-control-sm" value="<?= $this->esc((string) $content['featured_heading']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Deals row heading</label><input type="text" name="deals_heading" class="form-control form-control-sm" value="<?= $this->esc((string) $content['deals_heading']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">New arrivals heading</label><input type="text" name="new_heading" class="form-control form-control-sm" value="<?= $this->esc((string) $content['new_heading']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Best sellers heading</label><input type="text" name="best_heading" class="form-control form-control-sm" value="<?= $this->esc((string) $content['best_heading']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Gift band heading</label><input type="text" name="gift_heading" class="form-control form-control-sm" value="<?= $this->esc((string) $content['gift_heading']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Gift band button label</label><input type="text" name="gift_button_label" class="form-control form-control-sm" value="<?= $this->esc((string) $content['gift_button_label']) ?>"></div>
            <div class="col-12"><label class="form-label small">Gift band text</label><textarea name="gift_text" class="form-control form-control-sm" rows="2"><?= $this->esc((string) $content['gift_text']) ?></textarea></div>
        </div>
    </div></div>

    <div class="card border-0 shadow-sm" id="story"><div class="card-body">
        <h2 class="h6 fw-semibold mb-3">Brand story, trust strip &amp; customer notes</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label small">Story heading</label><input type="text" name="story_heading" class="form-control form-control-sm" value="<?= $this->esc((string) $content['story_heading']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Story button label</label><input type="text" name="story_button_label" class="form-control form-control-sm" value="<?= $this->esc((string) $content['story_button_label']) ?>"></div>
            <div class="col-12"><label class="form-label small">About / brand story text</label><textarea name="about_text" class="form-control form-control-sm" rows="3"><?= $this->esc((string) ($business['about_text'] ?? $content['story_text'])) ?></textarea></div>
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="col-md-6"><label class="form-label small">Trust item <?= $i ?> title</label><input type="text" name="trust_<?= $i ?>_title" class="form-control form-control-sm" value="<?= $this->esc((string) $content['trust_' . $i . '_title']) ?>"></div>
                <div class="col-md-6"><label class="form-label small">Trust item <?= $i ?> text</label><input type="text" name="trust_<?= $i ?>_text" class="form-control form-control-sm" value="<?= $this->esc((string) $content['trust_' . $i . '_text']) ?>"></div>
            <?php endfor; ?>
            <div class="col-md-6"><label class="form-label small">Reviews heading</label><input type="text" name="reviews_heading" class="form-control form-control-sm" value="<?= $this->esc((string) $content['reviews_heading']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Footer WhatsApp button</label><input type="text" name="footer_whatsapp_cta" class="form-control form-control-sm" value="<?= $this->esc((string) $content['footer_whatsapp_cta']) ?>"></div>
            <div class="col-12"><label class="form-label small">Testimonials (one per line: Quote | Name | Role)</label><textarea name="testimonials_lines" class="form-control form-control-sm" rows="3"><?= $this->esc($testiLines) ?></textarea></div>
            <div class="col-12"><label class="form-label small">Stats (one per line: Number | Label)</label><textarea name="stats_lines" class="form-control form-control-sm" rows="2"><?= $this->esc($statsLines) ?></textarea></div>
            <div class="col-12"><label class="form-label small">FAQs (one per line: Question | Answer)</label><textarea name="faqs_lines" class="form-control form-control-sm" rows="3"><?= $this->esc($faqsLines) ?></textarea></div>
        </div>
    </div></div>

    <div class="card border-0 shadow-sm" id="contact"><div class="card-body">
        <h2 class="h6 fw-semibold mb-3" id="policies">Contact, policies, checkout, emails &amp; Help me buy</h2>
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label small">Opening hours</label><input type="text" name="hours_text" class="form-control form-control-sm" value="<?= $this->esc((string) ($business['hours_text'] ?? '')) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Display phone</label><input type="text" name="phone_display" class="form-control form-control-sm" value="<?= $this->esc((string) ($business['phone_display'] ?? '')) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Map link (https://)</label><input type="text" name="map_url" class="form-control form-control-sm" value="<?= $this->esc((string) ($business['map_url'] ?? '')) ?>"></div>
            <div class="col-12"><label class="form-label small">Returns policy text</label><textarea name="returns_policy_text" class="form-control form-control-sm" rows="2"><?= $this->esc((string) ($business['returns_policy_text'] ?? '')) ?></textarea></div>
            <div class="col-md-6"><label class="form-label small">Checkout note</label><input type="text" name="checkout_note" class="form-control form-control-sm" value="<?= $this->esc((string) $content['checkout_note']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Confirmation message</label><input type="text" name="confirmation_message" class="form-control form-control-sm" value="<?= $this->esc((string) $content['confirmation_message']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Receipt email intro</label><input type="text" name="email_receipt_intro" class="form-control form-control-sm" value="<?= $this->esc((string) $content['email_receipt_intro']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Order status email intro</label><input type="text" name="email_status_intro" class="form-control form-control-sm" value="<?= $this->esc((string) $content['email_status_intro']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Help me buy name</label><input type="text" name="hmb_name" class="form-control form-control-sm" value="<?= $this->esc((string) $content['hmb_name']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Help me buy tone</label>
                <select name="help_me_buy_tone" class="form-select form-select-sm">
                    <?php foreach (['warm', 'concise', 'luxury', 'friendly'] as $t): ?>
                        <option value="<?= $t ?>" <?= ((string) ($business['help_me_buy_tone'] ?? 'warm')) === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label small">Footer note</label><input type="text" name="footer_note" class="form-control form-control-sm" value="<?= $this->esc((string) ($business['footer_note'] ?? '')) ?>"></div>
            <div class="col-12"><label class="form-label small">Help me buy greeting</label><input type="text" name="hmb_greeting" class="form-control form-control-sm" value="<?= $this->esc((string) $content['hmb_greeting']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Quick button 1</label><input type="text" name="hmb_quick_1" class="form-control form-control-sm" value="<?= $this->esc((string) $content['hmb_quick_1']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Quick button 2</label><input type="text" name="hmb_quick_2" class="form-control form-control-sm" value="<?= $this->esc((string) $content['hmb_quick_2']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Quick button 3</label><input type="text" name="hmb_quick_3" class="form-control form-control-sm" value="<?= $this->esc((string) $content['hmb_quick_3']) ?>"></div>
        </div>
    </div></div>

    <div class="card border-0 shadow-sm" id="theme-labels"><div class="card-body">
        <h2 class="h6 fw-semibold mb-1">Theme button &amp; section labels</h2>
        <p class="text-muted small mb-3">Customize the neutral button and section labels used across your themes. Leave any field as-is to keep its default wording.</p>
        <?php if ($isStore): ?>
        <div class="row g-3">
            <div class="col-6 col-md-3"><label class="form-label small">View all link</label><input type="text" name="label_view_all" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['label_view_all']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Shop all link</label><input type="text" name="label_shop_all" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['label_shop_all']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Editorial cover label</label><input type="text" name="ed_cover_eyebrow" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['ed_cover_eyebrow']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Editorial selection label</label><input type="text" name="ed_selection_eyebrow" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['ed_selection_eyebrow']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Editorial note label</label><input type="text" name="ed_note_eyebrow" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['ed_note_eyebrow']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Luxe collection label</label><input type="text" name="lx_collection_eyebrow" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['lx_collection_eyebrow']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Luxe view all link</label><input type="text" name="lx_view_all" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['lx_view_all']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Street drop heading</label><input type="text" name="bs_drop_heading" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['bs_drop_heading']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Street all items button</label><input type="text" name="bs_all_items" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['bs_all_items']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Street categories heading</label><input type="text" name="bs_shop_by_line" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['bs_shop_by_line']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Artisan eyebrow</label><input type="text" name="ar_eyebrow" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['ar_eyebrow']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Artisan featured heading</label><input type="text" name="ar_featured_heading" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['ar_featured_heading']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Tech lineup label</label><input type="text" name="tc_lineup_chip" class="form-control form-control-sm" maxlength="40" value="<?= $this->esc((string) $content['tc_lineup_chip']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Tech compare heading</label><input type="text" name="tc_compare_heading" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['tc_compare_heading']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Tech full catalog link</label><input type="text" name="tc_full_catalog" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['tc_full_catalog']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Tech all models button</label><input type="text" name="tc_all_models" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['tc_all_models']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Tech specs label</label><input type="text" name="tc_specs_chip" class="form-control form-control-sm" maxlength="40" value="<?= $this->esc((string) $content['tc_specs_chip']) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label small">Tech quick comparison</label><input type="text" name="tc_quick_compare" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['tc_quick_compare']) ?>"></div>
        </div>
        <?php else: ?>
        <div class="row g-3">
            <div class="col-6 col-md-4"><label class="form-label small">Consultancy booking button</label><input type="text" name="biz_book_cta" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['biz_book_cta']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Explore services button</label><input type="text" name="biz_explore_cta" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['biz_explore_cta']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Enquiry button</label><input type="text" name="biz_enquiry_cta" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['biz_enquiry_cta']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Creative explore work button</label><input type="text" name="biz_cr_explore_cta" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['biz_cr_explore_cta']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Creative book a call button</label><input type="text" name="biz_cr_book_cta" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['biz_cr_book_cta']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Creative selected works heading</label><input type="text" name="biz_cr_work_heading" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['biz_cr_work_heading']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Creative all projects link</label><input type="text" name="biz_cr_all_projects" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['biz_cr_all_projects']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Creative start project button</label><input type="text" name="biz_cr_start_project" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['biz_cr_start_project']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Wellness book button</label><input type="text" name="biz_wl_book_cta" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['biz_wl_book_cta']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Wellness menu label</label><input type="text" name="biz_wl_menu_eyebrow" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['biz_wl_menu_eyebrow']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Wellness menu heading</label><input type="text" name="biz_wl_menu_heading" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['biz_wl_menu_heading']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Wellness row button</label><input type="text" name="biz_wl_reserve_cta" class="form-control form-control-sm" maxlength="40" value="<?= $this->esc((string) $content['biz_wl_reserve_cta']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Wellness bottom CTA button</label><input type="text" name="biz_wl_reserve_session_cta" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['biz_wl_reserve_session_cta']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Local Pro quote heading</label><input type="text" name="biz_lp_quote_heading" class="form-control form-control-sm" maxlength="60" value="<?= $this->esc((string) $content['biz_lp_quote_heading']) ?>"></div>
            <div class="col-6 col-md-4"><label class="form-label small">Local Pro quote button</label><input type="text" name="biz_lp_quote_cta" class="form-control form-control-sm" maxlength="50" value="<?= $this->esc((string) $content['biz_lp_quote_cta']) ?>"></div>
        </div>
        <?php endif; ?>
    </div></div>

    <div class="card border-0 shadow-sm" id="seo"><div class="card-body">
        <h2 class="h6 fw-semibold mb-3">SEO &amp; branding</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label small">Home page SEO title</label><input type="text" name="seo_home_title" class="form-control form-control-sm" maxlength="90" value="<?= $this->esc((string) $content['seo_home_title']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Home page SEO description</label><input type="text" name="seo_home_description" class="form-control form-control-sm" maxlength="170" value="<?= $this->esc((string) $content['seo_home_description']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Footer column 1 title</label><input type="text" name="footer_col_1_title" class="form-control form-control-sm" value="<?= $this->esc((string) $content['footer_col_1_title']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Footer column 2 title</label><input type="text" name="footer_col_2_title" class="form-control form-control-sm" value="<?= $this->esc((string) $content['footer_col_2_title']) ?>"></div>
            <div class="col-md-4"><label class="form-label small">Footer column 3 title</label><input type="text" name="footer_col_3_title" class="form-control form-control-sm" value="<?= $this->esc((string) $content['footer_col_3_title']) ?>"></div>
            <div class="col-12 pt-1">
                <?php if ($canRemoveBranding): ?>
                    <label class="form-check-label small">
                        <input type="hidden" name="show_powered_by" value="0">
                        <input type="checkbox" name="show_powered_by" value="1" class="form-check-input me-1" <?= (int) ($business['show_powered_by'] ?? 1) === 1 ? 'checked' : '' ?>>
                        Show "Powered by Zyvora NG" in footer
                    </label>
                <?php else: ?>
                    <div class="small text-muted">“Powered by Zyvora NG” appears in the footer on the Starter plan. <a href="/dashboard/billing">Upgrade to Pro or Growth</a> to remove it.</div>
                <?php endif; ?>
            </div>
        </div>
    </div></div>

    <div><button type="submit" class="btn mp-btn-primary px-4">Save storefront content</button></div>
</form>
