<?php
declare(strict_types=1);

/**
 * Purpose: Build default page settings JSON for Store/Business pages and migrate legacy businesses columns losslessly.
 * Inputs: $business (array) row from businesses table.
 * Outputs: Normalized associative array matching the page_settings schema with motifs, intensity, animation level, and rich sections.
 * Security notes: Whitelists fonts, tones, motifs, animation levels, and colours; preserves existing merchant text safely.
 * Uses: pick_readable_text_color.
 */

/**
 * Return the fixed section list and default variants allowed for a business type.
 */
function get_allowed_page_sections(string $type): array
{
    if ($type === 'business') {
        return [
            'header' => ['label' => 'Header', 'variants' => ['a' => 'Classic']],
            'hero' => ['label' => 'Hero', 'variants' => ['a' => 'Split image', 'b' => 'Full banner', 'c' => 'Centered minimal', 'd' => 'Carousel showcase']],
            'stats' => ['label' => 'Numbers & stats', 'variants' => ['a' => 'Editorial strip']],
            'services' => ['label' => 'Services', 'variants' => ['a' => 'Card grid', 'b' => 'Editorial rows']],
            'why_choose' => ['label' => 'Why choose us', 'variants' => ['a' => 'Alternating blocks']],
            'how_i_work' => ['label' => 'How it works', 'variants' => ['a' => 'Numbered columns', 'b' => 'Timeline list']],
            'portfolio' => ['label' => 'Portfolio', 'variants' => ['a' => 'Square grid', 'b' => 'Editorial grid']],
            'pricing' => ['label' => 'Pricing & packages', 'variants' => ['a' => 'Comparison table']],
            'team' => ['label' => 'Team', 'variants' => ['a' => 'Portrait cards']],
            'testimonials' => ['label' => 'Testimonials', 'variants' => ['a' => 'Card grid', 'b' => 'Centered quotes']],
            'partners' => ['label' => 'Clients & partners', 'variants' => ['a' => 'Logo strip']],
            'faq' => ['label' => 'FAQ', 'variants' => ['a' => 'Accordion']],
            'about' => ['label' => 'About', 'variants' => ['a' => 'Split story', 'b' => 'Centered note']],
            'enquiry' => ['label' => 'Enquiry & booking', 'variants' => ['a' => 'Inline form', 'b' => 'Compact CTA']],
            'footer' => ['label' => 'Footer', 'variants' => ['a' => 'Classic']],
        ];
    }

    return [
        'announcement' => ['label' => 'Announcement bar', 'variants' => ['a' => 'Simple strip']],
        'header' => ['label' => 'Header', 'variants' => ['a' => 'Classic']],
        'hero' => ['label' => 'Hero', 'variants' => ['a' => 'Split + promo tiles', 'b' => 'Full banner', 'c' => 'Centered editorial', 'd' => 'Carousel + promo tiles']],
        'categories' => ['label' => 'Categories', 'variants' => ['a' => 'Visual grid', 'b' => 'Chips row']],
        'flash_sale' => ['label' => 'Flash sale strip', 'variants' => ['a' => 'Countdown row']],
        'featured_products' => ['label' => 'Featured products', 'variants' => ['a' => 'Classic grid', 'b' => 'Spotlight + grid']],
        'product_rows' => ['label' => 'Curated rows', 'variants' => ['a' => 'Horizontal shelves']],
        'marquee' => ['label' => 'Moving band', 'variants' => ['a' => 'Text marquee']],
        'gift_section' => ['label' => 'Gift edit', 'variants' => ['a' => 'Editorial gift band']],
        'about' => ['label' => 'Brand story', 'variants' => ['a' => 'Split story', 'b' => 'Centered note']],
        'reviews' => ['label' => 'Customer reviews', 'variants' => ['a' => 'Editorial grid']],
        'trust_strip' => ['label' => 'Trust strip', 'variants' => ['a' => 'Clean row', 'b' => 'Bordered cards']],
        'footer' => ['label' => 'Footer', 'variants' => ['a' => 'Classic']],
    ];
}

/**
 * Build default section data for one section key.
 */
function get_default_section_entry(string $sectionKey, array $business = []): array
{
    $name = (string) ($business['name'] ?? 'Our Business');
    $base = [
        'key' => $sectionKey,
        'enabled' => true,
        'variant' => 'a',
        'headline' => '',
        'text' => '',
        'button_label' => '',
        'button_link' => '',
        'secondary_label' => '',
        'secondary_link' => '',
        'image' => '',
        'focal_x' => 50,
        'focal_y' => 50,
        'slides' => [],
    ];

    return match ($sectionKey) {
        'announcement' => array_merge($base, [
            'enabled' => trim((string) ($business['announcement_text'] ?? '')) !== '',
            'text' => (string) ($business['announcement_text'] ?? ''),
        ]),
        'hero' => array_merge($base, [
            'variant' => 'd',
            'headline' => (string) ($business['hero_headline'] ?? $name),
            'text' => (string) ($business['tagline'] ?? ''),
            'button_label' => (string) (($business['type'] ?? 'store') === 'business' ? 'Book a consultation' : 'Shop collection'),
            'button_link' => '',
            'secondary_label' => 'Chat on WhatsApp',
            'secondary_link' => '',
            'image' => (string) ($business['cover_path'] ?? ''),
        ]),
        'stats' => array_merge($base, ['headline' => 'Numbers']),
        'flash_sale' => array_merge($base, ['headline' => 'Limited-time offers', 'text' => '']),
        'featured_products' => array_merge($base, ['headline' => 'Featured products', 'text' => '']),
        'product_rows' => array_merge($base, ['headline' => 'Explore the store']),
        'categories' => array_merge($base, ['headline' => 'Shop by category']),
        'marquee' => array_merge($base, ['enabled' => false, 'text' => '']),
        'gift_section' => array_merge($base, ['enabled' => false, 'headline' => '', 'text' => '', 'button_label' => '']),
        'reviews' => array_merge($base, ['headline' => 'Customer reviews']),
        'services' => array_merge($base, ['headline' => 'Services', 'text' => '']),
        'why_choose' => array_merge($base, ['headline' => 'Why choose us']),
        'portfolio' => array_merge($base, ['headline' => 'Portfolio', 'text' => '']),
        'how_i_work' => array_merge($base, ['headline' => 'How we work', 'text' => '']),
        'pricing' => array_merge($base, ['headline' => 'Packages']),
        'team' => array_merge($base, ['headline' => 'Team']),
        'partners' => array_merge($base, ['headline' => 'Partners']),
        'faq' => array_merge($base, ['headline' => 'FAQ']),
        'testimonials' => array_merge($base, ['headline' => 'Testimonials']),
        'about' => array_merge($base, [
            'headline' => 'About ' . $name,
            'text' => (string) ($business['about_text'] ?? ''),
            'image' => (string) ($business['cover_path'] ?? ''),
        ]),
        'trust_strip' => array_merge($base, [
            'enabled' => trim((string) ($business['delivery_note'] ?? '')) !== '' || trim((string) ($business['payment_note'] ?? '')) !== '',
            'headline' => (string) ($business['delivery_note'] ?? ''),
            'text' => (string) ($business['payment_note'] ?? ''),
        ]),
        'enquiry' => array_merge($base, [
            'headline' => 'Get in touch',
            'text' => '',
            'button_label' => 'Send enquiry',
        ]),
        default => $base,
    };
}

/**
 * Build a complete normalized page settings structure from a legacy businesses row.
 */
function build_default_page_settings(array $business): array
{
    $type = (string) ($business['type'] ?? 'store') === 'business' ? 'business' : 'store';
    $rawColor = strtolower(trim((string) ($business['brand_color'] ?? '#1f2933')));
    $brandColor = preg_match('/^#[0-9a-f]{6}$/', $rawColor) === 1 ? $rawColor : '#1f2933';
    $rawTone = (string) ($business['bg_tone'] ?? 'warm');
    $tone = in_array($rawTone, ['light', 'warm', 'soft_grey'], true) ? $rawTone : 'warm';
    $rawFont = (string) ($business['font_choice'] ?? 'editorial');
    $font = in_array($rawFont, ['editorial', 'classic', 'modern', 'minimal'], true) ? $rawFont : 'editorial';

    $legacySections = json_decode((string) ($business['sections_json'] ?? '{}'), true);
    if (!is_array($legacySections)) {
        $legacySections = [];
    }

    $allowed = get_allowed_page_sections($type);
    $sections = [];
    foreach (array_keys($allowed) as $key) {
        $entry = get_default_section_entry($key, $business);
        if (array_key_exists($key, $legacySections)) {
            $entry['enabled'] = (bool) $legacySections[$key];
        }
        $sections[] = $entry;
    }

    return [
        'type' => $type,
        'style' => [
            'theme_variant' => 'editorial',
            'brand_color' => $brandColor,
            'brand_ink' => pick_readable_text_color($brandColor),
            'bg_tone' => $tone,
            'bg_motif' => 'shapes',
            'bg_intensity' => 'medium',
            'animation_level' => 'subtle',
            'font_choice' => $font,
            'corner_style' => 'soft',
            'button_style' => 'solid',
            'spacing_density' => 'comfortable',
        ],
        'sections' => $sections,
        'settings' => [
            'seo_title' => (string) ($business['name'] ?? ''),
            'seo_description' => (string) ($business['tagline'] ?? ''),
            'share_image' => (string) ($business['cover_path'] ?? ''),
            'favicon' => (string) ($business['logo_path'] ?? ''),
            'announcement_text' => (string) ($business['announcement_text'] ?? ''),
            'whatsapp_template' => 'Hello ' . (string) ($business['name'] ?? '') . ', I would like to make an enquiry.',
            'footer_note' => (string) ($business['footer_note'] ?? ''),
            'instagram_url' => (string) ($business['instagram_url'] ?? ''),
            'tiktok_url' => (string) ($business['tiktok_url'] ?? ''),
            'facebook_url' => (string) ($business['facebook_url'] ?? ''),
            'show_help_me_buy' => true,
            'help_me_buy_tone' => (string) ($business['help_me_buy_tone'] ?? 'warm'),
            'help_me_buy_greeting' => (string) ($business['help_me_buy_greeting'] ?? ''),
            'show_header_search' => true,
        ],
    ];
}
