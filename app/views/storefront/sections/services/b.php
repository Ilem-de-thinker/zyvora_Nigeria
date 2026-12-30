<?php
declare(strict_types=1);

/**
 * Purpose: Services section variant B (editorial horizontal rows).
 * Inputs: $section, $business, $services, $appUrl.
 * Outputs: Editorial services list HTML section.
 * Security notes: Escapes all merchant strings via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
if (empty($services) && empty($isPreview)) {
    return;
}
$slug = (string) ($business['slug'] ?? '');
$headline = (string) ($section['headline'] ?: 'Services');
$text = (string) ($section['text'] ?? '');
?>
<section class="sf-section" data-mp-section="services">
    <div class="sf-container">
        <div class="sf-section-head">
            <div>
                <p class="sf-eyebrow">What we offer</p>
                <h2 class="sf-h2" data-mp-field="headline"><?= $this->esc($headline) ?></h2>
                <?php if ($text !== ''): ?><p class="sf-lead" data-mp-field="text" style="margin-bottom:0;"><?= nl2br($this->esc($text)) ?></p><?php endif; ?>
            </div>
            <a class="sf-btn sf-btn-sm" href="/<?= $this->esc($slug) ?>/services">View all services</a>
        </div>
        <div class="sf-service-rows">
            <?php
            $svcIdx = 0;
            $svcPrevs = is_array($serviceVariantPreviews ?? null) ? $serviceVariantPreviews : [];
            $svcCnts = is_array($serviceVariantCounts ?? null) ? $serviceVariantCounts : [];
            ?>
            <?php foreach (($services ?? []) as $service): ?>
                <?php
                $svcIdx++;
                $sid = (int) ($service['id'] ?? 0);
                $prev = $svcPrevs[$sid] ?? null;
                $vCnt = (int) ($svcCnts[$sid] ?? ($prev['count'] ?? 0));
                $vNames = is_array($prev['names'] ?? null) ? $prev['names'] : [];
                $svcUrl = rtrim((string) ($appUrl ?? ''), '/') . '/' . $slug . '/service/' . (string) $service['slug'];
                ?>
                <div class="sf-service-row">
                    <div>
                        <div class="sf-service-kicker" style="margin-bottom:0.25rem;">
                            <span><?= sprintf('%02d', $svcIdx) ?></span>
                            <?php if ($vNames !== []): ?>
                                <span>&middot;</span>
                                <span><?= $this->esc(implode(' · ', $vNames)) ?><?= $vCnt > count($vNames) ? ' +' . ($vCnt - count($vNames)) : '' ?></span>
                            <?php elseif (!empty($service['duration_label'])): ?>
                                <span>&middot;</span>
                                <span><?= $this->esc((string) $service['duration_label']) ?></span>
                            <?php endif; ?>
                        </div>
                        <h3 class="sf-service-title"><a style="text-decoration:none;" href="/<?= $this->esc($slug) ?>/service/<?= $this->esc((string) $service['slug']) ?>"><?= $this->esc((string) $service['name']) ?></a></h3>
                        <?php if (!empty($service['description'])): ?>
                            <p class="sf-service-desc" style="margin-top:0.25rem;"><?= $this->esc(mb_substr((string) $service['description'], 0, 140)) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="sf-service-meta" style="margin:0;">
                        <span class="sf-service-price"><?= $this->esc(format_service_price($service)) ?></span>
                        <?php if (!empty($service['duration_label'])): ?><span class="sf-service-duration"><?= $this->esc((string) $service['duration_label']) ?></span><?php endif; ?>
                    </div>
                    <div style="display:flex;gap:0.5rem;">
                        <button type="button" class="sf-btn sf-btn-brand sf-btn-sm js-sf-enquire-open" data-service-name="<?= $this->esc((string) $service['name']) ?>" data-service-url="<?= $this->esc($svcUrl) ?>">Enquire</button>
                        <a class="sf-btn sf-btn-sm" href="/<?= $this->esc($slug) ?>/service/<?= $this->esc((string) $service['slug']) ?>">Details</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
