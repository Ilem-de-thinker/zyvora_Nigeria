<?php
declare(strict_types=1);

/**
 * Purpose: Filterable portfolio gallery with lightbox for Business-type merchants at GET /{slug}/portfolio.
 * Inputs: $business, $theme, $sections, $categories, $activeCategory, $portfolio, $csrfToken, $appUrl, $seoTitle, $seoDescription, $seoImage, $canonicalUrl.
 * Outputs: Category filter chips and responsive image grid triggering the isolated lightbox.
 * Security notes: All text and query parameters escaped via $this->esc().
 * Uses: app/views/business/layout.php.
 */

$this->layout('business/layout', [
    'business' => $business, 'pageSettings' => $pageSettings ?? [], 'theme' => $theme, 'themeCss' => $themeCss ?? '', 'sections' => $sections, 'activePage' => 'portfolio',
    'csrfToken' => $csrfToken, 'seoTitle' => $seoTitle, 'seoDescription' => $seoDescription,
    'seoImage' => $seoImage, 'canonicalUrl' => $canonicalUrl, 'appUrl' => $appUrl,
]);

$slug = (string) $business['slug'];
?>
<section class="sf-section">
    <div class="sf-container">
        <div class="sf-section-head">
            <div>
                <p class="sf-eyebrow">Selected work</p>
                <h1 class="sf-h1" style="font-size:clamp(1.9rem, 4vw, 2.75rem);margin-bottom:0.35rem;">Portfolio</h1>
                <p class="sf-lead" style="margin-bottom:0;">Tap any project to inspect it up close.</p>
            </div>
        </div>

        <?php if ($categories !== []): ?>
            <div class="sf-chips" style="margin-bottom:1.75rem;">
                <a class="sf-chip<?= $activeCategory === '' ? ' is-active' : '' ?>" href="/<?= $this->esc($slug) ?>/portfolio">All work</a>
                <?php foreach ($categories as $cat): ?>
                    <a class="sf-chip<?= $activeCategory === $cat ? ' is-active' : '' ?>" href="/<?= $this->esc($slug) ?>/portfolio?category=<?= rawurlencode($cat) ?>"><?= $this->esc($cat) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($portfolio === []): ?>
            <div class="sf-enquiry-panel">
                <p style="margin:0;color:var(--sf-muted);">No portfolio items found for this filter yet.</p>
            </div>
        <?php else: ?>
            <div class="sf-portfolio-grid">
                <?php foreach ($portfolio as $item): ?>
                    <?php
                    $metaParts = array_filter([
                        (string) ($item['category'] ?? ''),
                        (string) ($item['client_name'] ?? ''),
                        (string) ($item['completed_on'] ?? ''),
                    ]);
                    $metaLine = implode(' · ', $metaParts);
                    ?>
                    <article class="sf-portfolio-card">
                        <button type="button" class="sf-portfolio-trigger js-sf-lightbox-trigger"
                            data-src="<?= $this->esc((string) $item['image_path']) ?>"
                            data-title="<?= $this->esc((string) $item['title']) ?>"
                            data-note="<?= $this->esc((string) ($item['description'] ?? '')) ?>"
                            data-meta="<?= $this->esc($metaLine) ?>">
                            <img src="<?= $this->esc((string) $item['image_path']) ?>" alt="<?= $this->esc((string) $item['title']) ?>" loading="lazy">
                        </button>
                        <div class="sf-portfolio-body">
                            <?php if ($metaLine !== ''): ?><span class="sf-portfolio-meta"><?= $this->esc($metaLine) ?></span><?php endif; ?>
                            <h2 class="sf-portfolio-title"><?= $this->esc((string) $item['title']) ?></h2>
                            <?php if (!empty($item['description'])): ?>
                                <p class="sf-portfolio-note"><?= $this->esc((string) $item['description']) ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
