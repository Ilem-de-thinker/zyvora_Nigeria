<?php
declare(strict_types=1);

/**
 * Purpose: Style tab panel for the Page editor with real mini theme previews, independent Light/Dark mode,
 *          and exact merchant accent colour controls (never reset when switching themes).
 * Inputs: $draft (array), $presets (array), $business (array), $previewItems (array).
 * Outputs: HTML theme preview cards, Light/Dark toggle, and colour controls.
 * Security notes: Escapes all labels, merchant names, product titles, attributes, and colour values.
 */

$style = is_array($draft['style'] ?? null) ? $draft['style'] : [];
$themeVariant = (string) ($style['theme_variant'] ?? 'store_editorial');
$brandColor = strtolower((string) ($style['brand_color'] ?? '#1f2933'));
if (preg_match('/^#[0-9a-f]{6}$/', $brandColor) !== 1) { $brandColor = '#1f2933'; }
$onAccent = pick_readable_text_color($brandColor);
$colorMode = (string) ($style['color_mode'] ?? (in_array($themeVariant, ['noir', 'store_motion', 'biz_kinetic'], true) ? 'dark' : 'light'));
$bgTone = (string) ($style['bg_tone'] ?? 'warm');
$fontChoice = (string) ($style['font_choice'] ?? 'editorial');
$cornerStyle = (string) ($style['corner_style'] ?? 'soft');
$buttonStyle = (string) ($style['button_style'] ?? 'solid');
$spacingDensity = (string) ($style['spacing_density'] ?? 'comfortable');
$swatches = ['#1d4ed8', '#facc15', '#141414', '#1f2933', '#7c3a25', '#1b4332', '#4a2545', '#b91c1c', '#0f766e', '#3e2723'];

$pageType = ($draft['type'] ?? 'store') === 'business' ? 'business' : 'store';
$bizName = trim((string) ($business['name'] ?? 'Your Store'));
$items = is_array($previewItems ?? null) ? array_slice($previewItems, 0, 2) : [];
$item1Title = trim((string) ($items[0]['name'] ?? $items[0]['title'] ?? 'Signature Piece'));
$item2Title = trim((string) ($items[1]['name'] ?? $items[1]['title'] ?? 'Everyday Classic'));
$item1Price = isset($items[0]['price_kobo']) ? format_naira((int) $items[0]['price_kobo']) : '₦45,000';
$item2Price = isset($items[1]['price_kobo']) ? format_naira((int) $items[1]['price_kobo']) : '₦32,500';

$storeThemes = [
    ['store_editorial',   'Editorial',     'Magazine cover · Fraunces + Source Sans 3', 'is-ed'],
    ['store_luxe',        'Luxe',          'Full-screen cinema · Cormorant + Jost',     'is-luxe'],
    ['store_bold_street', 'Bold Street',   'Poster drop grid · Anton + Space Grotesk',  'is-bold'],
    ['store_minimal',     'Clean Minimal', 'Catalog-first · Inter Tight',               'is-min'],
    ['store_artisan',     'Warm Artisan',  'Arch split & story · Lora + Nunito Sans',   'is-art'],
    ['store_tech',        'Tech',          'Bento spec showcase · Space + IBM Plex',    'is-tech'],
];
$bizThemes = [
    ['biz_consultancy', 'Consultancy',     'Briefing split · Libre Baskerville', 'is-cons'],
    ['biz_creative',    'Creative Studio', 'Manifesto mosaic · Syne + Manrope',  'is-creat'],
    ['biz_wellness',    'Wellness',        'Arch sanctuary · Newsreader + Mulish','is-well'],
    ['biz_local_pro',   'Local Pro',       'Call + quote hero · Barlow Condensed','is-local'],
];
$activeThemeList = $pageType === 'business' ? $bizThemes : $storeThemes;
$legacyThemeLabels = [
    'store_swiss' => 'Swiss Commerce',
    'store_motion' => 'Kinetic Flagship',
    'store_botanical' => 'Modern Retail',
    'biz_executive' => 'Executive Corporate',
    'biz_atelier' => 'Editorial Practice',
    'biz_kinetic' => 'Kinetic Studio',
    'biz_modern' => 'Clean Service Pro',
    'editorial' => 'Classic Editorial',
    'noir' => 'Atelier Noir',
    'swiss' => 'Swiss Grid',
    'horizon' => 'Soft Horizon',
];

$isDark = $colorMode === 'dark';
$miniBg = $isDark ? '#11100e' : ($bgTone === 'light' ? '#ffffff' : ($bgTone === 'soft_grey' ? '#f2f4f7' : '#f7f4ee'));
$miniSurface = $isDark ? '#1a1815' : '#ffffff';
$miniAlt = $isDark ? '#26231e' : '#eae5db';
$miniInk = $isDark ? '#f4f0e8' : '#141414';
$miniBorder = $isDark ? '#3a352e' : '#d6d0c4';
$miniAccentText = ensure_readable_text_accent($brandColor, $miniBg, 4.5);

$tones = [
    ['warm', 'Warm ivory', '#f7f4ec'],
    ['light', 'Crisp light', '#ffffff'],
    ['soft_grey', 'Soft grey', '#f1f2f4'],
];
$fonts = [
    ['editorial', 'Editorial', 'Newsreader + Jakarta Sans'],
    ['classic', 'Classic', 'Lora + Jakarta Sans'],
    ['modern', 'Modern', 'Plus Jakarta Sans'],
    ['minimal', 'Minimal', 'Manrope'],
];
$corners = [
    ['sharp', 'Sharp'],
    ['soft', 'Soft'],
    ['round', 'Round'],
];
$buttons = [
    ['solid', 'Solid'],
    ['outline', 'Outline'],
    ['pill', 'Pill'],
];
$spacings = [
    ['compact', 'Compact'],
    ['comfortable', 'Comfy'],
    ['airy', 'Airy'],
];
?>
<div class="d-grid gap-4">
    <!-- 1. Independent Light / Dark Mode -->
    <div>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label small fw-semibold mb-0">Appearance mode</label>
            <span class="small text-muted">Kept on theme switch</span>
        </div>
        <div class="mp-pe-opt-grid mp-pe-opt-grid-2">
            <button type="button"
                    class="mp-pe-opt-btn js-pe-style-btn<?= $colorMode === 'light' ? ' is-active' : '' ?>"
                    data-style-key="color_mode"
                    data-style-value="light"
                    aria-pressed="<?= $colorMode === 'light' ? 'true' : 'false' ?>">
                <span class="d-inline-flex align-items-center gap-1"><i class="bi bi-sun" aria-hidden="true"></i>Light</span>
                <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
            </button>
            <button type="button"
                    class="mp-pe-opt-btn js-pe-style-btn<?= $colorMode === 'dark' ? ' is-active' : '' ?>"
                    data-style-key="color_mode"
                    data-style-value="dark"
                    aria-pressed="<?= $colorMode === 'dark' ? 'true' : 'false' ?>">
                <span class="d-inline-flex align-items-center gap-1"><i class="bi bi-moon" aria-hidden="true"></i>Dark</span>
                <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <!-- 2. Exact Merchant Accent Colour -->
    <div>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label small fw-semibold mb-0">Accent colour (buttons)</label>
            <span id="pe-active-color-code" class="small text-muted font-monospace"><?= $this->esc(strtoupper($brandColor)) ?></span>
        </div>
        <div class="d-flex flex-wrap gap-2 mb-2">
            <?php foreach ($swatches as $hex): ?>
                <?php $swActive = $brandColor === $hex; ?>
                <button type="button"
                        class="mp-pe-swatch js-pe-swatch<?= $swActive ? ' is-active' : '' ?>"
                        data-color="<?= $this->esc($hex) ?>"
                        style="background:<?= $this->esc($hex) ?>;"
                        aria-label="Choose colour <?= $this->esc($hex) ?>"
                        aria-pressed="<?= $swActive ? 'true' : 'false' ?>">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="d-flex align-items-center gap-2">
            <input type="color" id="pe-brand-color" class="form-control form-control-color" value="<?= $this->esc($brandColor) ?>" aria-label="Custom accent colour">
            <input type="text" id="pe-brand-hex" class="form-control form-control-sm" value="<?= $this->esc($brandColor) ?>" maxlength="7" aria-label="Accent hex code">
        </div>
        <div id="pe-contrast-note" class="small mt-1 text-muted">Buttons always keep your exact colour; text shades adjust automatically for readability.</div>
    </div>

    <hr class="my-0">

    <!-- 3. Real Mini Theme Previews (6 Product or 4 Service Designs) -->
    <div>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label small fw-semibold mb-0"><?= $pageType === 'business' ? 'Business site design' : 'Storefront design' ?></label>
            <span class="small text-muted"><?= count($activeThemeList) ?> designs</span>
        </div>
        <?php if (isset($legacyThemeLabels[$themeVariant])): ?>
            <div class="small text-muted mb-2 p-2 rounded border bg-light">
                Current saved look: <strong><?= $this->esc($legacyThemeLabels[$themeVariant]) ?></strong> (kept until you switch and publish).
            </div>
        <?php endif; ?>
        <div class="d-grid gap-3">
            <?php foreach ($activeThemeList as [$val, $lbl, $sub, $cls]): ?>
                <?php $act = $themeVariant === $val; ?>
                <button type="button"
                        class="mp-theme-card js-pe-style-btn js-pe-theme-card<?= $act ? ' is-active' : '' ?>"
                        data-style-key="theme_variant"
                        data-style-value="<?= $this->esc($val) ?>"
                        aria-pressed="<?= $act ? 'true' : 'false' ?>">
                    <div class="mp-theme-mini js-pe-mini <?= $this->esc($cls) ?>"
                         style="--mini-bg:<?= $this->esc($miniBg) ?>;--mini-surface:<?= $this->esc($miniSurface) ?>;--mini-alt:<?= $this->esc($miniAlt) ?>;--mini-ink:<?= $this->esc($miniInk) ?>;--mini-border:<?= $this->esc($miniBorder) ?>;--mini-accent:<?= $this->esc($brandColor) ?>;--mini-on-accent:<?= $this->esc($onAccent) ?>;--mini-accent-text:<?= $this->esc($miniAccentText) ?>;">
                        <?php if ($val === 'store_editorial'): ?>
                            <div class="mp-mini-center-head"><span class="mp-theme-mini-name"><?= $this->esc($bizName) ?></span></div>
                            <div class="mp-mini-ed-cover">
                                <div class="mp-mini-ed-card">
                                    <span class="mp-theme-mini-item-t"><?= $this->esc($item1Title) ?></span>
                                    <span class="mp-theme-mini-btn">Read &amp; Shop</span>
                                </div>
                            </div>
                        <?php elseif ($val === 'store_luxe'): ?>
                            <div class="mp-mini-luxe-stage">
                                <span class="mp-theme-mini-name" style="color:#fff;letter-spacing:0.1em;"><?= $this->esc($bizName) ?></span>
                                <span class="mp-theme-mini-btn">Discover</span>
                            </div>
                        <?php elseif ($val === 'store_bold_street'): ?>
                            <div class="mp-theme-mini-ticker">NEW DROP · LIMITED STOCK</div>
                            <div class="mp-theme-mini-name"><?= $this->esc($bizName) ?></div>
                            <div class="mp-theme-mini-bold-grid">
                                <div class="mp-theme-mini-bold-card"><div class="mp-theme-mini-bold-thumb"></div><span class="mp-theme-mini-item-p"><?= $this->esc($item1Price) ?></span></div>
                                <div class="mp-theme-mini-bold-card"><div class="mp-theme-mini-bold-thumb"></div><span class="mp-theme-mini-item-p"><?= $this->esc($item2Price) ?></span></div>
                            </div>
                        <?php elseif ($val === 'store_minimal'): ?>
                            <div class="mp-theme-mini-head"><span class="mp-theme-mini-name"><?= $this->esc($bizName) ?></span><span class="mp-mini-pill-tag">All</span></div>
                            <div class="mp-mini-min-grid">
                                <div class="mp-mini-min-box"></div><div class="mp-mini-min-box"></div><div class="mp-mini-min-box"></div>
                            </div>
                            <span class="mp-theme-mini-item-t"><?= $this->esc($item1Title) ?> · <?= $this->esc($item1Price) ?></span>
                        <?php elseif ($val === 'store_artisan'): ?>
                            <div class="mp-mini-art-split">
                                <div class="d-grid gap-1" style="min-width:0;">
                                    <span class="mp-theme-mini-name"><?= $this->esc($bizName) ?></span>
                                    <span class="mp-theme-mini-btn" style="border-radius:999px;">Explore</span>
                                </div>
                                <div class="mp-mini-arch"></div>
                            </div>
                        <?php elseif ($val === 'store_tech'): ?>
                            <div class="mp-mini-bento">
                                <div class="mp-mini-bento-main">
                                    <span class="mp-theme-mini-name"><?= $this->esc($bizName) ?></span>
                                    <span class="mp-theme-mini-item-p"><?= $this->esc($item1Price) ?></span>
                                </div>
                                <div class="mp-mini-bento-side"><span>01</span><span>02</span></div>
                            </div>
                        <?php elseif ($val === 'biz_consultancy'): ?>
                            <div class="mp-mini-art-split">
                                <div class="d-grid gap-1" style="min-width:0;">
                                    <span class="mp-theme-mini-name"><?= $this->esc($bizName) ?></span>
                                    <span class="mp-theme-mini-btn">Book consult</span>
                                </div>
                                <div class="mp-mini-cons-box"></div>
                            </div>
                        <?php elseif ($val === 'biz_creative'): ?>
                            <span class="mp-theme-mini-name"><?= $this->esc($bizName) ?></span>
                            <div class="mp-mini-creat-mosaic">
                                <div class="mp-mini-creat-a"></div>
                                <div class="mp-mini-creat-b"></div>
                            </div>
                        <?php elseif ($val === 'biz_wellness'): ?>
                            <div class="mp-mini-well-wrap">
                                <span class="mp-theme-mini-name"><?= $this->esc($bizName) ?></span>
                                <div class="mp-mini-oval"></div>
                                <span class="mp-theme-mini-btn" style="border-radius:999px;">Reserve</span>
                            </div>
                        <?php else: ?>
                            <div class="mp-mini-local-split">
                                <div class="d-grid gap-1" style="min-width:0;">
                                    <span class="mp-theme-mini-name"><?= $this->esc($bizName) ?></span>
                                    <span class="mp-theme-mini-btn">Call / WA</span>
                                </div>
                                <div class="mp-mini-quote-card">Quote form</div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="mp-theme-card-meta">
                        <div class="min-w-0">
                            <div class="mp-theme-card-title"><?= $this->esc($lbl) ?></div>
                            <div class="mp-theme-card-sub"><?= $this->esc($sub) ?></div>
                        </div>
                        <i class="bi bi-check-circle-fill mp-pe-opt-check" aria-hidden="true"></i>
                    </div>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <hr class="my-0">

    <div>
        <label class="form-label small fw-semibold">Light-mode canvas tone</label>
        <div class="mp-pe-opt-grid">
            <?php foreach ($tones as [$val, $lbl, $hex]): ?>
                <?php $act = $bgTone === $val; ?>
                <button type="button" class="mp-pe-opt-btn js-pe-style-btn<?= $act ? ' is-active' : '' ?>" data-style-key="bg_tone" data-style-value="<?= $this->esc($val) ?>" aria-pressed="<?= $act ? 'true' : 'false' ?>">
                    <span class="d-inline-flex align-items-center gap-1 text-truncate">
                        <span class="mp-pe-tone-dot" style="background:<?= $this->esc($hex) ?>;"></span>
                        <span class="text-truncate"><?= $this->esc($lbl) ?></span>
                    </span>
                    <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <label class="form-label small fw-semibold">Font pairing (self-hosted)</label>
        <div class="mp-pe-opt-grid mp-pe-opt-grid-2">
            <?php foreach ($fonts as [$val, $lbl, $sub]): ?>
                <?php $act = $fontChoice === $val; ?>
                <button type="button" class="mp-pe-opt-btn js-pe-style-btn<?= $act ? ' is-active' : '' ?>" data-style-key="font_choice" data-style-value="<?= $this->esc($val) ?>" aria-pressed="<?= $act ? 'true' : 'false' ?>">
                    <span class="min-w-0">
                        <span class="d-block text-truncate"><?= $this->esc($lbl) ?></span>
                        <span class="d-block text-muted text-truncate" style="font-size:0.68rem;font-weight:400;"><?= $this->esc($sub) ?></span>
                    </span>
                    <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <label class="form-label small fw-semibold">Corners</label>
        <div class="mp-pe-opt-grid">
            <?php foreach ($corners as [$val, $lbl]): ?>
                <?php $act = $cornerStyle === $val; ?>
                <button type="button" class="mp-pe-opt-btn js-pe-style-btn<?= $act ? ' is-active' : '' ?>" data-style-key="corner_style" data-style-value="<?= $this->esc($val) ?>" aria-pressed="<?= $act ? 'true' : 'false' ?>">
                    <span><?= $this->esc($lbl) ?></span>
                    <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <label class="form-label small fw-semibold">Buttons</label>
        <div class="mp-pe-opt-grid">
            <?php foreach ($buttons as [$val, $lbl]): ?>
                <?php $act = $buttonStyle === $val; ?>
                <button type="button" class="mp-pe-opt-btn js-pe-style-btn<?= $act ? ' is-active' : '' ?>" data-style-key="button_style" data-style-value="<?= $this->esc($val) ?>" aria-pressed="<?= $act ? 'true' : 'false' ?>">
                    <span><?= $this->esc($lbl) ?></span>
                    <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <label class="form-label small fw-semibold">Spacing density</label>
        <div class="mp-pe-opt-grid">
            <?php foreach ($spacings as [$val, $lbl]): ?>
                <?php $act = $spacingDensity === $val; ?>
                <button type="button" class="mp-pe-opt-btn js-pe-style-btn<?= $act ? ' is-active' : '' ?>" data-style-key="spacing_density" data-style-value="<?= $this->esc($val) ?>" aria-pressed="<?= $act ? 'true' : 'false' ?>">
                    <span><?= $this->esc($lbl) ?></span>
                    <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <label class="form-label small fw-semibold">Background motif</label>
        <?php $bgMotif = (string) ($style['bg_motif'] ?? 'shapes'); ?>
        <div class="mp-pe-opt-grid mp-pe-opt-grid-2">
            <?php foreach ([['shapes', 'Soft shapes'], ['grain', 'Paper grain'], ['lines', 'Arch. lines'], ['dots', 'Fine dots'], ['marquee', 'Marquee'], ['none', 'None']] as [$val, $lbl]): ?>
                <?php $act = $bgMotif === $val; ?>
                <button type="button" class="mp-pe-opt-btn js-pe-style-btn<?= $act ? ' is-active' : '' ?>" data-style-key="bg_motif" data-style-value="<?= $this->esc($val) ?>" aria-pressed="<?= $act ? 'true' : 'false' ?>">
                    <span><?= $this->esc($lbl) ?></span>
                    <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <label class="form-label small fw-semibold">Motif intensity</label>
        <?php $bgIntensity = (string) ($style['bg_intensity'] ?? 'medium'); ?>
        <div class="mp-pe-opt-grid">
            <?php foreach ([['low', 'Low'], ['medium', 'Medium'], ['high', 'High']] as [$val, $lbl]): ?>
                <?php $act = $bgIntensity === $val; ?>
                <button type="button" class="mp-pe-opt-btn js-pe-style-btn<?= $act ? ' is-active' : '' ?>" data-style-key="bg_intensity" data-style-value="<?= $this->esc($val) ?>" aria-pressed="<?= $act ? 'true' : 'false' ?>">
                    <span><?= $this->esc($lbl) ?></span>
                    <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div>
        <label class="form-label small fw-semibold">Motion level</label>
        <?php $animLevel = (string) ($style['animation_level'] ?? 'subtle'); ?>
        <div class="mp-pe-opt-grid">
            <?php foreach ([['off', 'Off'], ['subtle', 'Subtle'], ['rich', 'Rich']] as [$val, $lbl]): ?>
                <?php $act = $animLevel === $val; ?>
                <button type="button" class="mp-pe-opt-btn js-pe-style-btn<?= $act ? ' is-active' : '' ?>" data-style-key="animation_level" data-style-value="<?= $this->esc($val) ?>" aria-pressed="<?= $act ? 'true' : 'false' ?>">
                    <span><?= $this->esc($lbl) ?></span>
                    <i class="bi bi-check-lg mp-pe-opt-check" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>
