<?php
declare(strict_types=1);

/**
 * Purpose: About page for Business-type merchants at GET /{slug}/about.
 * Inputs: $business, $theme, $sections, $steps, $testimonials, $csrfToken, $appUrl, $seoTitle, $seoDescription, $seoImage, $canonicalUrl.
 * Outputs: Merchant story, optional how-I-work steps, testimonials, and enquiry CTA.
 * Security notes: Escapes all merchant text via $this->esc().
 * Uses: app/views/business/layout.php.
 */

$this->layout('business/layout', [
    'business' => $business, 'pageSettings' => $pageSettings ?? [], 'theme' => $theme, 'themeCss' => $themeCss ?? '', 'sections' => $sections, 'activePage' => 'about',
    'csrfToken' => $csrfToken, 'seoTitle' => $seoTitle, 'seoDescription' => $seoDescription,
    'seoImage' => $seoImage, 'canonicalUrl' => $canonicalUrl, 'appUrl' => $appUrl,
]);

$bizName = (string) $business['name'];
$waLink = make_whatsapp_link((string) ($business['whatsapp_number'] ?? ''), 'Hello ' . $bizName . ', I would like to learn more about your work.');
?>
<section class="sf-section">
    <div class="sf-container sf-hero-grid" style="padding-block:0;">
        <div>
            <p class="sf-eyebrow">About</p>
            <h1 class="sf-h1" style="font-size:clamp(1.9rem, 4vw, 2.75rem);"><?= $this->esc($bizName) ?></h1>
            <?php $bizAbout = trim((string) (($business['about_text'] ?? '') !== '' ? $business['about_text'] : ($business['tagline'] ?? ''))); ?>
            <?php if ($bizAbout !== ''): ?>
                <p class="sf-lead" style="white-space:pre-line;"><?= $this->esc($bizAbout) ?></p>
            <?php elseif (!empty($isPreview)): ?>
                <?= editor_prompt_html('Add your About text in Dashboard → Content.', true) ?>
            <?php endif; ?>
            <div class="sf-hero-actions">
                <button type="button" class="sf-btn sf-btn-brand js-sf-enquire-open" data-service-name="" data-service-url="<?= $this->esc((string) $canonicalUrl) ?>">Enquire</button>
                <?php if ($waLink !== ''): ?>
                    <a class="sf-btn js-sf-wa-track" href="<?= $this->esc($waLink) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!empty($business['cover_path'])): ?>
            <div class="sf-hero-media">
                <img src="<?= $this->esc((string) $business['cover_path']) ?>" alt="<?= $this->esc($bizName) ?>">
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($sections['how_i_work']) && $steps !== []): ?>
    <section class="sf-section sf-section-alt">
        <div class="sf-container">
            <h2 class="sf-h2" style="margin-bottom:1.5rem;">How I work</h2>
            <div class="sf-steps-grid">
                <?php foreach ($steps as $idx => $step): ?>
                    <div class="sf-step-card">
                        <span class="sf-step-num"><?= $this->esc((string) ($idx + 1)) ?></span>
                        <h3><?= $this->esc($step['title']) ?></h3>
                        <?php if ($step['note'] !== ''): ?><p><?= $this->esc($step['note']) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($sections['testimonials']) && $testimonials !== []): ?>
    <section class="sf-section">
        <div class="sf-container">
            <h2 class="sf-h2" style="margin-bottom:1.5rem;">Client testimonials</h2>
            <div class="sf-testimonials-grid">
                <?php foreach ($testimonials as $quote): ?>
                    <blockquote class="sf-quote-card" style="margin:0;">
                        <p class="sf-quote-text">&ldquo;<?= $this->esc($quote['quote']) ?>&rdquo;</p>
                        <footer class="sf-quote-author">
                            <strong><?= $this->esc($quote['name']) ?></strong>
                            <?php if ($quote['role'] !== ''): ?><span><?= $this->esc($quote['role']) ?></span><?php endif; ?>
                        </footer>
                    </blockquote>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
