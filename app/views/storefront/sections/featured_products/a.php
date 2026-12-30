<?php
declare(strict_types=1);

/**
 * Purpose: Featured products section variant A (classic 4-column grid).
 * Inputs: $section, $business, $featured, $appUrl.
 * Outputs: Storefront featured products HTML section.
 * Security notes: Escapes all merchant text via $this->esc().
 * Uses: app/views/storefront/product_card.php.
 */
$slug = (string) ($business['slug'] ?? '');
$headline = (string) ($section['headline'] ?: 'Selected pieces');
$text = (string) ($section['text'] ?? '');
?>
<section class="sf-section" data-mp-section="featured_products">
    <div class="sf-container">
        <div class="sf-section-head">
            <div>
                <p class="sf-eyebrow">Featured</p>
                <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
                <?php if ($text !== ''): ?><p class="sf-lead" data-mp-field="text" style="margin-bottom:0;"><?= nl2br($this->esc($text)) ?></p><?php endif; ?>
            </div>
            <a class="sf-nav-link" href="/<?= $this->esc($slug) ?>/products">View all products &rarr;</a>
        </div>
        <?php if (!empty($featured)): ?>
            <div class="sf-grid sf-grid-4">
                <?php foreach ($featured as $product): ?>
                    <?php $this->insert('storefront/product_card', ['product' => $product, 'business' => $business, 'appUrl' => $appUrl ?? '', 'variantCounts' => $variantCounts ?? [], 'variantPreviews' => $variantPreviews ?? []]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color:var(--sf-muted);">Products are being added soon. Reach out on WhatsApp for current availability.</p>
        <?php endif; ?>
    </div>
</section>
