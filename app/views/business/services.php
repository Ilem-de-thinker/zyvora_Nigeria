<?php
declare(strict_types=1);

/**
 * Purpose: Full services listing page for Business-type merchants at GET /{slug}/services.
 * Inputs: $business, $theme, $sections, $services, $csrfToken, $appUrl, $seoTitle, $seoDescription, $seoImage, $canonicalUrl.
 * Outputs: Isolated HTML grid of active services with price/quote label, duration, image, and Enquire modal button.
 * Security notes: Output escaped via $this->esc().
 * Uses: app/views/business/layout.php.
 */

$this->layout('business/layout', [
    'business' => $business, 'pageSettings' => $pageSettings ?? [], 'theme' => $theme, 'themeCss' => $themeCss ?? '', 'sections' => $sections, 'activePage' => 'services',
    'csrfToken' => $csrfToken, 'seoTitle' => $seoTitle, 'seoDescription' => $seoDescription,
    'seoImage' => $seoImage, 'canonicalUrl' => $canonicalUrl, 'appUrl' => $appUrl,
]);

$slug = (string) $business['slug'];
?>
<section class="sf-section">
    <div class="sf-container">
        <div class="sf-section-head">
            <div>
                <p class="sf-eyebrow">What we offer</p>
                <h1 class="sf-h1" style="font-size:clamp(1.9rem, 4vw, 2.75rem);margin-bottom:0.35rem;">Services</h1>
                <p class="sf-lead" style="margin-bottom:0;">Select a service to learn more or send a quick enquiry.</p>
            </div>
            <button type="button" class="sf-btn sf-btn-brand sf-btn-sm js-sf-enquire-open" data-service-name="" data-service-url="<?= $this->esc((string) $canonicalUrl) ?>">General enquiry</button>
        </div>

        <?php if ($services === []): ?>
            <div class="sf-enquiry-panel">
                <p style="margin:0;color:var(--sf-muted);">No services are listed right now. Reach out directly on WhatsApp to ask about availability.</p>
            </div>
        <?php else: ?>
            <div class="sf-service-grid">
                <?php
                $svcIdx = 0;
                $svcPrevs = is_array($serviceVariantPreviews ?? null) ? $serviceVariantPreviews : [];
                $svcCnts = is_array($serviceVariantCounts ?? null) ? $serviceVariantCounts : [];
                ?>
                <?php foreach ($services as $service): ?>
                    <?php
                    $svcIdx++;
                    $sid = (int) ($service['id'] ?? 0);
                    $prev = $svcPrevs[$sid] ?? null;
                    $vCnt = (int) ($svcCnts[$sid] ?? ($prev['count'] ?? 0));
                    $vNames = is_array($prev['names'] ?? null) ? $prev['names'] : [];
                    $svcUrl = rtrim((string) $appUrl, '/') . '/' . $slug . '/service/' . (string) $service['slug'];
                    ?>
                    <article class="sf-service-card">
                        <?php if (!empty($service['image_path'])): ?>
                            <a class="sf-service-media" href="/<?= $this->esc($slug) ?>/service/<?= $this->esc((string) $service['slug']) ?>">
                                <img src="<?= $this->esc((string) $service['image_path']) ?>" alt="<?= $this->esc((string) $service['name']) ?>" loading="lazy">
                            </a>
                        <?php endif; ?>
                        <div class="sf-service-body">
                            <div class="sf-service-kicker">
                                <span><?= sprintf('%02d', $svcIdx) ?></span>
                                <?php if ($vNames !== []): ?>
                                    <span>&middot;</span>
                                    <span><?= $this->esc(implode(' · ', $vNames)) ?><?= $vCnt > count($vNames) ? ' +' . ($vCnt - count($vNames)) : '' ?></span>
                                <?php elseif (!empty($service['duration_label'])): ?>
                                    <span>&middot;</span>
                                    <span><?= $this->esc((string) $service['duration_label']) ?></span>
                                <?php endif; ?>
                            </div>
                            <h2 class="sf-service-title"><a style="text-decoration:none;" href="/<?= $this->esc($slug) ?>/service/<?= $this->esc((string) $service['slug']) ?>"><?= $this->esc((string) $service['name']) ?></a></h2>
                            <?php if (!empty($service['description'])): ?>
                                <p class="sf-service-desc"><?= $this->esc((string) $service['description']) ?></p>
                            <?php endif; ?>
                            <div class="sf-service-meta">
                                <span class="sf-service-price"><?= $this->esc(format_service_price($service)) ?></span>
                                <?php if (!empty($service['duration_label'])): ?>
                                    <span class="sf-service-duration"><?= $this->esc((string) $service['duration_label']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="sf-service-actions">
                                <button type="button" class="sf-btn sf-btn-brand sf-btn-sm js-sf-enquire-open" data-service-name="<?= $this->esc((string) $service['name']) ?>" data-service-url="<?= $this->esc($svcUrl) ?>">Enquire</button>
                                <a class="sf-btn sf-btn-sm" href="/<?= $this->esc($slug) ?>/service/<?= $this->esc((string) $service['slug']) ?>">View details</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
