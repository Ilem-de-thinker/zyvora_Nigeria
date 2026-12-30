<?php
declare(strict_types=1);

/**
 * Purpose: Categories section variant B (clean bordered cards grid).
 * Inputs: $section, $business, $categories.
 * Outputs: HTML categories cards section.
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
        <div class="sf-cat-grid">
            <?php foreach (($categories ?? []) as $cat): ?>
                <a class="sf-cat-card" href="/<?= $this->esc($slug) ?>/products?category=<?= $this->esc((string) $cat['slug']) ?>">
                    <span><?= $this->esc((string) $cat['name']) ?></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            <?php endforeach; ?>
            <?php if (empty($categories)): ?>
                <div class="sf-cat-card" style="color:var(--sf-muted);">Add categories in dashboard</div>
            <?php endif; ?>
        </div>
    </div>
</section>
