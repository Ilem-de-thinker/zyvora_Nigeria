<?php
declare(strict_types=1);

/**
 * Purpose: How It Works page view for GET /how-it-works.
 * Inputs: $appName, $pageTitle, $activeNav.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Static read-only view.
 * Uses: layouts/platform, partials/{feature_card,cta_band}.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'How it works',
    'activeNav' => $activeNav ?? 'how',
]);
?>
<section class="container mp-hero pb-4">
    <div class="mp-reveal" style="max-width:62ch;">
        <p class="mp-eyebrow mb-3">How it works</p>
        <h1 class="mp-display mb-4">Three quiet steps from idea to <em>live link.</em></h1>
        <p class="mp-lead mb-0">No coding, no theme marketplaces, and no payment gateway approvals needed to start receiving customer chats.</p>
    </div>
</section>

<section class="container pb-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card mp-card h-100 p-4 mp-reveal">
                <p class="mp-stat mb-3" style="color:var(--mp-accent);">01</p>
                <h2 class="h4 mb-2">Choose your format</h2>
                <p class="text-muted small mb-0">Tell us whether you run a product-based <strong>Store</strong> or a service-based <strong>Business</strong>. We tailor your dashboard checklist and public layout automatically.</p>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mp-card h-100 p-4 mp-reveal">
                <p class="mp-stat mb-3" style="color:var(--mp-accent);">02</p>
                <h2 class="h4 mb-2">Claim your slug &amp; WhatsApp</h2>
                <p class="text-muted small mb-0">Reserve your custom link (like <code>zyvora.com.ng/your-brand</code>) with live availability checking, pick your category, and add your Nigerian WhatsApp number.</p>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mp-card h-100 p-4 mp-reveal">
                <p class="mp-stat mb-3" style="color:var(--mp-accent);">03</p>
                <h2 class="h4 mb-2">Style &amp; start sharing</h2>
                <p class="text-muted small mb-0">Select a curated swatch or custom brand colour, upload your logo, and share your link across Instagram, TikTok, X, and WhatsApp Status.</p>
            </div>
        </div>
    </div>
</section>

<?php $this->insert('partials/cta_band', [
    'heading' => 'Ready for step one?',
    'body' => 'Your page link is waiting—create an account in under a minute.',
    'primaryLabel' => 'Create your page',
    'primaryHref' => '/register',
]); ?>
