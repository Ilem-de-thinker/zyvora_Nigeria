<?php
declare(strict_types=1);

/**
 * Purpose: Privacy Policy legal page view for GET /privacy.
 * Inputs: $appName, $pageTitle.
 * Outputs: Readable editorial privacy policy HTML.
 * Security notes: Static trusted text aligned with actual data storage practices.
 * Uses: layouts/platform.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Privacy policy',
]);
?>
<article class="container mp-hero pb-5" style="max-width:780px;">
    <p class="mp-eyebrow mb-3">Legal</p>
    <h1 class="mp-display mb-3"><?= $this->esc((string) ($legalPage['title'] ?? 'Privacy policy')) ?></h1>
    <p class="small text-muted mb-5">Last updated: <?= !empty($legalPage['updated_at']) ? $this->esc(substr((string) $legalPage['updated_at'], 0, 10)) : 'December 2026' ?></p>

    <?php if (!empty($legalPage['content'])): ?>
        <?php foreach (preg_split('/\R{2,}/', trim((string) $legalPage['content'])) ?: [] as $para): ?>
            <p class="text-muted mb-4"><?= nl2br($this->esc(trim($para))) ?></p>
        <?php endforeach; ?>
    <?php else: ?>
    <h2 class="h4 mb-2">1. Information we collect</h2>
    <p class="text-muted mb-4">When you create an account we collect your name, email address, and a securely hashed password. When you complete onboarding we store your business name, type, slug, category, Nigerian WhatsApp number, chosen brand colour, and optional logo. Messages sent via our contact form or merchant enquiry forms are stored to respond to your request.</p>

    <h2 class="h4 mb-2">2. How we protect your data</h2>
    <p class="text-muted mb-4">Passwords are hashed with PHP&rsquo;s modern password hashing algorithm. Sessions use HttpOnly and SameSite protections. Uploaded images are checked by file content, resized, and saved under random filenames outside script-executable paths. We never sell personal data to third parties.</p>

    <h2 class="h4 mb-2">3. Payments and external services</h2>
    <p class="text-muted mb-4">Merchant subscription payments are processed directly by Paystack; we do not store card numbers on Zyvora Nigeria servers. WhatsApp deep links take visitors directly to WhatsApp outside our platform.</p>

    <h2 class="h4 mb-2">4. Your choices and deletion requests</h2>
    <p class="text-muted mb-0">You may request correction or deletion of your account data anytime by messaging us via the <a href="/contact">contact form</a>.</p>
    <?php endif; ?>
</article>
