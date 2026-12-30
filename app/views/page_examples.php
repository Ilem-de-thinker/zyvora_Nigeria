<?php
declare(strict_types=1);

/**
 * Purpose: Examples storefront and business showcase view for GET /examples.
 * Inputs: $appName, $pageTitle, $activeNav.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Static editorial showcase using pure HTML/CSS swatches (no external stock images).
 * Uses: layouts/platform, partials/cta_band.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Examples',
    'activeNav' => $activeNav ?? 'examples',
]);
$examples = [
    ['type' => 'Store', 'name' => 'Zuri Linen House', 'slug' => '/zuri-linen', 'city' => 'Lagos', 'accent' => '#1b3d33', 'note' => 'Ready-to-wear resort shirts with WhatsApp size enquiries.'],
    ['type' => 'Store', 'name' => 'Oma Botanicals', 'slug' => '/oma-botanicals', 'city' => 'Abuja', 'accent' => '#6b3a2e', 'note' => 'Small-batch shea creams and soaps organized by routine.'],
    ['type' => 'Business', 'name' => 'Ade & Partners Studio', 'slug' => '/ade-studios', 'city' => 'Abuja', 'accent' => '#2c4257', 'note' => 'Interior architecture services, past work, and consultation bookings.'],
    ['type' => 'Business', 'name' => 'Nori Lens Collective', 'slug' => '/nori-lens', 'city' => 'Port Harcourt', 'accent' => '#4a3f35', 'note' => 'Editorial wedding photography packages and enquiry inbox.'],
];
?>
<section class="container mp-hero pb-4">
    <div class="mp-hero-stagger" style="max-width:62ch;">
        <p class="mp-eyebrow mb-3">Examples</p>
        <h1 class="mp-display mb-4">Calm layouts shaped by <em>your</em> brand.</h1>
        <p class="mp-lead mb-0">Every merchant page inherits a generous, mobile-first grid styled strictly from the colours and logo chosen during onboarding.</p>
    </div>
</section>

<section class="container pb-5">
    <div class="row g-4">
        <?php foreach ($examples as $ex): ?>
            <div class="col-md-6">
                <article class="card mp-card mp-card-lift overflow-hidden h-100 mp-reveal" data-mp-anim="scale">
                    <div class="p-4 text-white" style="background-color:<?= $this->esc($ex['accent']) ?>;">
                        <p class="small text-uppercase mb-1" style="opacity:0.78;letter-spacing:0.1em;">
                            <?= $this->esc($ex['type']) ?> &middot; <?= $this->esc($ex['city']) ?>
                        </p>
                        <h2 class="h3 mb-0" style="font-family:var(--mp-font-display);"><?= $this->esc($ex['name']) ?></h2>
                    </div>
                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <p class="small text-muted mb-3"><?= $this->esc($ex['note']) ?></p>
                        <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top small">
                            <code class="text-muted">zyvora.com.ng<?= $this->esc($ex['slug']) ?></code>
                            <span style="color:var(--mp-accent);font-weight:600;">Sample layout</span>
                        </div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php $this->insert('partials/cta_band', [
    'heading' => 'Make yours look just as composed.',
    'body' => 'Pick your type, claim your slug, and set your brand colour in minutes.',
    'primaryLabel' => 'Create your page',
    'primaryHref' => '/register',
]); ?>
