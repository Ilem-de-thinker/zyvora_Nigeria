<?php
declare(strict_types=1);

/**
 * Purpose: Refund Policy legal page view for GET /refund-policy.
 * Inputs: $appName, $pageTitle.
 * Outputs: Readable editorial refund policy HTML.
 * Security notes: Static trusted text aligned with merchant-subscription-only revenue model.
 * Uses: layouts/platform.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Refund policy',
]);
?>
<article class="container mp-hero pb-5" style="max-width:780px;">
    <p class="mp-eyebrow mb-3">Legal</p>
    <h1 class="mp-display mb-3"><?= $this->esc((string) ($legalPage['title'] ?? 'Refund policy')) ?></h1>
    <p class="small text-muted mb-5">Last updated: <?= !empty($legalPage['updated_at']) ? $this->esc(substr((string) $legalPage['updated_at'], 0, 10)) : 'December 2026' ?></p>

    <?php if (!empty($legalPage['content'])): ?>
        <?php foreach (preg_split('/\R{2,}/', trim((string) $legalPage['content'])) ?: [] as $para): ?>
            <p class="text-muted mb-4"><?= nl2br($this->esc(trim($para))) ?></p>
        <?php endforeach; ?>
    <?php else: ?>
    <h2 class="h4 mb-2">1. Merchant subscriptions only</h2>
    <p class="text-muted mb-4">This policy covers Zyvora subscription fees paid by merchants through Paystack. Because Zyvora does not process buyer-to-merchant orders or hold buyer funds, refunds for goods or services bought from a merchant must be arranged directly with that merchant.</p>

    <h2 class="h4 mb-2">2. Monthly and yearly subscription refunds</h2>
    <p class="text-muted mb-4">If you were charged in error, charged twice for the same billing period, or experience an unresolved platform outage within 7 days of your initial paid upgrade, reach out via our <a href="/contact">contact form</a> with your Paystack reference and we will review a full refund.</p>

    <h2 class="h4 mb-2">3. Cancellations</h2>
    <p class="text-muted mb-0">You may cancel your subscription at any time to stop future renewals. Your paid plan stays active until the end of the current billing cycle, after which partial-month prorated refunds do not apply except where required by law.</p>
    <?php endif; ?>
</article>
