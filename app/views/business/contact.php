<?php
declare(strict_types=1);

/**
 * Purpose: Contact & enquiry page for Business-type merchants at GET /{slug}/contact.
 * Inputs: $business, $theme, $sections, $csrfToken, $errors, $old, $flashes, $lastWaUrl, $canonicalUrl, $appUrl.
 * Outputs: Contact details, WhatsApp button, and CSRF + honeypot-protected enquiry form.
 * Security notes: Escapes all user/merchant strings via $this->esc().
 * Uses: app/views/business/layout.php.
 */

$this->layout('business/layout', [
    'business' => $business, 'pageSettings' => $pageSettings ?? [], 'theme' => $theme, 'themeCss' => $themeCss ?? '', 'sections' => $sections, 'activePage' => 'contact',
    'csrfToken' => $csrfToken, 'seoTitle' => $seoTitle, 'seoDescription' => $seoDescription,
    'seoImage' => $seoImage, 'canonicalUrl' => $canonicalUrl, 'appUrl' => $appUrl,
]);

$slug = (string) $business['slug'];
$bizName = (string) $business['name'];
$waNumber = (string) ($business['whatsapp_number'] ?? '');
$waLink = make_whatsapp_link($waNumber, 'Hello ' . $bizName . ', I would like to make an enquiry.');
?>
<section class="sf-section">
    <div class="sf-container sf-contact-grid">
        <div>
            <p class="sf-eyebrow">Contact</p>
            <h1 class="sf-h1" style="font-size:clamp(1.9rem, 4vw, 2.75rem);">Get in touch</h1>
            <p class="sf-lead">Questions, bookings, or project briefs — send a note or start a WhatsApp chat directly.</p>
            <?php $bizLocs = get_business_locations($business); $bizAreas = get_business_service_areas($business); ?>
            <div style="display:grid;gap:0.65rem;margin-bottom:1.5rem;color:var(--sf-muted);font-size:0.94rem;">
                <?php if ($waNumber !== ''): ?><div><strong style="color:var(--sf-ink);">WhatsApp:</strong> +<?= $this->esc($waNumber) ?></div><?php endif; ?>
                <?php if (!empty($business['phone_display'])): ?><div><strong style="color:var(--sf-ink);">Phone:</strong> <?= $this->esc((string) $business['phone_display']) ?></div><?php endif; ?>
                <?php if (!empty($business['contact_email'])): ?><div><strong style="color:var(--sf-ink);">Email:</strong> <?= $this->esc((string) $business['contact_email']) ?></div><?php endif; ?>
                <?php if (!empty($business['hours_text'])): ?><div><strong style="color:var(--sf-ink);">Hours:</strong> <?= $this->esc((string) $business['hours_text']) ?></div><?php endif; ?>
                <?php foreach ($bizLocs as $loc): ?>
                    <div>
                        <strong style="color:var(--sf-ink);"><?= $this->esc($loc['label'] !== '' ? $loc['label'] : 'Location') ?>:</strong>
                        <?= $this->esc($loc['address']) ?>
                        <?php if ($loc['hours'] !== ''): ?><span style="display:block;font-size:0.86rem;opacity:0.85;"><?= $this->esc($loc['hours']) ?></span><?php endif; ?>
                        <?php if ($loc['phone'] !== ''): ?><span style="display:block;font-size:0.86rem;"><?= $this->esc($loc['phone']) ?></span><?php endif; ?>
                        <?php if ($loc['map_url'] !== ''): ?><a href="<?= $this->esc($loc['map_url']) ?>" target="_blank" rel="noopener" style="display:inline-block;margin-top:2px;font-size:0.86rem;text-decoration:underline;">View map →</a><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if ($bizAreas !== []): ?>
                    <div><strong style="color:var(--sf-ink);">Service areas:</strong> <?= $this->esc(implode(', ', $bizAreas)) ?></div>
                <?php endif; ?>
                <?php if ($bizLocs === [] && !is_business_online_only($business)): ?>
                    <?= editor_prompt_html('Add your location(s) or choose "Online only" in Dashboard → Settings.', !empty($isPreview)) ?>
                <?php endif; ?>
            </div>
            <?php if ($waLink !== ''): ?>
                <a class="sf-btn sf-btn-brand js-sf-wa-track" href="<?= $this->esc($waLink) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a>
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
                <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
                <input type="hidden" name="return_to" value="contact">
                <input type="hidden" name="page_url" value="<?= $this->esc((string) $canonicalUrl) ?>">
                <div class="sf-hp" aria-hidden="true">
                    <label for="biz-contact-website">Website</label>
                    <input id="biz-contact-website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>
                <div class="sf-field">
                    <label for="biz-contact-name">Your name</label>
                    <input id="biz-contact-name" name="customer_name" class="sf-input" type="text" required value="<?= $this->esc((string) ($old['name'] ?? '')) ?>">
                    <?php if (!empty($errors['customer_name'])): ?><span class="sf-error"><?= $this->esc((string) $errors['customer_name']) ?></span><?php endif; ?>
                </div>
                <div class="sf-field">
                    <label for="biz-contact-phone">Phone / WhatsApp number</label>
                    <input id="biz-contact-phone" name="phone" class="sf-input" type="tel" required value="<?= $this->esc((string) ($old['phone'] ?? '')) ?>" placeholder="0803 000 0000">
                    <?php if (!empty($errors['phone'])): ?><span class="sf-error"><?= $this->esc((string) $errors['phone']) ?></span><?php endif; ?>
                </div>
                <div class="sf-field">
                    <label for="biz-contact-message">Message</label>
                    <textarea id="biz-contact-message" name="message" class="sf-textarea" rows="4" required><?= $this->esc((string) ($old['message'] ?? '')) ?></textarea>
                    <?php if (!empty($errors['message'])): ?><span class="sf-error"><?= $this->esc((string) $errors['message']) ?></span><?php endif; ?>
                </div>
                <button type="submit" class="sf-btn sf-btn-brand" style="width:100%;">Send enquiry</button>
            </form>
        </div>
    </div>
</section>
