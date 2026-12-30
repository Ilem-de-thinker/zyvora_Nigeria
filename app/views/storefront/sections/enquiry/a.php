<?php
declare(strict_types=1);

/**
 * Purpose: Enquiry section variant A (inline form + WhatsApp alternative).
 * Inputs: $section, $business, $csrfToken, $canonicalUrl, $errors, $old, $flashes, $lastWaUrl.
 * Outputs: Full inline enquiry form HTML section.
 * Security notes: Includes CSRF token, honeypot, and escapes all values via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
$slug = (string) ($business['slug'] ?? '');
$name = (string) ($business['name'] ?? 'Business');
$waLink = make_whatsapp_link((string) ($business['whatsapp_number'] ?? ''), 'Hello ' . $name . ', I would like to discuss a project.');
$headline = trim((string) ($section['headline'] ?? '')) !== '' ? (string) $section['headline'] : 'Send an enquiry';
$text = trim((string) ($section['text'] ?? ''));
$btnLabel = trim((string) ($section['button_label'] ?? '')) !== '' ? (string) $section['button_label'] : 'Send enquiry';
?>
<section id="enquire" class="sf-section sf-section-alt" data-mp-section="enquiry">
    <div class="sf-container sf-contact-grid">
        <div>
            <p class="sf-eyebrow">Start a conversation</p>
            <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
            <?php if ($text !== ''): ?><p class="sf-lead" data-mp-field="text"><?= nl2br($this->esc($text)) ?></p><?php endif; ?>
            <?php if ($waLink !== ''): ?>
                <a class="sf-btn js-sf-wa-track" href="<?= $this->esc($waLink) ?>" target="_blank" rel="noopener">Chat on WhatsApp instead</a>
            <?php endif; ?>
        </div>
        <div class="sf-enquiry-panel">
            <?php foreach (($flashes ?? []) as $flash): ?>
                <div class="sf-alert <?= ($flash['type'] ?? '') === 'error' ? 'sf-alert-error' : 'sf-alert-success' ?>">
                    <?= $this->esc((string) ($flash['message'] ?? '')) ?>
                </div>
            <?php endforeach; ?>
            <?php if (!empty($lastWaUrl)): ?>
                <div style="margin-bottom:1rem;">
                    <a class="sf-btn sf-btn-brand js-sf-wa-track" href="<?= $this->esc((string) $lastWaUrl) ?>" target="_blank" rel="noopener">Continue on WhatsApp</a>
                </div>
            <?php endif; ?>
            <form method="post" action="/<?= $this->esc($slug) ?>/contact" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
                <input type="hidden" name="return_to" value="home">
                <input type="hidden" name="page_url" value="<?= $this->esc((string) ($canonicalUrl ?? '')) ?>">
                <div class="sf-hp" aria-hidden="true">
                    <label for="biz-home-website">Website</label>
                    <input id="biz-home-website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>
                <div class="sf-field">
                    <label for="biz-home-name">Your name</label>
                    <input id="biz-home-name" name="customer_name" class="sf-input" type="text" required value="<?= $this->esc((string) ($old['name'] ?? '')) ?>">
                    <?php if (!empty($errors['customer_name'])): ?><span class="sf-error"><?= $this->esc((string) $errors['customer_name']) ?></span><?php endif; ?>
                </div>
                <div class="sf-field">
                    <label for="biz-home-phone">Phone / WhatsApp number</label>
                    <input id="biz-home-phone" name="phone" class="sf-input" type="tel" required value="<?= $this->esc((string) ($old['phone'] ?? '')) ?>" placeholder="0803 000 0000">
                    <?php if (!empty($errors['phone'])): ?><span class="sf-error"><?= $this->esc((string) $errors['phone']) ?></span><?php endif; ?>
                </div>
                <div class="sf-field">
                    <label for="biz-home-message">Message</label>
                    <textarea id="biz-home-message" name="message" class="sf-textarea" rows="3" required><?= $this->esc((string) ($old['message'] ?? '')) ?></textarea>
                    <?php if (!empty($errors['message'])): ?><span class="sf-error"><?= $this->esc((string) $errors['message']) ?></span><?php endif; ?>
                </div>
                <button type="submit" class="sf-btn sf-btn-brand" data-mp-field="button_label" style="width:100%;"><?= $this->esc($btnLabel) ?></button>
            </form>
        </div>
    </div>
</section>
