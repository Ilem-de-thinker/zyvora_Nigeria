<?php
declare(strict_types=1);

/**
 * Purpose: Storefront Contact page with WhatsApp link and CSRF-protected enquiry form.
 * Inputs: $business, $theme, $categories, $csrfToken, $errors, $old, $flashes.
 * Outputs: HTML section injected into storefront/layout.
 * Security notes: Escapes all input and flash messages; includes CSRF token.
 * Uses: app/views/storefront/layout.php.
 */

$this->layout('storefront/layout', get_defined_vars());
$slug = (string) ($business['slug'] ?? '');
$waLink = make_whatsapp_link((string) ($business['whatsapp_number'] ?? ''), 'Hello ' . (string) $business['name'] . ', I have a question.');
?>
<section class="sf-section">
    <div class="sf-container">
        <div class="sf-hero-grid" style="padding-block:0;align-items:start;">
            <div>
                <p class="sf-eyebrow">Contact</p>
                <h1 class="sf-h1">Get in touch</h1>
                <p class="sf-lead">Message us directly on WhatsApp for the fastest reply, or send an enquiry below.</p>
                <?php if ($waLink !== ''): ?>
                    <a class="sf-btn sf-btn-brand js-sf-wa-track" href="<?= $this->esc($waLink) ?>" target="_blank" rel="noopener" style="margin-bottom:1.5rem;">Chat on WhatsApp</a>
                <?php endif; ?>
                <?php $locations = get_business_locations($business); ?>
                <div class="sf-trust" style="grid-template-columns:1fr;">
                    <?php if (!empty($business['whatsapp_number'])): ?>
                        <div class="sf-trust-item"><strong>WhatsApp</strong><p>+<?= $this->esc((string) $business['whatsapp_number']) ?></p></div>
                    <?php endif; ?>
                    <?php if (!empty($business['phone_display'])): ?>
                        <div class="sf-trust-item"><strong>Phone</strong><p><?= $this->esc((string) $business['phone_display']) ?></p></div>
                    <?php endif; ?>
                    <?php if (!empty($business['contact_email'])): ?>
                        <div class="sf-trust-item"><strong>Email</strong><p><?= $this->esc((string) $business['contact_email']) ?></p></div>
                    <?php endif; ?>
                    <?php if (!empty($business['hours_text'])): ?>
                        <div class="sf-trust-item"><strong>Opening hours</strong><p><?= $this->esc((string) $business['hours_text']) ?></p></div>
                    <?php endif; ?>
                    <?php foreach ($locations as $loc): ?>
                        <div class="sf-trust-item">
                            <strong><?= $this->esc($loc['label'] !== '' ? $loc['label'] : 'Location') ?></strong>
                            <?php if ($loc['address'] !== ''): ?><p style="margin:0;"><?= $this->esc($loc['address']) ?></p><?php endif; ?>
                            <?php if ($loc['hours'] !== ''): ?><p style="margin:4px 0 0;font-size:0.86rem;opacity:0.8;"><?= $this->esc($loc['hours']) ?></p><?php endif; ?>
                            <?php if ($loc['phone'] !== ''): ?><p style="margin:4px 0 0;font-size:0.86rem;"><?= $this->esc($loc['phone']) ?></p><?php endif; ?>
                            <?php if ($loc['map_url'] !== ''): ?><p style="margin:6px 0 0;"><a href="<?= $this->esc($loc['map_url']) ?>" target="_blank" rel="noopener" style="text-decoration:underline;font-size:0.86rem;">View map →</a></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($locations === [] && !is_business_online_only($business)): ?>
                        <?= editor_prompt_html('Add your store location(s) or choose "Online only" in Dashboard → Settings.', !empty($isPreview)) ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sf-trust-item" style="padding:1.5rem;">
                <?php foreach (($flashes ?? []) as $flash): ?>
                    <div class="sf-alert"><?= $this->esc((string) ($flash['message'] ?? '')) ?></div>
                <?php endforeach; ?>
                <form method="post" action="/<?= $this->esc($slug) ?>/support-message" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken ?? '') ?>">
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;" aria-hidden="true">
                    <div class="sf-field">
                        <label for="sf-c-name">Your name</label>
                        <input class="sf-input" type="text" id="sf-c-name" name="name" value="<?= $this->esc((string) ($old['name'] ?? '')) ?>" required>
                    </div>
                    <div class="sf-field">
                        <label for="sf-c-email">Email address (for reply link)</label>
                        <input class="sf-input" type="email" id="sf-c-email" name="email" value="<?= $this->esc((string) ($old['email'] ?? '')) ?>" placeholder="you@example.com">
                    </div>
                    <div class="sf-field">
                        <label for="sf-c-phone">Phone / WhatsApp</label>
                        <input class="sf-input" type="tel" id="sf-c-phone" name="phone" value="<?= $this->esc((string) ($old['phone'] ?? '')) ?>" placeholder="08012345678">
                    </div>
                    <div class="sf-field">
                        <label for="sf-c-msg">Message</label>
                        <textarea class="sf-textarea" id="sf-c-msg" name="message" rows="4" required><?= $this->esc((string) ($old['message'] ?? '')) ?></textarea>
                    </div>
                    <div class="sf-field">
                        <label for="sf-c-att">Attachment (optional JPG/PNG/PDF, max 5 MB)</label>
                        <input class="sf-input" type="file" id="sf-c-att" name="attachment" accept="image/jpeg,image/png,application/pdf">
                    </div>
                    <button class="sf-btn sf-btn-brand" type="submit" style="width:100%;">Send message</button>
                </form>
            </div>
        </div>
    </div>
</section>
