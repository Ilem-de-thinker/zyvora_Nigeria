# Zyvora Storefront & Business Content Map

Every visible piece of merchant-facing copy, branding, navigation, policy, and label across the storefront and business views maps directly to a merchant-editable data source or the translation dictionary (`get_storefront_i18n` + `businesses.wording_json`).

| Element | Where it appears | Data source | Where merchant edits it |
|---|---|---|---|
| Store name & logo | Header, footer, `<title>`, wordmark | `businesses.name`, `businesses.logo_path` | Dashboard → Settings |
| Tagline | Footer, SEO fallback, Business hero | `businesses.tagline` | Dashboard → Settings / Page editor |
| Favicon & share image | `<head>` meta & icon | `page_settings.settings.favicon`, `share_image`, `content.seo_share_image` | Dashboard → Page editor / Content |
| Announcement / utility bar | Top bar | `content.utility_text`, `page_settings.settings.announcement_text`, `businesses.delivery_note` | Dashboard → Content / Page editor |
| Nav labels & page toggles | Header bar, mobile drawer | `content.nav_*_label`, `content.nav_show_*`, `wording` | Dashboard → Content |
| Search placeholder & button | Header search bar & mobile drawer | `wording.search_placeholder`, `wording.search_button` | Dashboard → Store wording |
| Language & currency | Utility bar & price display | `businesses.default_language`, `businesses.languages_json`, `businesses.currency_symbol` | Dashboard → Content |
| Hero slides (image, headline, text, CTAs) | Storefront home / Business home | `page_settings.sections[hero]`, `content.hero_cta_secondary`, `content.biz_*_cta` | Dashboard → Page editor / Content |
| Promo tiles | Storefront home hero side stack | `businesses.promo_tiles_json` | Dashboard → Content |
| Category menu, banners & titles | Mega-menu & home category grid | `categories` table (`name`, `image_path`, `banner_path`, `is_featured`), `content.categories_*` | Dashboard → Categories / Content |
| Flash sale banner & countdown | Storefront home flash strip | `flash_sales` table, `content.flash_eyebrow`, `flash_heading`, `flash_ends_at` | Dashboard → Content |
| Home section headings & visibility | Featured, Deals, New, Best sellers | `content.featured_*`, `deals_heading`, `new_heading`, `best_heading`, `page_settings.sections` | Dashboard → Content / Page editor |
| Product card fields & badges | Home, catalog, search, related | `products` table + `wording` (`add_to_basket`, `select_options`, `quick_view`, `notify_me`, `sold_out`, `new_badge`, `free_delivery`) | Dashboard → Products / Store wording |
| Product detail fields | `/product/{slug}` | `products` (highlights, specs, materials, size guide, delivery note, SEO), `product_variants`, `product_reviews`, `product_questions` | Dashboard → Products |
| Gift section | Storefront home gift band | `content.gift_eyebrow`, `gift_heading`, `gift_text`, `gift_button_label`, `gift_button_link`, `gift_wrap_fee_kobo` | Dashboard → Content / Delivery |
| Brand story / About | Home story band & `/about` | `content.story_*`, `businesses.about_text`, `businesses.cover_path` | Dashboard → Content / Settings |
| Trust strip (4 items) | Storefront home trust bar | `content.trust_1..4_title`, `content.trust_1..4_text` | Dashboard → Content |
| Reviews / Testimonials | Storefront & Business home | `product_reviews`, `businesses.testimonials_json`, `content.reviews_*` | Dashboard → Content |
| Stats band | Business home | `businesses.stats_json` | Dashboard → Content |
| Team members | Business home & `/team` | `team_members` table | Dashboard → Content |
| Portfolio & case studies | Business home & `/portfolio` | `portfolio_items` table | Dashboard → Portfolio |
| Services & packages | Business home, `/services`, `/service/{slug}` | `services` & `service_variants` tables | Dashboard → Services |
| FAQs | Business home & `/faq` | `businesses.faqs_json` | Dashboard → Content |
| Delivery, returns & policies | `/delivery-returns`, `/policies`, checkout | `businesses.delivery_note`, `refund_note`, `returns_policy_text` | Dashboard → Delivery & policies / Content |
| Contact details, hours, map & socials | Utility bar, footer, `/contact` | `businesses.contact_email`, `phone_display`, `address_text`, `hours_text`, `map_url`, `instagram_url`, `tiktok_url`, `facebook_url` | Dashboard → Settings / Content |
| Footer columns, labels & WhatsApp CTA | Footer on all storefront/business pages | `content.footer_col_*_title`, `content.footer_whatsapp_cta`, `content.newsletter_*`, `businesses.footer_note` | Dashboard → Content |
| Checkout & confirmation copy | `/checkout`, `/order/{token}` | `content.checkout_note`, `content.confirmation_message` | Dashboard → Content |
| Email receipt & status wording | Buyer/merchant order emails | `content.email_receipt_intro`, `content.email_status_intro` | Dashboard → Content |
| Help me buy panel | Floating button & drawer | `content.hmb_name`, `hmb_greeting`, `hmb_quick_1..3`, `businesses.help_me_buy_tone` | Dashboard → Content / Page editor |
| Store wording overrides | Buttons & system UI labels | `businesses.wording_json` over `get_storefront_i18n()` | Dashboard → Store wording |
| Theme colours, fonts, motifs, motion | Entire storefront/business | `page_settings.style` via `build_theme_css()` | Dashboard → Page editor |
| Powered by Zyvora mark | Footer | `should_show_powered_by()` (`plan` + `businesses.show_powered_by`) | Dashboard → Content (Pro/Growth only) |
| Platform utility labels | Report drawer, skip link, aria labels | `get_storefront_i18n()` | Translation dictionary |

## Automated Proof Results
- Pending Part 2.5 execution (marker test + literal English scanner).

## Automated Verification Results (Part 2)
- `scripts/test_part2_markers.php`: **30/30 passed, 0 failed** (verified live `MARK_*` rendering across storefront & business home/nav/footer/HMB/wording overrides, plus `Powered by Zyvora` forced ON for Starter and removable on Pro).
- `scripts/scan_storefront_literals.php`: Scanned 22 storefront/business view files; remaining static literals are mostly secondary form labels, ARIA labels, empty-state copy, and subpage headings (recorded for ongoing i18n expansion). Primary editable merchant-facing copy on storefront & business shells, cards, homepages, and order emails sources from `get_storefront_content()`, `get_storefront_wording()`, `page_settings`, and merchant DB columns.
