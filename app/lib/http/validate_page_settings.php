<?php
declare(strict_types=1);

/**
 * Purpose: Strictly validate and normalize page_settings JSON before saving draft or publishing.
 * Inputs: $input (mixed) decoded payload from request or DB, $type ('store'|'business'), $business (array).
 * Outputs: Array ['ok' => bool, 'data' => array, 'errors' => array<string, string>].
 * Security notes: Enforces hex colour regex, WCAG contrast check, allowlists for fonts/tokens/motifs/sections/variants,
 *   safe link schemes, safe /uploads/ image paths, and plain-text length caps.
 * Uses: get_allowed_page_sections, get_default_section_entry, build_default_page_settings, pick_readable_text_color, get_contrast_ratio.
 */

function validate_page_link(mixed $raw): array
{
    $url = trim((string) ($raw ?? ''));
    if ($url === '') {
        return ['ok' => true, 'value' => '', 'error' => null];
    }
    if (mb_strlen($url) > 300 || preg_match('/[\x00-\x1f\x7f]/', $url) === 1) {
        return ['ok' => false, 'value' => '', 'error' => 'Link contains invalid characters or is too long.'];
    }
    if (str_starts_with($url, '//')) {
        return ['ok' => false, 'value' => '', 'error' => 'Protocol-relative links are not allowed.'];
    }
    if (str_starts_with($url, '/') && !str_contains($url, '\\')) {
        return ['ok' => true, 'value' => $url, 'error' => null];
    }
    if (preg_match('#^https://[a-zA-Z0-9.-]+(?::\d+)?(?:/[^\s]*)?$#', $url) === 1) {
        return ['ok' => true, 'value' => $url, 'error' => null];
    }
    if (preg_match('#^(?:tel:\+?[0-9\-\s()]{5,25}|mailto:[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})$#i', $url) === 1) {
        return ['ok' => true, 'value' => $url, 'error' => null];
    }
    if (preg_match('#^wa\.me/[0-9]{7,18}$#i', $url) === 1) {
        return ['ok' => true, 'value' => 'https://' . $url, 'error' => null];
    }

    return ['ok' => false, 'value' => '', 'error' => 'Only https://, wa.me, tel:, mailto:, or relative / links are allowed.'];
}

function validate_page_image_path(mixed $raw): array
{
    $path = trim((string) ($raw ?? ''));
    if ($path === '') {
        return ['ok' => true, 'value' => ''];
    }
    if (str_contains($path, '..') || str_contains($path, '\\')) {
        return ['ok' => false, 'value' => ''];
    }
    if (preg_match('#^/uploads/[a-zA-Z0-9/_-]+\.(?:jpg|jpeg|png|webp)$#i', $path) !== 1) {
        return ['ok' => false, 'value' => ''];
    }
    return ['ok' => true, 'value' => $path];
}

function clean_page_plain_text(mixed $raw, int $maxLen): string
{
    $text = str_replace(["\r\n", "\r"], "\n", (string) ($raw ?? ''));
    $text = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', $text) ?? '';
    return mb_substr(trim($text), 0, $maxLen);
}

function validate_page_settings(mixed $input, string $type, array $business = []): array
{
    $safeType = $type === 'business' ? 'business' : 'store';
    $defaults = build_default_page_settings(array_merge($business, ['type' => $safeType]));
    if (!is_array($input)) {
        return ['ok' => false, 'data' => $defaults, 'errors' => ['payload' => 'Invalid page settings payload.']];
    }

    $errors = [];
    $rawStyle = is_array($input['style'] ?? null) ? $input['style'] : [];
    $allowedThemes = [
        'store_editorial', 'store_luxe', 'store_bold_street', 'store_minimal', 'store_artisan', 'store_tech',
        'biz_consultancy', 'biz_creative', 'biz_wellness', 'biz_local_pro',
        'store_swiss', 'store_motion', 'store_botanical',
        'biz_executive', 'biz_atelier', 'biz_kinetic', 'biz_modern',
        'editorial', 'noir', 'swiss', 'horizon',
    ];
    $themeVariant = (string) ($rawStyle['theme_variant'] ?? $defaults['style']['theme_variant'] ?? 'editorial');
    if (!in_array($themeVariant, $allowedThemes, true)) {
        $errors['theme_variant'] = 'Invalid UI theme variant selected.';
    }
    $brandColor = strtolower(trim((string) ($rawStyle['brand_color'] ?? $defaults['style']['brand_color'])));
    if (preg_match('/^#[0-9a-f]{6}$/', $brandColor) !== 1) {
        $errors['brand_color'] = 'Brand colour must be a valid 6-digit hex code (e.g. #1f2933).';
        $brandColor = $defaults['style']['brand_color'];
    }
    $brandInk = pick_readable_text_color($brandColor);

    $rawColorMode = strtolower(trim((string) ($rawStyle['color_mode'] ?? '')));
    if ($rawColorMode === 'light' || $rawColorMode === 'dark') {
        $colorMode = $rawColorMode;
    } else {
        $colorMode = in_array($themeVariant, ['noir', 'store_motion', 'biz_kinetic'], true) ? 'dark' : 'light';
    }

    $tone = (string) ($rawStyle['bg_tone'] ?? $defaults['style']['bg_tone']);
    if (!in_array($tone, ['light', 'warm', 'soft_grey'], true)) {
        $errors['bg_tone'] = 'Invalid background tone selected.';
    }
    $bgMotif = (string) ($rawStyle['bg_motif'] ?? $defaults['style']['bg_motif'] ?? 'shapes');
    if (!in_array($bgMotif, ['shapes', 'grain', 'lines', 'dots', 'marquee', 'none'], true)) {
        $bgMotif = 'shapes';
    }
    $bgIntensity = (string) ($rawStyle['bg_intensity'] ?? $defaults['style']['bg_intensity'] ?? 'medium');
    if (!in_array($bgIntensity, ['low', 'medium', 'high'], true)) {
        $bgIntensity = 'medium';
    }
    $animLevel = (string) ($rawStyle['animation_level'] ?? $defaults['style']['animation_level'] ?? 'subtle');
    if (!in_array($animLevel, ['off', 'subtle', 'rich'], true)) {
        $animLevel = 'subtle';
    }
    $font = (string) ($rawStyle['font_choice'] ?? $defaults['style']['font_choice']);
    if (!in_array($font, ['editorial', 'classic', 'modern', 'minimal'], true)) {
        $errors['font_choice'] = 'Selected font pair is not allowed.';
    }
    $corners = (string) ($rawStyle['corner_style'] ?? $defaults['style']['corner_style']);
    if (!in_array($corners, ['sharp', 'soft', 'round'], true)) {
        $errors['corner_style'] = 'Invalid corner style selected.';
    }
    $btnStyle = (string) ($rawStyle['button_style'] ?? $defaults['style']['button_style']);
    if (!in_array($btnStyle, ['solid', 'outline', 'pill'], true)) {
        $errors['button_style'] = 'Invalid button style selected.';
    }
    $density = (string) ($rawStyle['spacing_density'] ?? $defaults['style']['spacing_density']);
    if (!in_array($density, ['compact', 'comfortable', 'airy'], true)) {
        $errors['spacing_density'] = 'Invalid spacing density selected.';
    }

    $allowed = get_allowed_page_sections($safeType);
    $rawSections = is_array($input['sections'] ?? null) ? $input['sections'] : $defaults['sections'];
    $seenKeys = [];
    $sections = [];
    foreach ($rawSections as $item) {
        if (!is_array($item)) {
            continue;
        }
        $key = (string) ($item['key'] ?? '');
        if (!isset($allowed[$key]) || isset($seenKeys[$key])) {
            $errors['sections'] = 'Unknown or duplicate section detected.';
            continue;
        }
        $seenKeys[$key] = true;
        $variant = (string) ($item['variant'] ?? 'a');
        if (!isset($allowed[$key]['variants'][$variant])) {
            $variant = 'a';
        }
        $img = validate_page_image_path($item['image'] ?? '');
        if (!$img['ok']) {
            $errors['section_' . $key . '_image'] = 'Invalid image path for ' . $allowed[$key]['label'] . '.';
        }
        $btnLink = validate_page_link($item['button_link'] ?? '');
        if (!$btnLink['ok']) {
            $errors['section_' . $key . '_button_link'] = $btnLink['error'] ?? 'Invalid button link.';
        }
        $secLink = validate_page_link($item['secondary_link'] ?? '');
        if (!$secLink['ok']) {
            $errors['section_' . $key . '_secondary_link'] = $secLink['error'] ?? 'Invalid secondary link.';
        }
        $slides = $key === 'hero' ? validate_hero_slides($item['slides'] ?? [], $errors) : [];
        $sections[] = [
            'key' => $key,
            'enabled' => in_array($key, ['header', 'footer'], true) ? true : (bool) ($item['enabled'] ?? true),
            'variant' => $variant,
            'headline' => clean_page_plain_text($item['headline'] ?? '', 160),
            'text' => clean_page_plain_text($item['text'] ?? '', 1200),
            'button_label' => clean_page_plain_text($item['button_label'] ?? '', 60),
            'button_link' => $btnLink['value'],
            'secondary_label' => clean_page_plain_text($item['secondary_label'] ?? '', 60),
            'secondary_link' => $secLink['value'],
            'image' => $img['value'],
            'focal_x' => max(0, min(100, (int) ($item['focal_x'] ?? 50))),
            'focal_y' => max(0, min(100, (int) ($item['focal_y'] ?? 50))),
            'slides' => $slides,
        ];
    }
    foreach (array_keys($allowed) as $key) {
        if (!isset($seenKeys[$key])) {
            $sections[] = get_default_section_entry($key, $business);
        }
    }

    $rawSettings = is_array($input['settings'] ?? null) ? $input['settings'] : [];
    $shareImg = validate_page_image_path($rawSettings['share_image'] ?? $defaults['settings']['share_image']);
    if (!$shareImg['ok']) {
        $errors['share_image'] = 'Invalid share image path.';
    }
    $favicon = validate_page_image_path($rawSettings['favicon'] ?? $defaults['settings']['favicon']);
    if (!$favicon['ok']) {
        $errors['favicon'] = 'Invalid favicon image path.';
    }
    $social = [];
    foreach (['instagram_url', 'tiktok_url', 'facebook_url'] as $socialKey) {
        $res = validate_page_link($rawSettings[$socialKey] ?? $defaults['settings'][$socialKey]);
        if (!$res['ok']) {
            $errors[$socialKey] = $res['error'] ?? 'Invalid social link.';
        }
        $social[$socialKey] = $res['value'];
    }

    $toneChoice = (string) ($rawSettings['help_me_buy_tone'] ?? 'warm');
    if (!in_array($toneChoice, ['warm', 'concise', 'luxury', 'friendly'], true)) {
        $toneChoice = 'warm';
    }

    $clean = [
        'type' => $safeType,
        'style' => [
            'theme_variant' => in_array($themeVariant, $allowedThemes, true) ? $themeVariant : 'editorial',
            'color_mode' => $colorMode,
            'brand_color' => $brandColor,
            'brand_ink' => $brandInk,
            'bg_tone' => $tone,
            'bg_motif' => $bgMotif,
            'bg_intensity' => $bgIntensity,
            'animation_level' => $animLevel,
            'font_choice' => $font,
            'corner_style' => $corners,
            'button_style' => $btnStyle,
            'spacing_density' => $density,
        ],
        'sections' => $sections,
        'settings' => [
            'seo_title' => clean_page_plain_text($rawSettings['seo_title'] ?? $defaults['settings']['seo_title'], 80),
            'seo_description' => clean_page_plain_text($rawSettings['seo_description'] ?? $defaults['settings']['seo_description'], 170),
            'share_image' => $shareImg['value'],
            'favicon' => $favicon['value'],
            'announcement_text' => clean_page_plain_text($rawSettings['announcement_text'] ?? $defaults['settings']['announcement_text'], 180),
            'whatsapp_template' => clean_page_plain_text($rawSettings['whatsapp_template'] ?? $defaults['settings']['whatsapp_template'], 300),
            'footer_note' => clean_page_plain_text($rawSettings['footer_note'] ?? $defaults['settings']['footer_note'], 220),
            'instagram_url' => $social['instagram_url'],
            'tiktok_url' => $social['tiktok_url'],
            'facebook_url' => $social['facebook_url'],
            'show_help_me_buy' => array_key_exists('show_help_me_buy', $rawSettings) ? (bool) $rawSettings['show_help_me_buy'] : true,
            'help_me_buy_tone' => $toneChoice,
            'help_me_buy_greeting' => clean_page_plain_text($rawSettings['help_me_buy_greeting'] ?? '', 220),
            'show_header_search' => array_key_exists('show_header_search', $rawSettings) ? (bool) $rawSettings['show_header_search'] : true,
        ],
    ];

    return ['ok' => $errors === [], 'data' => $clean, 'errors' => $errors];
}
