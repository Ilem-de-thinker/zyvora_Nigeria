<?php
declare(strict_types=1);

/**
 * Purpose: Reusable pricing plan card supporting monthly/yearly toggle via pre-formatted kobo strings.
 * Inputs: $plan (array with code, name, monthly_display, yearly_display, is_free, max_items, allow_custom_color, allow_ai_tools, featured).
 * Outputs: Pricing card HTML block.
 * Security notes: Escapes all plan values with $this->esc().
 * Uses: public/assets/css/platform.css, public/assets/js/platform.js.
 */

$isFeatured = !empty($plan['featured']);
$isFree = !empty($plan['is_free']);
?>
<article class="card mp-card mp-card-lift h-100 p-4 d-flex flex-column<?= $isFeatured ? ' mp-card-featured' : '' ?> mp-reveal" data-mp-anim="scale">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="h4 mb-0" style="font-family:var(--mp-font-display);"><?= $this->esc((string) $plan['name']) ?></h3>
        <?php if ($isFeatured): ?>
            <span class="mp-badge">Most popular</span>
        <?php endif; ?>
    </div>

    <div class="mb-4">
        <span
            class="mp-stat"
            data-price-monthly="<?= $this->esc((string) $plan['monthly_display']) ?>"
            data-price-yearly="<?= $this->esc((string) $plan['yearly_display']) ?>"
        ><?= $this->esc((string) $plan['monthly_display']) ?></span>
        <span class="small text-muted ms-1" data-period-label data-is-free="<?= $isFree ? '1' : '0' ?>">
            <?= $isFree ? 'forever' : '/ month' ?>
        </span>
    </div>

    <ul class="list-unstyled small d-grid gap-2 mb-4 flex-grow-1">
        <li>Up to <strong><?= $this->esc((string) $plan['max_items']) ?></strong> products or services</li>
        <li>Public page at <code>zyvora.com.ng/your-slug</code></li>
        <li>Direct WhatsApp ordering &amp; enquiries</li>
        <li><?= !empty($plan['allow_custom_color']) ? 'Custom brand colour &amp; styling' : 'Curated default colour palette' ?></li>
        <li><?= !empty($plan['allow_ai_tools']) ? 'Smart copy helper included' : 'Standard editing tools' ?></li>
    </ul>

    <a class="btn <?= $isFeatured ? 'mp-btn-primary' : 'mp-btn-outline' ?> w-100" href="/register">
        <?= $isFree ? 'Start free' : 'Choose ' . $this->esc((string) $plan['name']) ?>
    </a>
</article>
