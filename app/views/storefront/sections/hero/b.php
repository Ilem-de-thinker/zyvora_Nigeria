<?php
declare(strict_types=1);

/**
 * Purpose: Hero section variant B (full-bleed banner with scrim and focal-point positioning).
 * Inputs: $section, $business, $canonicalUrl.
 * Outputs: Full banner hero HTML block.
 * Security notes: Escapes all merchant text, links, and image paths via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
$slug = (string) ($business['slug'] ?? '');
$name = (string) ($business['name'] ?? 'Page');
$isBiz = (string) ($business['type'] ?? 'store') === 'business';
$headline = (string) ($section['headline'] ?: $business['hero_headline'] ?: $name);
$text = (string) ($section['text'] ?: $business['tagline'] ?: '');
$primaryLabel = (string) ($section['button_label'] ?: ($isBiz ? 'Enquire' : 'Shop all products'));
$primaryLink = (string) ($section['button_link'] ?: ($isBiz ? '' : '/' . $slug . '/products'));
$secondaryLabel = (string) ($section['secondary_label'] ?: 'Chat on WhatsApp');
$waLink = make_whatsapp_link((string) ($business['whatsapp_number'] ?? ''), 'Hello ' . $name . ', I would like to learn more.');
$secondaryLink = (string) ($section['secondary_link'] ?: $waLink);
$image = (string) ($section['image'] ?: $business['cover_path'] ?? '');
$fx = max(0, min(100, (int) ($section['focal_x'] ?? 50)));
$fy = max(0, min(100, (int) ($section['focal_y'] ?? 50)));
?>
<section class="sf-hero-banner" data-mp-section="hero">
    <?php if ($image !== ''): ?>
        <img class="sf-hero-banner-img" data-mp-field="image" src="<?= $this->esc($image) ?>" alt="<?= $this->esc($name) ?>" style="object-position:<?= $fx ?>% <?= $fy ?>%;">
    <?php endif; ?>
    <div class="sf-hero-banner-scrim"></div>
    <div class="sf-container sf-hero-banner-content">
        <?php if (!empty($business['category'])): ?>
            <p class="sf-eyebrow"><?= $this->esc((string) $business['category']) ?></p>
        <?php endif; ?>
        <h1 class="sf-h1" data-mp-field="headline"><?= $this->esc($headline) ?></h1>
        <p class="sf-lead" data-mp-field="text"><?= nl2br($this->esc($text)) ?></p>
        <div class="sf-hero-actions">
            <?php if ($primaryLink !== ''): ?>
                <a class="sf-btn sf-btn-brand" data-mp-field="button_label" href="<?= $this->esc($primaryLink) ?>"><?= $this->esc($primaryLabel) ?></a>
            <?php else: ?>
                <button type="button" class="sf-btn sf-btn-brand js-sf-enquire-open" data-mp-field="button_label" data-service-name="" data-service-url="<?= $this->esc((string) ($canonicalUrl ?? '')) ?>"><?= $this->esc($primaryLabel) ?></button>
            <?php endif; ?>
            <?php if ($secondaryLink !== '' && $secondaryLabel !== ''): ?>
                <a class="sf-btn js-sf-wa-track" data-mp-field="secondary_label" href="<?= $this->esc($secondaryLink) ?>" target="_blank" rel="noopener"><?= $this->esc($secondaryLabel) ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>
