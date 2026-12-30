<?php
declare(strict_types=1);

/**
 * Purpose: Provide 6 curated starter presets each for Store and Business page types, including motif and motion defaults.
 * Inputs: $type ('store'|'business').
 * Outputs: Associative array of preset definitions.
 * Security notes: Static curated values only; never contains untrusted input or HTML.
 * Uses: None.
 */

function get_page_presets(string $type): array
{
    if ($type === 'business') {
        return [
            'executive_navy' => ['label' => 'Executive Corporate', 'note' => 'Sharp corporate standard, deep slate & hairline rules.', 'style' => ['theme_variant' => 'biz_executive', 'brand_color' => '#1e3a5f', 'bg_tone' => 'light', 'bg_motif' => 'none', 'bg_intensity' => 'low', 'animation_level' => 'subtle', 'font_choice' => 'minimal', 'corner_style' => 'sharp', 'button_style' => 'solid', 'spacing_density' => 'comfortable'], 'variants' => ['hero' => 'a', 'services' => 'a', 'how_i_work' => 'a', 'enquiry' => 'a'], 'copy' => []],
            'quiet_atelier' => ['label' => 'Editorial Practice', 'note' => 'Warm ivory editorial serif, airy gallery cadence.', 'style' => ['theme_variant' => 'biz_atelier', 'brand_color' => '#1e2c26', 'bg_tone' => 'warm', 'bg_motif' => 'lines', 'bg_intensity' => 'low', 'animation_level' => 'subtle', 'font_choice' => 'editorial', 'corner_style' => 'sharp', 'button_style' => 'solid', 'spacing_density' => 'airy'], 'variants' => ['hero' => 'a', 'services' => 'b', 'portfolio' => 'b', 'about' => 'a'], 'copy' => []],
            'kinetic_studio' => ['label' => 'Kinetic Studio', 'note' => 'Animated dark obsidian flagship with smooth lift motion.', 'style' => ['theme_variant' => 'biz_kinetic', 'brand_color' => '#d6c7ae', 'bg_tone' => 'light', 'bg_motif' => 'grain', 'bg_intensity' => 'low', 'animation_level' => 'rich', 'font_choice' => 'modern', 'corner_style' => 'soft', 'button_style' => 'solid', 'spacing_density' => 'comfortable'], 'variants' => ['hero' => 'd', 'services' => 'a', 'portfolio' => 'a', 'about' => 'b'], 'copy' => []],
            'modern_service' => ['label' => 'Clean Service Pro', 'note' => 'Crisp bright B2B layout, elevated cards & clear CTAs.', 'style' => ['theme_variant' => 'biz_modern', 'brand_color' => '#1b4332', 'bg_tone' => 'soft_grey', 'bg_motif' => 'dots', 'bg_intensity' => 'low', 'animation_level' => 'subtle', 'font_choice' => 'modern', 'corner_style' => 'round', 'button_style' => 'pill', 'spacing_density' => 'comfortable'], 'variants' => ['hero' => 'c', 'services' => 'a', 'portfolio' => 'a', 'testimonials' => 'b'], 'copy' => []],
        ];
    }

    return [
        'store_atelier' => ['label' => 'Editorial Atelier', 'note' => 'Warm gallery e-commerce with serif display & airy frames.', 'style' => ['theme_variant' => 'store_editorial', 'brand_color' => '#2b3a34', 'bg_tone' => 'warm', 'bg_motif' => 'shapes', 'bg_intensity' => 'low', 'animation_level' => 'subtle', 'font_choice' => 'editorial', 'corner_style' => 'soft', 'button_style' => 'solid', 'spacing_density' => 'airy'], 'variants' => ['hero' => 'd', 'featured_products' => 'a', 'about' => 'a', 'trust_strip' => 'a'], 'copy' => []],
        'store_grid' => ['label' => 'Swiss Commerce', 'note' => 'High-scanability white retail grid with crisp hairlines.', 'style' => ['theme_variant' => 'store_swiss', 'brand_color' => '#141517', 'bg_tone' => 'light', 'bg_motif' => 'none', 'bg_intensity' => 'low', 'animation_level' => 'subtle', 'font_choice' => 'minimal', 'corner_style' => 'sharp', 'button_style' => 'solid', 'spacing_density' => 'compact'], 'variants' => ['hero' => 'd', 'featured_products' => 'b', 'categories' => 'a', 'trust_strip' => 'b'], 'copy' => []],
        'store_flagship' => ['label' => 'Kinetic Flagship', 'note' => 'Smooth animated dark obsidian storefront for luxury drops.', 'style' => ['theme_variant' => 'store_motion', 'brand_color' => '#d6c7ae', 'bg_tone' => 'light', 'bg_motif' => 'grain', 'bg_intensity' => 'low', 'animation_level' => 'rich', 'font_choice' => 'modern', 'corner_style' => 'soft', 'button_style' => 'solid', 'spacing_density' => 'comfortable'], 'variants' => ['hero' => 'd', 'featured_products' => 'b', 'about' => 'a', 'trust_strip' => 'b'], 'copy' => []],
        'store_retail' => ['label' => 'Modern Retail', 'note' => 'Bright modern e-commerce with clean cards & smooth hover.', 'style' => ['theme_variant' => 'store_botanical', 'brand_color' => '#7a3f2d', 'bg_tone' => 'soft_grey', 'bg_motif' => 'none', 'bg_intensity' => 'low', 'animation_level' => 'subtle', 'font_choice' => 'modern', 'corner_style' => 'round', 'button_style' => 'pill', 'spacing_density' => 'comfortable'], 'variants' => ['hero' => 'd', 'featured_products' => 'a', 'categories' => 'a', 'about' => 'b'], 'copy' => []],
    ];
}
