<?php
declare(strict_types=1);

/**
 * Purpose: Hero section variant D (editorial multi-slide showcase carousel with keyboard, touch swipe, and fallback slides).
 * Inputs: $section, $business, $featured, $portfolio, $canonicalUrl.
 * Outputs: Full-bleed carousel showcase HTML block.
 * Security notes: Escapes all slide text, focal points, URLs, and image paths via $this->esc() / make_whatsapp_link().
 * Uses: public/assets/css/storefront.css, public/assets/js/storefront.js.
 */

$slug = (string) ($business['slug'] ?? '');
$name = (string) ($business['name'] ?? 'Page');
$isBiz = (string) ($business['type'] ?? 'store') === 'business';
$waLink = make_whatsapp_link((string) ($business['whatsapp_number'] ?? ''), 'Hello ' . $name . ', I would like to learn more.');
$defaultCtaLabel = (string) ($section['button_label'] ?: ($isBiz ? 'Enquire now' : 'Shop collection'));
$defaultCtaLink = (string) ($section['button_link'] ?: ($isBiz ? '' : '/' . $slug . '/products'));

$slides = is_array($section['slides'] ?? null) ? array_values($section['slides']) : [];
if ($slides === []) {
    // Auto-compose initial slides from merchant hero + featured items so carousel works immediately.
    $slides[] = [
        'eyebrow' => (string) ($business['category'] ?: 'Featured edition'),
        'headline' => (string) ($section['headline'] ?: $business['hero_headline'] ?: $name),
        'text' => (string) ($section['text'] ?: $business['tagline'] ?: ''),
        'button_label' => $defaultCtaLabel,
        'button_link' => $defaultCtaLink,
        'image' => (string) ($section['image'] ?: $business['cover_path'] ?? ''),
        'focal_x' => (int) ($section['focal_x'] ?? 50),
        'focal_y' => (int) ($section['focal_y'] ?? 50),
    ];

    $extraItems = $isBiz ? ($portfolio ?? []) : ($featured ?? []);
    foreach (array_slice(is_array($extraItems) ? $extraItems : [], 0, 2) as $item) {
        $img = (string) ($item['image_path'] ?? '');
        if ($img === '') {
            continue;
        }
        $slides[] = [
            'eyebrow' => $isBiz ? (string) ($item['category'] ?: 'Selected work') : (string) ($item['category_name'] ?: 'Spotlight'),
            'headline' => (string) ($item['name'] ?? $item['title'] ?? $name),
            'text' => mb_substr(trim((string) ($item['description'] ?? '')), 0, 140),
            'button_label' => $isBiz ? 'View portfolio' : 'View product',
            'button_link' => $isBiz ? '/' . $slug . '/portfolio' : '/' . $slug . '/product/' . (string) ($item['slug'] ?? ''),
            'image' => $img,
            'focal_x' => 50,
            'focal_y' => 50,
        ];
    }
}

$slides = array_slice($slides, 0, 5);
$totalSlides = count($slides);
?>
<section class="sf-carousel js-sf-carousel" data-mp-section="hero" aria-roledescription="carousel" aria-label="Featured showcase">
    <div class="sf-carousel-stage">
        <?php foreach ($slides as $idx => $slide): ?>
            <?php
            $sImg = (string) ($slide['image'] ?: ($business['cover_path'] ?? ''));
            $sFx = max(0, min(100, (int) ($slide['focal_x'] ?? 50)));
            $sFy = max(0, min(100, (int) ($slide['focal_y'] ?? 50)));
            $sEyebrow = (string) ($slide['eyebrow'] ?? '');
            $sHead = (string) ($slide['headline'] ?: $name);
            $sText = (string) ($slide['text'] ?? '');
            $sBtnLabel = (string) ($slide['button_label'] ?: $defaultCtaLabel);
            $sBtnLink = (string) ($slide['button_link'] ?: $defaultCtaLink);
            $isActive = $idx === 0;
            ?>
            <div class="sf-carousel-slide js-sf-slide<?= $isActive ? ' is-active' : '' ?>" aria-hidden="<?= $isActive ? 'false' : 'true' ?>">
                <?php if ($sImg !== ''): ?>
                    <img class="sf-carousel-img" <?= $idx === 0 ? 'data-mp-field="image"' : '' ?> src="<?= $this->esc($sImg) ?>" alt="<?= $this->esc($sHead) ?>" style="object-position:<?= $sFx ?>% <?= $sFy ?>%;"<?= $idx > 0 ? ' loading="lazy"' : '' ?>>
                <?php endif; ?>
                <div class="sf-carousel-scrim"></div>
                <div class="sf-container sf-carousel-inner">
                    <div class="sf-carousel-copy">
                        <?php if ($sEyebrow !== ''): ?>
                            <p class="sf-carousel-eyebrow"><?= $this->esc($sEyebrow) ?></p>
                        <?php endif; ?>
                        <?php if ($idx === 0): ?>
                            <h1 class="sf-carousel-title" data-mp-field="headline"><?= $this->esc($sHead) ?></h1>
                        <?php else: ?>
                            <h2 class="sf-carousel-title"><?= $this->esc($sHead) ?></h2>
                        <?php endif; ?>
                        <?php if ($sText !== ''): ?>
                            <p class="sf-carousel-text" <?= $idx === 0 ? 'data-mp-field="text"' : '' ?>><?= nl2br($this->esc($sText)) ?></p>
                        <?php endif; ?>
                        <div class="sf-hero-actions">
                            <?php if ($sBtnLink !== ''): ?>
                                <a class="sf-btn sf-btn-brand sf-btn-lg" <?= $idx === 0 ? 'data-mp-field="button_label"' : '' ?> href="<?= $this->esc($sBtnLink) ?>"><?= $this->esc($sBtnLabel) ?></a>
                            <?php else: ?>
                                <button type="button" class="sf-btn sf-btn-brand sf-btn-lg js-sf-enquire-open" <?= $idx === 0 ? 'data-mp-field="button_label"' : '' ?> data-service-name="" data-service-url="<?= $this->esc((string) ($canonicalUrl ?? '')) ?>"><?= $this->esc($sBtnLabel) ?></button>
                            <?php endif; ?>
                            <?php if ($waLink !== ''): ?>
                                <a class="sf-btn sf-btn-lg sf-btn-outline-light js-sf-wa-track" href="<?= $this->esc($waLink) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i>WhatsApp</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalSlides > 1): ?>
        <div class="sf-carousel-chrome">
            <div class="sf-container sf-carousel-chrome-row">
                <div class="sf-carousel-dots" role="tablist" aria-label="Choose slide">
                    <?php foreach ($slides as $idx => $slide): ?>
                        <button type="button" class="sf-carousel-dot js-sf-carousel-dot<?= $idx === 0 ? ' is-active' : '' ?>" data-slide-idx="<?= $idx ?>" aria-label="Slide <?= $idx + 1 ?> of <?= $totalSlides ?>" aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>"></button>
                    <?php endforeach; ?>
                </div>
                <div class="sf-carousel-controls">
                    <span class="sf-carousel-count js-sf-carousel-count">01 / <?= str_pad((string) $totalSlides, 2, '0', STR_PAD_LEFT) ?></span>
                    <button type="button" class="sf-carousel-arrow js-sf-carousel-prev" aria-label="Previous slide"><i class="bi bi-arrow-left" aria-hidden="true"></i></button>
                    <button type="button" class="sf-carousel-arrow js-sf-carousel-next" aria-label="Next slide"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
