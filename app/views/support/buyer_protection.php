<?php
declare(strict_types=1);

/**
 * Purpose: Public Buyer Protection page view for GET /buyer-protection.
 * Inputs: $supportCfg, $appName, $baseDomain, $brand, $csrfToken, $flashes.
 * Outputs: Clear Nigerian buyer protection commitment explaining escalations, dispute windows, evidence, and refunds.
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Buyer Protection',
    'baseDomain' => $baseDomain ?? '',
    'brand' => $brand ?? [],
    'csrfToken' => $csrfToken ?? '',
    'flashes' => $flashes ?? [],
]);
$escHrs = (int) ($supportCfg['escalation_after_hours'] ?? 72);
$dispHrs = (int) ($supportCfg['dispute_window_hours'] ?? 72);
?>
<section class="container mp-section" style="max-width:860px;">
    <p class="mp-eyebrow mb-2">Trust &amp; Safety</p>
    <h1 class="mp-heading mb-3">Buyer Protection on <?= $this->esc((string) ($brand['name'] ?? 'Zyvora Nigeria')) ?></h1>
    <p class="mp-lead mb-5">Every verified store on <?= $this->esc((string) ($appName ?? 'Zyvora NG')) ?> agrees to fair fulfillment, transparent communication, and timely dispute resolution.</p>

    <div class="d-grid gap-4">
        <div class="card mp-card p-4">
            <h2 class="h5 fw-semibold mb-2">1. Talk directly with the store first</h2>
            <p class="text-muted small mb-0">Use <strong>Need help with this order?</strong> on your order status page or chat on WhatsApp to ask about delivery timing, sizing, or exchanges. You receive a private link to track every reply—no account required.</p>
        </div>
        <div class="card mp-card p-4">
            <h2 class="h5 fw-semibold mb-2">2. Escalate to <?= $this->esc((string) ($appName ?? 'Zyvora NG')) ?> when needed</h2>
            <p class="text-muted small mb-0">For verified paid orders, you can escalate an unanswered issue after <strong><?= $escHrs ?> hours</strong>, or immediately for suspected non-delivery, wrong/damaged items, or suspected scams. Upload receipts, screenshots, or delivery photos privately.</p>
        </div>
        <div class="card mp-card p-4">
            <h2 class="h5 fw-semibold mb-2">3. Fair <?= $dispHrs ?>-hour seller response window</h2>
            <p class="text-muted small mb-0">Once escalated, the seller has <strong><?= $dispHrs ?> hours</strong> to share dispatch proof or propose a solution. Our Trust &amp; Safety team reviews both sides and may issue a refund, require replacement, warn the store, or restrict selling privileges.</p>
        </div>
        <div class="card mp-card p-4">
            <h2 class="h5 fw-semibold mb-2">4. Report suspicious stores anytime</h2>
            <p class="text-muted small mb-0">Spotted fraud, counterfeit goods, or harassment? Use <strong>Report this store</strong> at the bottom of any storefront to send evidence straight to our moderation queue—no account required.</p>
        </div>
    </div>

    <div class="card mp-card p-4 mt-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
        <div>
            <p class="fw-semibold mb-1">Support hours</p>
            <p class="small text-muted mb-0"><?= $this->esc((string) ($supportCfg['support_hours'] ?? 'Mon–Sat, 9:00am–6:00pm WAT')) ?></p>
        </div>
        <a href="/help" class="btn mp-btn-outline btn-sm">Visit Help Centre</a>
    </div>
</section>
