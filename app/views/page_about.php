<?php
declare(strict_types=1);

/**
 * Purpose: About page view for GET /about.
 * Inputs: $appName, $pageTitle, $activeNav.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Static editorial content.
 * Uses: layouts/platform, partials/cta_band.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'About',
    'activeNav' => $activeNav ?? 'about',
]);
?>
<section class="container mp-hero pb-4">
    <div class="mp-reveal" style="max-width:64ch;">
        <p class="mp-eyebrow mb-3">About Zyvora</p>
        <h1 class="mp-display mb-4">Built for the way Nigerian commerce <em>actually</em> works.</h1>
        <p class="mp-lead mb-0">Most small brands in Nigeria do not need a heavy e-commerce cart or a confusing dashboard. They need a refined, trustworthy link they can send before opening WhatsApp.</p>
    </div>
</section>

<section class="container pb-5">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card mp-card h-100 p-4 mp-reveal">
                <h2 class="h5 mb-2">Direct relationships</h2>
                <p class="small text-muted mb-0">We never step between you and your buyer or charge a percentage on orders. Customers chat directly with your team.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mp-card h-100 p-4 mp-reveal">
                <h2 class="h5 mb-2">Designed for phones first</h2>
                <p class="small text-muted mb-0">Self-hosted fonts, compressed image uploads, and clean layouts make pages crisp even on modest mobile data connections.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mp-card h-100 p-4 mp-reveal">
                <h2 class="h5 mb-2">Calm, durable software</h2>
                <p class="small text-muted mb-0">Small, readable code with strong privacy defaults, strict per-merchant separation, and transparent Naira pricing.</p>
            </div>
        </div>
    </div>
</section>

<?php $this->insert('partials/cta_band', [
    'heading' => 'Join merchants building calmer online pages.',
    'body' => 'Get online today on Starter for free.',
    'primaryLabel' => 'Get started',
    'primaryHref' => '/register',
]); ?>
