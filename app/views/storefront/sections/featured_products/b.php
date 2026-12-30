<?php
declare(strict_types=1);

/**
 * Purpose: Featured products section variant B (first product spotlight + side grid).
 * Inputs: $section, $business, $featured, $appUrl.
 * Outputs: Storefront spotlight featured products HTML section.
 * Security notes: Escapes all merchant text via $this->esc().
 * Uses: app/views/storefront/product_card.php.
 */
$slug = (string) ($business['slug'] ?? '');
$headline = (string) ($section['headline'] ?: 'Featured spotlight');
$text = (string) ($section['text'] ?? '');
$items = is_array($featured ?? null) ? array_values($featured) : [];
$lead = $items[0] ?? null;
$rest = array_slice($items, 1, 4);
?>
<section class="sf-section" data-mp-section="featured_products">
    <div class="sf-container">
        <div class="sf-section-head">
            <div>
                <p class="sf-eyebrow">Spotlight</p>
                <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
                <?php if ($text !== ''): ?><p class="sf-lead" data-mp-field="text" style="margin-bottom:0;"><?= nl2br($this->esc($text)) ?></p><?php endif; ?>
            </div>
            <a class="sf-nav-link" href="/<?= $this->esc($slug) ?>/products">View all products &rarr;</a>
        </div>
        <?php if ($lead !== null): ?>
            <div class="sf-spotlight-layout">
                <div class="sf-spotlight-main">
                    <?php $this->insert('storefront/product_card', ['product' => $lead, 'business' => $business, 'appUrl' => $appUrl ?? '', 'variantCounts' => $variantCounts ?? [], 'variantPreviews' => $variantPreviews ?? []]); ?>
                </div>
                <?php if ($rest !== []): ?>
                    <div class="sf-spotlight-side">
                        <?php foreach ($rest as $product): ?>
                            <?php $this->insert('storefront/product_card', ['product' => $product, 'business' => $business, 'appUrl' => $appUrl ?? '', 'variantCounts' => $variantCounts ?? [], 'variantPreviews' => $variantPreviews ?? []]); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p style="color:var(--sf-muted);">Products are being added soon. Reach out on WhatsApp for current availability.</p>
        <?php endif; ?>
    </div>
</section>
