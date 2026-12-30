<?php
declare(strict_types=1);

/**
 * Purpose: Testimonials section variant A (card grid).
 * Inputs: $section, $testimonials.
 * Outputs: Client testimonials grid HTML section.
 * Security notes: Escapes all merchant text via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
if (empty($testimonials) && empty($isPreview)) {
    return;
}
$headline = (string) ($section['headline'] ?: 'Client testimonials');
?>
<section class="sf-section sf-section-alt" data-mp-section="testimonials">
    <div class="sf-container">
        <div class="sf-section-head">
            <div>
                <p class="sf-eyebrow">Kind words</p>
                <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
            </div>
        </div>
        <div class="sf-testimonials-grid">
            <?php foreach (($testimonials ?? []) as $quote): ?>
                <blockquote class="sf-quote-card" style="margin:0;">
                    <p class="sf-quote-text">&ldquo;<?= $this->esc((string) $quote['quote']) ?>&rdquo;</p>
                    <footer class="sf-quote-author">
                        <strong><?= $this->esc((string) $quote['name']) ?></strong>
                        <?php if (!empty($quote['role'])): ?><span><?= $this->esc((string) $quote['role']) ?></span><?php endif; ?>
                    </footer>
                </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>
