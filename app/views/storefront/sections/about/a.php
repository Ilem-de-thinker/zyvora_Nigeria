<?php
declare(strict_types=1);

/**
 * Purpose: About section variant A (split story text + image with focal point).
 * Inputs: $section, $business.
 * Outputs: Split about HTML section.
 * Security notes: Escapes all merchant text and image paths via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
$slug = (string) ($business['slug'] ?? '');
$name = (string) ($business['name'] ?? 'Us');
$headline = (string) ($section['headline'] ?: 'About ' . $name);
$text = trim((string) (($section['text'] ?? '') !== '' ? $section['text'] : ($business['about_text'] ?? '')));
$image = (string) ($section['image'] ?: $business['cover_path'] ?? '');
$fx = max(0, min(100, (int) ($section['focal_x'] ?? 50)));
$fy = max(0, min(100, (int) ($section['focal_y'] ?? 50)));
$btnLabel = (string) ($section['button_label'] ?: 'Read more');
$btnLink = (string) ($section['button_link'] ?: '/' . $slug . '/about');
if ($text === '' && $image === '') {
    if (!empty($isPreview)) {
        echo '<section class="sf-section" data-mp-section="about"><div class="sf-container">' . editor_prompt_html('Add your About text in Dashboard → Content.', true) . '</div></section>';
    }
    return;
}
?>
<section class="sf-section" data-mp-section="about">
    <div class="sf-container sf-hero-grid" style="padding-block:0;">
        <div>
            <p class="sf-eyebrow">Our story</p>
            <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
            <p class="sf-lead" data-mp-field="text"><?= nl2br($this->esc($text)) ?></p>
            <a class="sf-btn" data-mp-field="button_label" href="<?= $this->esc($btnLink) ?>"><?= $this->esc($btnLabel) ?></a>
        </div>
        <div class="sf-hero-media">
            <?php if ($image !== ''): ?>
                <img data-mp-field="image" src="<?= $this->esc($image) ?>" alt="<?= $this->esc($headline) ?>" style="object-position:<?= $fx ?>% <?= $fy ?>%;">
            <?php endif; ?>
        </div>
    </div>
</section>
