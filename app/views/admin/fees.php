<?php
declare(strict_types=1);

/**
 * Purpose: Admin payment fee configuration view at GET /admin/fees.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $feeConfig, $sampleTotalKobo, $sampleSplit, $csrfToken, $flashes.
 * Outputs: Form to update platform percentage fee (stored as integer basis points) and flat fee (integer kobo) + live split example.
 * Security notes: Guarded by require_admin(); CSRF on POST.
 * Uses: layouts/admin, format_naira.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
$percentDisplay = number_format(((int) $feeConfig['fee_bps']) / 100, 2, '.', '');
$flatNairaDisplay = number_format(((int) $feeConfig['flat_kobo']) / 100, 2, '.', '');
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Payments</p>
    <h1 class="mp-heading h2 mb-1">Platform payment fees</h1>
    <p class="text-muted small mb-0">Single source of truth for the fee deducted on verified-store Paystack orders via split payments.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <form method="post" action="/admin/fees/save" class="card mp-card p-4">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <div class="mb-3">
                <label for="fee-percent" class="form-label fw-semibold">Percentage fee (%)</label>
                <input id="fee-percent" name="fee_percent" type="number" min="0" max="50" step="0.01" class="form-control" required value="<?= $this->esc($percentDisplay) ?>">
                <div class="form-text">Stored strictly as integer basis points (currently <?= (int) $feeConfig['fee_bps'] ?> bps).</div>
            </div>
            <div class="mb-4">
                <label for="fee-flat" class="form-label fw-semibold">Optional flat fee (&#8358;)</label>
                <input id="fee-flat" name="flat_naira" type="number" min="0" step="0.01" class="form-control" value="<?= $this->esc($flatNairaDisplay) ?>">
                <div class="form-text">Stored strictly as integer kobo (currently <?= (int) $feeConfig['flat_kobo'] ?> kobo).</div>
            </div>
            <div>
                <button type="submit" class="btn mp-btn-primary btn-sm">Save fee settings</button>
            </div>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="card mp-card p-4 h-100">
            <h2 class="h6 fw-semibold mb-3">Example split (<?= $this->esc(format_naira((int) $sampleTotalKobo)) ?> order)</h2>
            <dl class="row small mb-0 g-2">
                <dt class="col-7 text-muted">Buyer pays</dt>
                <dd class="col-5 text-end fw-semibold"><?= $this->esc(format_naira((int) $sampleTotalKobo)) ?></dd>
                <dt class="col-7 text-muted">Platform fee</dt>
                <dd class="col-5 text-end"><?= $this->esc(format_naira((int) $sampleSplit['platform_fee_kobo'])) ?></dd>
                <dt class="col-7 text-muted">Merchant share</dt>
                <dd class="col-5 text-end fw-semibold text-success"><?= $this->esc(format_naira((int) $sampleSplit['merchant_share_kobo'])) ?></dd>
            </dl>
            <p class="small text-muted mt-3 mb-0">Calculated purely in integer kobo and sent to Paystack as <code>transaction_charge</code> alongside the merchant&apos;s subaccount code.</p>
        </div>
    </div>
</div>
