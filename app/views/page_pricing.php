<?php
declare(strict_types=1);

/**
 * Purpose: Pricing page view for GET /pricing with monthly/yearly toggle backed by app/config/plans.php.
 * Inputs: $appName, $pageTitle, $activeNav, $plans.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Prices formatted server-side from integer kobo config; JS only swaps pre-rendered text.
 * Uses: layouts/platform, partials/{pricing_card,cta_band}, public/assets/js/platform.js.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Pricing',
    'activeNav' => $activeNav ?? 'pricing',
]);
?>
<section class="container mp-hero pb-4">
    <div class="text-center mx-auto mp-hero-stagger" style="max-width:62ch;">
        <p class="mp-eyebrow mb-3">Pricing</p>
        <h1 class="mp-display mb-3">Straightforward Naira pricing.</h1>
        <p class="mp-lead mx-auto mb-4">No buyer transaction fees, no hidden commissions. Subscriptions are processed securely via Paystack.</p>

        <div class="mp-mode-switch" role="group" aria-label="Billing period">
            <button type="button" class="mp-mode-btn is-active js-billing-cycle" data-cycle="monthly" aria-pressed="true">Monthly</button>
            <button type="button" class="mp-mode-btn js-billing-cycle" data-cycle="yearly" aria-pressed="false">Yearly <span class="ms-1 small" style="color:var(--mp-accent);">2 months free</span></button>
        </div>
    </div>
</section>

<section class="container pb-5">
    <div class="row g-4">
        <?php foreach (($plans ?? []) as $plan): ?>
            <div class="col-lg-4"><?php $this->insert('partials/pricing_card', ['plan' => $plan]); ?></div>
        <?php endforeach; ?>
    </div>
    <p class="text-center text-muted small mt-4 mb-0">
        All amounts are listed in Nigerian Naira (&#8358;). Upgrade, downgrade, or cancel anytime before your next renewal.
    </p>
</section>

<?php $this->insert('partials/cta_band', [
    'heading' => 'Start on Starter for free.',
    'body' => 'Upgrade to Pro or Growth whenever you want more listings and custom styling.',
    'primaryLabel' => 'Create free account',
    'primaryHref' => '/register',
]); ?>
