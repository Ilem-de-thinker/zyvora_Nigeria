<?php
declare(strict_types=1);

/**
 * Purpose: FAQ page view for GET /faq.
 * Inputs: $appName, $pageTitle, $faqs.
 * Outputs: HTML section injected into layouts/platform.
 * Security notes: Escapes all FAQ text inside partials/faq_accordion.php.
 * Uses: layouts/platform, partials/{faq_accordion,cta_band}.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'FAQ',
]);
?>
<section class="container mp-hero pb-5" style="max-width:860px;">
    <div class="mb-5 mp-reveal">
        <p class="mp-eyebrow mb-3">Frequently Asked Questions</p>
        <h1 class="mp-display mb-3">Clear answers, no jargon.</h1>
        <p class="mp-lead mb-0">Everything you need to know about WhatsApp links, pricing, and getting started with Zyvora Nigeria.</p>
    </div>
    <?php $this->insert('partials/faq_accordion', ['accordionId' => 'pageFaq', 'items' => $faqs ?? []]); ?>
</section>

<?php $this->insert('partials/cta_band', [
    'heading' => 'Still have a question?',
    'body' => 'Send us a message and our team will get back to you.',
    'primaryLabel' => 'Contact support',
    'primaryHref' => '/contact',
]); ?>
