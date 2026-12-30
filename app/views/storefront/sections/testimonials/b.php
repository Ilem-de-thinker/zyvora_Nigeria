<?php
declare(strict_types=1);

/**
 * Purpose: Testimonials section variant B (centered editorial quotes).
 * Inputs: $section, $testimonials.
 * Outputs: Centered quotes HTML section.
 * Security notes: Escapes all merchant text via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
if (empty($testimonials) && empty($isPreview)) {
    return;
}
$headline = (string) ($section['headline'] ?: 'Kind words');
?>
<section class="sf-section sf-section-alt" data-mp-section="testimonials">
    <div class="sf-container">
        <div class="sf-quotes-center">
            <div>
                <p class="sf-eyebrow">Testimonials</p>
                <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
            </div>
            <?php foreach (($testimonials ?? []) as $quote): ?>
                <blockquote style="margin:0;">
                    <p class="sf-quote-big">&ldquo;<?= $this->esc((string) $quote['quote']) ?>&rdquo;</p>
                    <footer class="sf-quote-author">
                        <strong><?= $this->esc((string) $quote['name']) ?></strong>
                        <?php if (!empty($quote['role'])): ?><span><?= $this->esc((string) $quote['role']) ?></span><?php endif; ?>
                    </footer>
                </blockquote>
            <?php endforeach; ?>
        </div>
    </div>
</section>
