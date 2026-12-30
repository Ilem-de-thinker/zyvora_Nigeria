<?php
declare(strict_types=1);

/**
 * Purpose: Terms of Service legal page view for GET /terms.
 * Inputs: $appName, $pageTitle.
 * Outputs: Readable editorial legal page HTML.
 * Security notes: Static trusted text.
 * Uses: layouts/platform.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Terms of service',
]);
?>
<article class="container mp-hero pb-5" style="max-width:780px;">
    <p class="mp-eyebrow mb-3">Legal</p>
    <h1 class="mp-display mb-3"><?= $this->esc((string) ($legalPage['title'] ?? 'Terms of service')) ?></h1>
    <p class="small text-muted mb-5">Last updated: <?= !empty($legalPage['updated_at']) ? $this->esc(substr((string) $legalPage['updated_at'], 0, 10)) : 'December 2026' ?></p>

    <?php if (!empty($legalPage['content'])): ?>
        <?php foreach (preg_split('/\R{2,}/', trim((string) $legalPage['content'])) ?: [] as $para): ?>
            <p class="text-muted mb-4"><?= nl2br($this->esc(trim($para))) ?></p>
        <?php endforeach; ?>
    <?php else: ?>
    <h2 class="h4 mb-2">1. What Zyvora Nigeria provides</h2>
    <p class="text-muted mb-4">Zyvora Nigeria provides hosted public pages (<code>/{slug}</code>), a merchant dashboard, and tools to help Nigerian businesses display products or services and connect with customers via WhatsApp. Zyvora Nigeria does not process buyer payments, hold customer funds, or act as a party to transactions between merchants and buyers.</p>

    <h2 class="h4 mb-2">2. Merchant accounts and responsibilities</h2>
    <p class="text-muted mb-4">You must provide accurate contact information, keep your login credentials secure, and ensure that every product, service, image, and price listed on your page complies with Nigerian law. We may suspend accounts used for fraud, impersonation, or unlawful goods.</p>

    <h2 class="h4 mb-2">3. Reserved links and acceptable use</h2>
    <p class="text-muted mb-4">Business slugs are assigned on a first-come, first-served basis and must not infringe trademarks or mimic system paths (such as <code>admin</code>, <code>login</code>, or <code>billing</code>).</p>

    <h2 class="h4 mb-2">4. Subscriptions</h2>
    <p class="text-muted mb-4">Optional paid plans are billed in Nigerian Naira through Paystack according to the active rate published on our <a href="/pricing">pricing page</a>. Paid features remain available until the end of the current paid period if cancelled.</p>

    <h2 class="h4 mb-2">5. Contact</h2>
    <p class="text-muted mb-0">Questions about these terms can be sent through our <a href="/contact">contact form</a>.</p>
    <?php endif; ?>
</article>
