<?php
declare(strict_types=1);

/**
 * Purpose: Categories section variant A (clean chips row).
 * Inputs: $section, $business, $categories.
 * Outputs: HTML categories chip strip.
 * Security notes: Escapes all labels and slugs via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
if (empty($categories) && empty($isPreview)) {
    return;
}
$slug = (string) ($business['slug'] ?? '');
$headline = (string) ($section['headline'] ?: 'Shop by category');
?>
<section class="sf-section sf-section-alt" data-mp-section="categories">
    <div class="sf-container">
        <div class="sf-section-head">
            <div>
                <p class="sf-eyebrow">Collections</p>
                <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
            </div>
        </div>
        <div class="sf-chips">
            <?php foreach (($categories ?? []) as $cat): ?>
                <a class="sf-chip" style="padding:0.7rem 1.3rem;font-weight:600;" href="/<?= $this->esc($slug) ?>/products?category=<?= $this->esc((string) $cat['slug']) ?>">
                    <?= $this->esc((string) $cat['name']) ?>
                </a>
            <?php endforeach; ?>
            <?php if (empty($categories) && !empty($isPreview)): ?>
                <?= editor_prompt_html('Add categories in your dashboard.', true) ?>
            <?php endif; ?>
        </div>
    </div>
</section>
