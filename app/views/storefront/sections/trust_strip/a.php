<?php
declare(strict_types=1);

/**
 * Purpose: Trust strip section variant A (clean horizontal row).
 * Inputs: $section, $business, $isPreview.
 * Outputs: Trust strip HTML section, or editor prompt if empty in preview.
 * Security notes: Escapes all merchant text via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
$delivery = trim((string) (($section['headline'] ?? '') !== '' ? $section['headline'] : ($business['delivery_note'] ?? '')));
$payment = trim((string) (($section['text'] ?? '') !== '' ? $section['text'] : ($business['payment_note'] ?? '')));
if ($delivery === '' && $payment === '') {
    if (!empty($isPreview)) {
        echo '<section class="sf-section sf-section-alt" data-mp-section="trust_strip"><div class="sf-container">' . editor_prompt_html('Add delivery or payment notes in Dashboard → Delivery / Settings.', true) . '</div></section>';
    }
    return;
}
?>
<section class="sf-section sf-section-alt" data-mp-section="trust_strip">
    <div class="sf-container">
        <div style="display:grid;gap:1.5rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
            <?php if ($delivery !== ''): ?>
            <div>
                <strong style="display:block;margin-bottom:0.25rem;">Delivery</strong>
                <p data-mp-field="headline" style="margin:0;color:var(--sf-muted);font-size:0.9rem;"><?= $this->esc($delivery) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($payment !== ''): ?>
            <div>
                <strong style="display:block;margin-bottom:0.25rem;">Payment</strong>
                <p data-mp-field="text" style="margin:0;color:var(--sf-muted);font-size:0.9rem;"><?= nl2br($this->esc($payment)) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
