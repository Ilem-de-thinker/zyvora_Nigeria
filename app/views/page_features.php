<?php
declare(strict_types=1);

/**
 * Purpose: Features marketing page view for GET /features.
 * Inputs: $appName, $pageTitle, $activeNav.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Static read-only view; escapes values via partials.
 * Uses: layouts/platform, partials/{section_heading,feature_card,cta_band}.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Features',
    'activeNav' => $activeNav ?? 'features',
]);
?>
<section class="container mp-hero pb-4">
    <div class="mp-hero-stagger" style="max-width:62ch;">
        <p class="mp-eyebrow mb-3">Features</p>
        <h1 class="mp-display mb-4">Thoughtful tools for <em>credible</em> business pages.</h1>
        <p class="mp-lead mb-0">Every feature exists to help Nigerian customers understand what you offer and reach you fast—without clutter or learning curves.</p>
    </div>
</section>

<section class="container pb-5">
    <div class="row g-4">
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '01', 'tag' => 'Store', 'title' => 'Categorised product listings', 'body' => 'Group products clearly, highlight availability, and show crisp Naira prices with zero spreadsheet confusion.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '02', 'tag' => 'Store', 'title' => 'Pre-filled WhatsApp orders', 'body' => 'Every product button opens WhatsApp with the item name and price already written for your buyer.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '03', 'tag' => 'Business', 'title' => 'Service packages & durations', 'body' => 'Present each service with a clear summary, starting price or custom label, and expected timeline.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '04', 'tag' => 'Business', 'title' => 'Portfolio showcase', 'body' => 'Publish completed client projects with clean resized photography so visitors see the quality of your work.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '05', 'tag' => 'All', 'title' => 'Custom brand styling', 'body' => 'Apply your chosen accent colour and logo consistently across your public storefront or studio page.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '06', 'tag' => 'All', 'title' => 'Hardened security', 'body' => 'Automatic MIME-verified image uploads, CSRF protection, rate-limited forms, and strict per-merchant isolation.']); ?></div>
    </div>
</section>

<?php $this->insert('partials/cta_band', [
    'heading' => 'Simple enough to finish before lunch.',
    'body' => 'Create your account and see your public page come together in three short steps.',
    'primaryLabel' => 'Start free',
    'primaryHref' => '/register',
]); ?>
