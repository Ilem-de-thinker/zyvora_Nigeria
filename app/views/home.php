<?php
declare(strict_types=1);

/**
 * Purpose: Editorial marketing home page view for GET /.
 * Inputs: $appName, $pageTitle, $plans, $faqs, $flashes.
 * Outputs: Full marketing home HTML injected into layouts/platform.
 * Security notes: Escapes dynamic values via $this->esc() and reusable partials.
 * Uses: layouts/platform, partials/{hero_preview,section_heading,feature_card,pricing_card,testimonial,faq_accordion,cta_band}.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Zyvora Nigeria — Get your business online in minutes',
    'flashes' => $flashes ?? [],
]);
?>
<section class="container mp-hero">
    <div class="row align-items-center g-5">
        <div class="col-lg-6 mp-hero-stagger">
            <p class="mp-eyebrow mb-3">Made for Nigerian businesses</p>
            <h1 class="mp-display mb-4">Get your business online <em>in minutes.</em></h1>
            <p class="mp-lead mb-4">
                Replace messy DM price lists with a calm, credible page at your own link. Built for product stores and service businesses—connected straight to WhatsApp.
            </p>
            <div class="d-flex flex-wrap gap-2 gap-sm-3 mb-4">
                <a class="btn mp-btn-primary text-center" href="/register">Create your free page</a>
                <a class="btn mp-btn-outline text-center" href="/examples">Explore examples</a>
            </div>
            <div class="d-flex flex-wrap gap-4 small text-muted pt-2 border-top">
                <span>No buyer checkout fees</span>
                <span>WhatsApp deep links</span>
                <span>Paystack subscriptions</span>
            </div>
        </div>
        <div class="col-lg-6 mp-reveal" data-mp-anim="scale">
            <?php $this->insert('partials/hero_preview'); ?>
        </div>
    </div>
</section>

<section class="mp-section mp-section-soft">
    <div class="container">
        <?php $this->insert('partials/section_heading', [
            'eyebrow' => 'How it works',
            'title' => 'From sign-up to shareable link in three calm steps.',
            'lead' => 'No dragging boxes or hiring a developer. Answer three short questions and share your link everywhere.',
        ]); ?>
        <div class="row g-4">
            <div class="col-md-4"><?php $this->insert('partials/feature_card', ['index' => 'Step 01', 'title' => 'Pick Store or Business', 'body' => 'Choose a product storefront with prices or a service page with portfolio and enquiries.']); ?></div>
            <div class="col-md-4"><?php $this->insert('partials/feature_card', ['index' => 'Step 02', 'title' => 'Claim your link & WhatsApp', 'body' => 'Pick your unique /{slug} address and enter your Nigerian WhatsApp number once.']); ?></div>
            <div class="col-md-4"><?php $this->insert('partials/feature_card', ['index' => 'Step 03', 'title' => 'Style & share everywhere', 'body' => 'Choose your brand colour, upload a logo, and drop your link on Instagram and WhatsApp Status.']); ?></div>
        </div>
    </div>
</section>

<section class="container mp-section">
    <?php $this->insert('partials/section_heading', [
        'eyebrow' => 'Two focused formats',
        'title' => 'Store or Business—built for how you actually sell.',
        'centered' => true,
    ]); ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card mp-card mp-card-lift h-100 p-4 p-md-5 mp-reveal" data-mp-anim="slide-left">
                <span class="mp-badge align-self-start mb-3">Store</span>
                <h3 class="h3 mb-3" style="font-family:var(--mp-font-display);">For product-based brands</h3>
                <p class="text-muted mb-4">Ideal for fashion labels, bakers, skincare shops, electronics, and Instagram sellers tired of replying &ldquo;price please?&rdquo; all day.</p>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li>Clean product catalog organized by category</li>
                    <li>Prices displayed clearly in Naira</li>
                    <li>One-tap &ldquo;Order on WhatsApp&rdquo; message with item name</li>
                </ul>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card mp-card mp-card-lift h-100 p-4 p-md-5 mp-reveal" data-mp-anim="slide-right">
                <span class="mp-badge align-self-start mb-3">Business</span>
                <h3 class="h3 mb-3" style="font-family:var(--mp-font-display);">For service-based teams</h3>
                <p class="text-muted mb-4">Ideal for designers, photographers, consultants, salons, event planners, and studios winning trust before the first call.</p>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li>Clear service listings with durations and starting rates</li>
                    <li>Visual portfolio showcasing completed work</li>
                    <li>Built-in enquiry form saved inside your dashboard</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="mp-section mp-section-soft">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 mp-reveal" data-mp-anim="slide-left">
                <p class="mp-eyebrow mb-2">Direct WhatsApp ordering</p>
                <h2 class="mp-heading mb-3">No carts. No checkout friction. Just the chat where sales close.</h2>
                <p class="mp-lead mb-4">Nigerian buyers already trust WhatsApp. Zyvora removes the awkward back-and-forth by sending a ready-written message straight to your 234 number.</p>
                <a class="btn mp-btn-outline" href="/features">See all features</a>
            </div>
            <div class="col-lg-6 mp-reveal" data-mp-anim="slide-right">
                <div class="card mp-card p-4 p-md-5">
                    <p class="mp-meta text-uppercase fw-semibold mb-3">Pre-filled customer message</p>
                    <div class="mp-wa-bubble mb-3">
                        Hello Zuri Linen House, I would like to order <strong>Adire Resort Shirt (&#8358;28,500)</strong> from your Zyvora link. Is it available in size L?
                    </div>
                    <p class="small text-muted mb-0">Zero commission deducted. Arrange delivery and payment directly with your customer.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container mp-section">
    <?php $this->insert('partials/section_heading', [
        'eyebrow' => 'Built with restraint',
        'title' => 'Everything you need to look established—nothing bloated.',
    ]); ?>
    <div class="row g-4">
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '01', 'title' => 'Mobile-first pages', 'body' => 'Loads briskly on 3G/4G connections and feels like a bespoke website on every phone.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '02', 'title' => 'Your own brand tone', 'body' => 'Upload a logo and apply your chosen brand colour across your public page automatically.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '03', 'title' => 'Reserved clean links', 'body' => 'Claim zyvora.com.ng/your-brand with live availability checks so your address stays memorable.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '04', 'title' => 'Enquiry inbox', 'body' => 'Service businesses keep every client request organized by name, phone, and message.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '05', 'title' => 'Fast image handling', 'body' => 'Uploads are checked, resized, and optimized automatically for crisp mobile viewing.']); ?></div>
        <div class="col-md-6 col-lg-4"><?php $this->insert('partials/feature_card', ['index' => '06', 'title' => 'Simple Naira billing', 'body' => 'Start free. Upgrade through Paystack only when your catalogue or team grows.']); ?></div>
    </div>
</section>

<section class="mp-section mp-section-soft">
    <div class="container">
        <?php $this->insert('partials/section_heading', [
            'eyebrow' => 'Pricing teaser',
            'title' => 'Simple plans in Naira. Zero sales commission.',
            'centered' => true,
        ]); ?>
        <div class="row g-4">
            <?php foreach (($plans ?? []) as $plan): ?>
                <div class="col-lg-4"><?php $this->insert('partials/pricing_card', ['plan' => $plan]); ?></div>
            <?php endforeach; ?>
        </div>
        <p class="text-center mt-4 mb-0 small"><a href="/pricing">Compare monthly and yearly billing &rarr;</a></p>
    </div>
</section>

<section class="container mp-section">
    <?php $this->insert('partials/section_heading', [
        'eyebrow' => 'Merchant voices',
        'title' => 'Quiet confidence for growing Nigerian brands.',
    ]); ?>
    <div class="row g-4">
        <div class="col-md-4"><?php $this->insert('partials/testimonial', ['quote' => 'Customers stopped asking for a PDF catalogue. I send one link and orders arrive on WhatsApp already formatted.', 'name' => 'Kemi Balogun', 'business' => 'Solis Homeware', 'city' => 'Lagos']); ?></div>
        <div class="col-md-4"><?php $this->insert('partials/testimonial', ['quote' => 'Our studio finally has a clean portfolio link for Instagram bios without paying for a complex website build.', 'name' => 'Chidi Okonkwo', 'business' => 'Forme Interiors', 'city' => 'Abuja']); ?></div>
        <div class="col-md-4"><?php $this->insert('partials/testimonial', ['quote' => 'Setup took less than five minutes on my phone, and every bride can browse our packages before messaging.', 'name' => 'Aisha Bello', 'business' => 'Velvet Atelier', 'city' => 'Port Harcourt']); ?></div>
    </div>
</section>

<section class="mp-section mp-section-soft">
    <div class="container" style="max-width:820px;">
        <?php $this->insert('partials/section_heading', ['eyebrow' => 'FAQ', 'title' => 'Common questions', 'centered' => true]); ?>
        <?php $this->insert('partials/faq_accordion', ['accordionId' => 'homeFaq', 'items' => $faqs ?? []]); ?>
    </div>
</section>

<?php $this->insert('partials/cta_band', [
    'heading' => 'Put your business at a link you are proud to share.',
    'body' => 'Start free in minutes—no card required, no buyer checkout fees.',
    'primaryLabel' => 'Create your page',
    'primaryHref' => '/register',
]); ?>
