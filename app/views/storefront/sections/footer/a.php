<?php
declare(strict_types=1);

/**
 * Purpose: Render the shared storefront/business footer section (variant a).
 * Inputs: $business, $pageSettings.
 * Outputs: Footer HTML with tagline, navigation links, social links, contact info, and footer note.
 * Security notes: Escapes all merchant strings and social URLs via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
$slug = (string) ($business['slug'] ?? '');
$name = (string) ($business['name'] ?? 'Business');
$isBiz = (string) ($business['type'] ?? 'store') === 'business';
$waNumber = (string) ($business['whatsapp_number'] ?? '');
$ps = is_array($pageSettings['settings'] ?? null) ? $pageSettings['settings'] : [];
$footerNote = (string) ($ps['footer_note'] ?? $business['footer_note'] ?? '');
$igUrl = (string) ($ps['instagram_url'] ?? $business['instagram_url'] ?? '');
$ttUrl = (string) ($ps['tiktok_url'] ?? $business['tiktok_url'] ?? '');
$fbUrl = (string) ($ps['facebook_url'] ?? $business['facebook_url'] ?? '');
?>
<footer class="sf-footer" data-mp-section="footer">
    <div class="sf-container">
        <div class="sf-footer-grid">
            <div>
                <div class="sf-store-name" style="margin-bottom:0.4rem;"><?= $this->esc($name) ?></div>
                <?php $footTagline = trim((string) ($business['tagline'] ?? $business['about_text'] ?? '')); ?>
                <?php if ($footTagline !== ''): ?>
                    <p style="margin:0;color:var(--sf-muted);max-width:38ch;"><?= $this->esc($footTagline) ?></p>
                <?php endif; ?>
                <div class="sf-footer-links">
                    <?php if ($igUrl !== ''): ?><a href="<?= $this->esc($igUrl) ?>" target="_blank" rel="noopener"><i class="bi bi-instagram" aria-hidden="true" style="margin-right:0.3rem;"></i>Instagram</a><?php endif; ?>
                    <?php if ($ttUrl !== ''): ?><a href="<?= $this->esc($ttUrl) ?>" target="_blank" rel="noopener"><i class="bi bi-tiktok" aria-hidden="true" style="margin-right:0.3rem;"></i>TikTok</a><?php endif; ?>
                    <?php if ($fbUrl !== ''): ?><a href="<?= $this->esc($fbUrl) ?>" target="_blank" rel="noopener"><i class="bi bi-facebook" aria-hidden="true" style="margin-right:0.3rem;"></i>Facebook</a><?php endif; ?>
                </div>
            </div>
            <div>
                <strong><?= $isBiz ? 'Explore' : 'Shop' ?></strong>
                <div class="sf-footer-links" style="flex-direction:column;gap:0.4rem;">
                    <?php if ($isBiz): ?>
                        <a href="/<?= $this->esc($slug) ?>/services">Services</a>
                        <a href="/<?= $this->esc($slug) ?>/portfolio">Portfolio</a>
                    <?php else: ?>
                        <a href="/<?= $this->esc($slug) ?>/products">All products</a>
                    <?php endif; ?>
                    <a href="/<?= $this->esc($slug) ?>/about">About</a>
                    <a href="/<?= $this->esc($slug) ?>/contact">Contact</a>
                </div>
            </div>
            <div>
                <strong>Contact</strong>
                <?php $footLocs = get_business_locations($business); ?>
                <div style="margin-top:0.5rem;color:var(--sf-muted);display:grid;gap:0.35rem;">
                    <?php if ($waNumber !== ''): ?><span>WhatsApp: +<?= $this->esc($waNumber) ?></span><?php endif; ?>
                    <?php if (!empty($business['contact_email'])): ?><span><?= $this->esc((string) $business['contact_email']) ?></span><?php endif; ?>
                    <?php foreach ($footLocs as $fl): if ($fl['address'] !== ''): ?><span><?= $this->esc(($fl['label'] !== '' ? $fl['label'] . ': ' : '') . $fl['address']) ?></span><?php endif; endforeach; ?>
                </div>
            </div>
        </div>
        <?php if (!empty($business['delivery_note']) || !empty($business['refund_note']) || !empty($business['contact_email'])): ?>
            <div style="margin-top:1.75rem;padding-top:1.1rem;border-top:1px solid var(--sf-border);display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;font-size:0.82rem;color:var(--sf-muted);">
                <?php if (!empty($business['delivery_note'])): ?><div><strong style="color:var(--sf-ink);">Delivery policy</strong><br><?= $this->esc((string) $business['delivery_note']) ?></div><?php endif; ?>
                <?php if (!empty($business['refund_note'])): ?><div><strong style="color:var(--sf-ink);">Refund policy</strong><br><?= $this->esc((string) $business['refund_note']) ?></div><?php endif; ?>
                <?php if (!empty($business['contact_email'])): ?><div><strong style="color:var(--sf-ink);">Contact</strong><br><?= $this->esc((string) $business['contact_email']) ?></div><?php endif; ?>
            </div>
        <?php endif; ?>
        <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid var(--sf-border);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.75rem;font-size:0.82rem;color:var(--sf-muted);">
            <span data-mp-field="footer_note"><?= $this->esc($footerNote) ?></span>
            <?php if (empty($isPreview)): ?>
                <button type="button" class="js-sf-report-open" style="background:none;border:0;padding:0;color:var(--sf-muted);text-decoration:underline;cursor:pointer;font:inherit;"><i class="bi bi-flag" aria-hidden="true" style="margin-right:0.3rem;"></i>Report this store</button>
            <?php endif; ?>
        </div>
    </div>
</footer>
<?php if (empty($isPreview)) { $this->insert('storefront/report_modal', ['business' => $business]); } ?>
