<?php
declare(strict_types=1);

/**
 * Purpose: Portfolio section variant A (classic square/4:3 gallery grid).
 * Inputs: $section, $business, $portfolio.
 * Outputs: Portfolio gallery grid HTML section.
 * Security notes: Escapes all merchant strings via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
if (empty($portfolio) && empty($isPreview)) {
    return;
}
$slug = (string) ($business['slug'] ?? '');
$headline = (string) ($section['headline'] ?: 'Featured portfolio');
$text = (string) ($section['text'] ?? '');
?>
<section class="sf-section sf-section-alt" data-mp-section="portfolio">
    <div class="sf-container">
        <div class="sf-section-head">
            <div>
                <p class="sf-eyebrow">Recent work</p>
                <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
                <?php if ($text !== ''): ?><p class="sf-lead" data-mp-field="text" style="margin-bottom:0;"><?= nl2br($this->esc($text)) ?></p><?php endif; ?>
            </div>
            <a class="sf-btn sf-btn-sm" href="/<?= $this->esc($slug) ?>/portfolio">View gallery</a>
        </div>
        <div class="sf-portfolio-grid">
            <?php foreach (($portfolio ?? []) as $item): ?>
                <?php $metaLine = implode(' · ', array_filter([(string) ($item['category'] ?? ''), (string) ($item['client_name'] ?? ''), (string) ($item['completed_on'] ?? '')])); ?>
                <article class="sf-portfolio-card">
                    <button type="button" class="sf-portfolio-trigger js-sf-lightbox-trigger"
                        data-src="<?= $this->esc((string) $item['image_path']) ?>"
                        data-title="<?= $this->esc((string) $item['title']) ?>"
                        data-note="<?= $this->esc((string) ($item['description'] ?? '')) ?>"
                        data-meta="<?= $this->esc($metaLine) ?>">
                        <img src="<?= $this->esc((string) $item['image_path']) ?>" alt="<?= $this->esc((string) $item['title']) ?>" loading="lazy">
                    </button>
                    <div class="sf-portfolio-body">
                        <?php if ($metaLine !== ''): ?><span class="sf-portfolio-meta"><?= $this->esc($metaLine) ?></span><?php endif; ?>
                        <h3 class="sf-portfolio-title"><?= $this->esc((string) $item['title']) ?></h3>
                        <?php if (!empty($item['description'])): ?><p class="sf-portfolio-note"><?= $this->esc(mb_substr((string) $item['description'], 0, 110)) ?></p><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
