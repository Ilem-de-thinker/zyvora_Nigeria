<?php
declare(strict_types=1);

/**
 * Purpose: About section variant B (centered editorial note).
 * Inputs: $section, $business.
 * Outputs: Centered about HTML section.
 * Security notes: Escapes all merchant text via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
$slug = (string) ($business['slug'] ?? '');
$name = (string) ($business['name'] ?? 'Us');
$headline = (string) ($section['headline'] ?: 'About ' . $name);
$text = trim((string) (($section['text'] ?? '') !== '' ? $section['text'] : ($business['about_text'] ?? '')));
$btnLabel = (string) ($section['button_label'] ?: 'Read more');
$btnLink = (string) ($section['button_link'] ?: '/' . $slug . '/about');
if ($text === '') {
    if (!empty($isPreview)) {
        echo '<section class="sf-section" data-mp-section="about"><div class="sf-container">' . editor_prompt_html('Add your About text in Dashboard → Content.', true) . '</div></section>';
    }
    return;
}
?>
<section class="sf-section" data-mp-section="about">
    <div class="sf-container sf-about-center">
        <p class="sf-eyebrow">Our story</p>
        <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
        <p class="sf-lead" data-mp-field="text"><?= nl2br($this->esc($text)) ?></p>
        <a class="sf-btn" data-mp-field="button_label" href="<?= $this->esc($btnLink) ?>"><?= $this->esc($btnLabel) ?></a>
    </div>
</section>
