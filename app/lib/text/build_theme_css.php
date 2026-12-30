<?php
declare(strict_types=1);

/**
 * Purpose: Emit validated CSS custom properties for a merchant's storefront or preview from page_settings tokens.
 * Inputs: $pageSettings (array) normalized page_settings structure.
 * Outputs: Safe CSS string defining :root custom properties only (no untrusted CSS).
 * Security notes: Re-validates hex colours and maps every enum strictly via match(); zero raw user CSS accepted.
 * Uses: pick_readable_text_color, get_contrast_ratio.
 */

/**
 * Return associative CSS token values for templates and JSON preview updates.
 */
function build_theme_tokens(array $pageSettings): array
{
    $style = is_array($pageSettings['style'] ?? null) ? $pageSettings['style'] : [];
    $allowedVariants = [
        'store_editorial', 'store_luxe', 'store_bold_street', 'store_minimal', 'store_artisan', 'store_tech',
        'biz_consultancy', 'biz_creative', 'biz_wellness', 'biz_local_pro',
        'store_swiss', 'store_motion', 'store_botanical',
        'biz_executive', 'biz_atelier', 'biz_kinetic', 'biz_modern',
        'editorial', 'noir', 'swiss', 'horizon',
    ];
    $rawVariant = (string) ($style['theme_variant'] ?? 'editorial');
    $themeVariant = in_array($rawVariant, $allowedVariants, true) ? $rawVariant : 'editorial';

    // Exact merchant accent colour — NEVER mutated regardless of theme or light/dark mode.
    $rawColor = strtolower(trim((string) ($style['brand_color'] ?? '#1f2933')));
    $accent = preg_match('/^#[0-9a-f]{6}$/', $rawColor) === 1 ? $rawColor : '#1f2933';
    $onAccent = pick_readable_text_color($accent);

    // Independent light/dark mode; legacy dark themes infer dark ONLY if color_mode was never saved.
    $legacyDarkThemes = ['noir', 'store_motion', 'biz_kinetic'];
    $rawMode = strtolower(trim((string) ($style['color_mode'] ?? '')));
    if ($rawMode === 'dark' || $rawMode === 'light') {
        $colorMode = $rawMode;
    } else {
        $colorMode = in_array($themeVariant, $legacyDarkThemes, true) ? 'dark' : 'light';
    }

    if ($colorMode === 'dark') {
        [$bg, $surface, $bgAlt, $border, $ink, $muted] = match ($themeVariant) {
            'store_editorial', 'biz_atelier' => ['#11100e', '#1a1815', '#161411', '#312c26', '#f4f0e8', '#b7afa3'],
            'store_luxe' => ['#0c0b0a', '#141210', '#1a1815', '#2f2b26', '#f5f1ea', '#b2aaa0'],
            'store_bold_street' => ['#0a0a0a', '#141414', '#1b1b1b', '#383838', '#f8f8f5', '#b5b5ae'],
            'store_minimal' => ['#101113', '#17191c', '#1e2024', '#2c3036', '#f4f5f7', '#a2a8b2'],
            'store_artisan' => ['#15120f', '#1f1b16', '#26211b', '#3c342b', '#f6efe4', '#b8ab98'],
            'store_tech' => ['#0a0e14', '#121821', '#18202c', '#2b3648', '#eef3f8', '#99a8bb'],
            'biz_consultancy', 'biz_executive' => ['#0b1220', '#111b2e', '#16233a', '#2a3a54', '#f1f5f9', '#9fb0c7'],
            'biz_creative', 'biz_kinetic' => ['#0e0d11', '#17151c', '#1e1b24', '#332e3c', '#f5f2f8', '#aea6ba'],
            'biz_wellness' => ['#101412', '#171d19', '#1e2620', '#313d35', '#f1f4f1', '#a4b2a8'],
            'biz_local_pro' => ['#101214', '#181c20', '#20252b', '#38404a', '#f5f6f7', '#a8b0ba'],
            'store_motion' => ['#0d0e10', '#16181c', '#121316', '#292d34', '#f3efe6', '#aba69c'],
            default => ['#0d0d0b', '#161613', '#121210', '#2d2a24', '#f4efe6', '#b0a89b'],
        };
    } else {
        [$bg, $surface, $bgAlt, $border] = match ((string) ($style['bg_tone'] ?? 'warm')) {
            'light' => ['#ffffff', '#fafafa', '#f3f3f1', '#e4e4e0'],
            'soft_grey' => ['#f2f4f7', '#ffffff', '#e8ecf1', '#d5dce4'],
            default => ['#f7f4ee', '#ffffff', '#eee9df', '#dfd8cc'],
        };
        $ink = '#161513';
        $muted = '#5c5851';

        if ($themeVariant === 'store_luxe') {
            $bg = '#faf9f7'; $surface = '#ffffff'; $bgAlt = '#f1eee8'; $border = '#ded9d0'; $ink = '#171512'; $muted = '#625c53';
        } elseif ($themeVariant === 'store_bold_street') {
            $bg = '#f6f6f2'; $surface = '#ffffff'; $bgAlt = '#ebebe4'; $border = '#141414'; $ink = '#0e0e0e'; $muted = '#454540';
        } elseif ($themeVariant === 'store_minimal' || $themeVariant === 'store_swiss') {
            $bg = '#ffffff'; $surface = '#ffffff'; $bgAlt = '#f4f5f6'; $border = '#e2e5e9'; $ink = '#111214'; $muted = '#575c65';
        } elseif ($themeVariant === 'store_artisan') {
            $bg = '#f9f3ea'; $surface = '#fffdf9'; $bgAlt = '#efe4d4'; $border = '#e0d1bb'; $ink = '#231b14'; $muted = '#665848';
        } elseif ($themeVariant === 'store_tech') {
            $bg = '#f3f5f8'; $surface = '#ffffff'; $bgAlt = '#e8ecf2'; $border = '#d2dae5'; $ink = '#0e141b'; $muted = '#4d5b6c';
        } elseif ($themeVariant === 'biz_consultancy' || $themeVariant === 'biz_executive') {
            $bg = '#ffffff'; $surface = '#f8fafc'; $bgAlt = '#f1f5f9'; $border = '#dce3ec'; $ink = '#0f172a'; $muted = '#475569';
        } elseif ($themeVariant === 'biz_creative') {
            $bg = '#f7f5f2'; $surface = '#ffffff'; $bgAlt = '#edeae4'; $border = '#d7d1c7'; $ink = '#141217'; $muted = '#5a5462';
        } elseif ($themeVariant === 'biz_wellness') {
            $bg = '#f4f6f3'; $surface = '#fbfcfa'; $bgAlt = '#e8ede6'; $border = '#d4ddd1'; $ink = '#1b241d'; $muted = '#556358';
        } elseif ($themeVariant === 'biz_local_pro') {
            $bg = '#f6f7f8'; $surface = '#ffffff'; $bgAlt = '#eaedf0'; $border = '#cfd5dc'; $ink = '#111418'; $muted = '#4e5660';
        } elseif ($themeVariant === 'biz_modern' || $themeVariant === 'store_botanical') {
            if (($style['bg_tone'] ?? 'warm') === 'warm') {
                $bg = '#f8f9fb'; $surface = '#ffffff'; $bgAlt = '#eef1f5'; $border = '#e1e5eb';
            }
            $ink = '#14171c'; $muted = '#555d6b';
        }
    }

    // Readable text-only shade of the merchant accent when rendered as small text against $bg.
    $accentText = ensure_readable_text_accent($accent, $bg, 4.5);

    // Theme-specific typography pairings (merchant font_choice still honored for legacy themes).
    $themeFonts = [
        'store_editorial'   => ['"Fraunces", "Newsreader", Georgia, serif', '"Source Sans 3", "Plus Jakarta Sans", sans-serif'],
        'store_luxe'        => ['"Cormorant Garamond", Georgia, serif', '"Jost", "Plus Jakarta Sans", sans-serif'],
        'store_bold_street' => ['"Anton", Impact, sans-serif', '"Space Grotesk", "Plus Jakarta Sans", sans-serif'],
        'store_minimal'     => ['"Inter Tight", "Plus Jakarta Sans", sans-serif', '"Inter Tight", "Plus Jakarta Sans", sans-serif'],
        'store_artisan'     => ['"Lora", Georgia, serif', '"Nunito Sans", "Plus Jakarta Sans", sans-serif'],
        'store_tech'        => ['"Space Grotesk", "Plus Jakarta Sans", sans-serif', '"IBM Plex Sans", "Plus Jakarta Sans", sans-serif'],
        'biz_consultancy'   => ['"Libre Baskerville", Georgia, serif', '"Public Sans", "Plus Jakarta Sans", sans-serif'],
        'biz_creative'      => ['"Syne", "Plus Jakarta Sans", sans-serif', '"Manrope", "Plus Jakarta Sans", sans-serif'],
        'biz_wellness'      => ['"Newsreader", Georgia, serif', '"Mulish", "Plus Jakarta Sans", sans-serif'],
        'biz_local_pro'     => ['"Barlow Condensed", Impact, sans-serif', '"Barlow", "Plus Jakarta Sans", sans-serif'],
    ];
    if (isset($themeFonts[$themeVariant])) {
        [$fontDisplay, $fontBody] = $themeFonts[$themeVariant];
    } else {
        [$fontDisplay, $fontBody] = match ((string) ($style['font_choice'] ?? 'editorial')) {
            'classic' => ['"Lora", Georgia, serif', '"Plus Jakarta Sans", sans-serif'],
            'modern' => ['"Plus Jakarta Sans", sans-serif', '"Plus Jakarta Sans", sans-serif'],
            'minimal' => ['"Manrope", sans-serif', '"Manrope", sans-serif'],
            default => ['"Newsreader", Georgia, serif', '"Plus Jakarta Sans", sans-serif'],
        };
    }

    [$radius, $radiusLg] = match ((string) ($style['corner_style'] ?? 'soft')) {
        'sharp' => ['2px', '4px'],
        'round' => ['14px', '22px'],
        default => ['8px', '14px'],
    };
    if (in_array($themeVariant, ['store_bold_street', 'store_luxe'], true)) {
        $radius = '0px'; $radiusLg = '0px';
    } elseif ($themeVariant === 'store_minimal' || $themeVariant === 'store_tech') {
        $radius = '4px'; $radiusLg = '8px';
    } elseif ($themeVariant === 'store_artisan' || $themeVariant === 'biz_wellness') {
        $radius = '16px'; $radiusLg = '24px';
    } elseif ($themeVariant === 'biz_local_pro') {
        $radius = '4px'; $radiusLg = '6px';
    }

    $buttonStyle = (string) ($style['button_style'] ?? 'solid');
    $btnRadius = match (true) {
        in_array($themeVariant, ['store_bold_street', 'store_luxe'], true) => '0px',
        in_array($themeVariant, ['store_artisan', 'biz_wellness'], true) => '999px',
        $buttonStyle === 'pill' => '999px',
        default => $radius,
    };

    $sectionPad = match ((string) ($style['spacing_density'] ?? 'comfortable')) {
        'compact' => 'clamp(1.75rem, 3.5cqi, 2.75rem)',
        'airy' => 'clamp(3rem, 6cqi, 5.5rem)',
        default => 'clamp(2.25rem, 4.5cqi, 4.25rem)',
    };

    $rawMotif = (string) ($style['bg_motif'] ?? 'shapes');
    $bgMotif = in_array($rawMotif, ['shapes', 'grain', 'lines', 'dots', 'marquee', 'none'], true) ? $rawMotif : 'shapes';

    $rawIntensity = (string) ($style['bg_intensity'] ?? 'medium');
    $bgIntensity = in_array($rawIntensity, ['low', 'medium', 'high'], true) ? $rawIntensity : 'medium';
    $motifOpacity = match ($bgIntensity) {
        'low' => '0.07',
        'high' => '0.18',
        default => '0.12',
    };

    $rawAnim = (string) ($style['animation_level'] ?? 'subtle');
    $animLevel = in_array($rawAnim, ['off', 'subtle', 'rich'], true) ? $rawAnim : 'subtle';

    return [
        'theme_variant' => $themeVariant,
        'color_mode' => $colorMode,
        'accent' => $accent,
        'on_accent' => $onAccent,
        'accent_text' => $accentText,
        'brand' => $accent,
        'brand_ink' => $onAccent,
        'bg' => $bg,
        'surface' => $surface,
        'bg_alt' => $bgAlt,
        'ink' => $ink,
        'muted' => $muted,
        'border' => $border,
        'font_display' => $fontDisplay,
        'font_body' => $fontBody,
        'radius' => $radius,
        'radius_lg' => $radiusLg,
        'btn_radius' => $btnRadius,
        'button_style' => in_array($buttonStyle, ['solid', 'outline', 'pill'], true) ? $buttonStyle : 'solid',
        'section_pad' => $sectionPad,
        'bg_motif' => $bgMotif,
        'bg_intensity' => $bgIntensity,
        'motif_opacity' => $motifOpacity,
        'animation_level' => $animLevel,
    ];
}

/**
 * Compile normalized page_settings tokens into a minimal :root CSS string.
 */
function build_theme_css(array $pageSettings): string
{
    $t = build_theme_tokens($pageSettings);

    return ":root{\n"
        . "--sf-accent:{$t['accent']};\n"
        . "--sf-on-accent:{$t['on_accent']};\n"
        . "--sf-accent-text:{$t['accent_text']};\n"
        . "--sf-brand:{$t['accent']};\n"
        . "--sf-brand-ink:{$t['on_accent']};\n"
        . "--sf-bg:{$t['bg']};\n"
        . "--sf-surface:{$t['surface']};\n"
        . "--sf-bg-alt:{$t['bg_alt']};\n"
        . "--sf-ink:{$t['ink']};\n"
        . "--sf-muted:{$t['muted']};\n"
        . "--sf-border:{$t['border']};\n"
        . "--sf-font-display:{$t['font_display']};\n"
        . "--sf-font-body:{$t['font_body']};\n"
        . "--sf-radius:{$t['radius']};\n"
        . "--sf-radius-lg:{$t['radius_lg']};\n"
        . "--sf-btn-radius:{$t['btn_radius']};\n"
        . "--sf-section-pad:{$t['section_pad']};\n"
        . "--sf-motif-opacity:{$t['motif_opacity']};\n"
        . "}\n";
}
