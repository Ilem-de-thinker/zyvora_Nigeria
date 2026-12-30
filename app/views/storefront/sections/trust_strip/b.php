<?php
declare(strict_types=1);

/**
 * Purpose: Trust strip section variant B (bordered cards grid).
 * Inputs: $section, $business, $isPreview.
 * Outputs: Trust strip cards HTML section, or editor prompt if empty in preview.
 * Security notes: Escapes all merchant text via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
$delivery = trim((string) (($section['headline'] ?? '') !== '' ? $section['headline'] : ($business['delivery_note'] ?? '')));
$payment = trim((string) (($section['text'] ?? '') !== '' ? $section['text'] : ($business['payment_note'] ?? '')));
if ($delivery === '' && $payment === '') {
    if (!empty($isPreview)) {
        echo '<section class="sf-section" data-mp-section="trust_strip"><div class="sf-container">' . editor_prompt_html('Add delivery or payment notes in Dashboard → Delivery / Settings.', true) . '</div></section>';
    }
    return;
}
?>
<section class="sf-section" data-mp-section="trust_strip">
    <div class="sf-container">
        <div class="sf-trust">
            <?php if ($delivery !== ''): ?>
            <div class="sf-trust-item">
                <strong>Delivery</strong>
                <p data-mp-field="headline"><?= $this->esc($delivery) ?></p>
            </div>
            <?php endif; ?>
            <?php if ($payment !== ''): ?>
            <div class="sf-trust-item">
                <strong>Payment</strong>
                <p data-mp-field="text"><?= nl2br($this->esc($payment)) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
