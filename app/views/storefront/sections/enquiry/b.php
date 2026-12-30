<?php
declare(strict_types=1);

/**
 * Purpose: Enquiry section variant B (compact horizontal CTA banner).
 * Inputs: $section, $business, $canonicalUrl.
 * Outputs: Compact enquiry CTA HTML section.
 * Security notes: Escapes all merchant strings via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
$name = (string) ($business['name'] ?? 'Business');
$waLink = make_whatsapp_link((string) ($business['whatsapp_number'] ?? ''), 'Hello ' . $name . ', I would like to discuss a project.');
$headline = trim((string) ($section['headline'] ?? '')) !== '' ? (string) $section['headline'] : 'Ready to get started?';
$text = trim((string) ($section['text'] ?? ''));
$btnLabel = trim((string) ($section['button_label'] ?? '')) !== '' ? (string) $section['button_label'] : 'Send enquiry';
?>
<section id="enquire" class="sf-section sf-section-alt" data-mp-section="enquiry">
    <div class="sf-container">
        <div class="sf-enquiry-compact">
            <div style="max-width:560px;">
                <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
                <?php if ($text !== ''): ?><p class="sf-lead" data-mp-field="text" style="margin-bottom:0;"><?= nl2br($this->esc($text)) ?></p><?php endif; ?>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:0.65rem;">
                <button type="button" class="sf-btn sf-btn-brand js-sf-enquire-open" data-mp-field="button_label" data-service-name="" data-service-url="<?= $this->esc((string) ($canonicalUrl ?? '')) ?>"><?= $this->esc($btnLabel) ?></button>
                <?php if ($waLink !== ''): ?>
                    <a class="sf-btn js-sf-wa-track" href="<?= $this->esc($waLink) ?>" target="_blank" rel="noopener">WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
