<?php
declare(strict_types=1);

/**
 * Purpose: Merchant Payouts & Online Payments setup view at GET /dashboard/payouts.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $eligibility, $feeConfig, $banks, $earnings, $paystackConfigured, $csrfToken, $flashes.
 * Outputs: KYC gate banner, online payments toggle, bank verification/subaccount form, and earnings cards.
 * Security notes: Displays only masked account last 4 digits and bank name; CSRF on every POST; never exposes secret keys.
 * Uses: layouts/dashboard, format_naira.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
$feePercent = number_format(((int) ($feeConfig['fee_bps'] ?? 0)) / 100, 2);
$flatKobo = (int) ($feeConfig['flat_kobo'] ?? 0);
$hasSub = !empty($eligibility['has_subaccount']);
$canToggleOn = !empty($eligibility['is_active']) && !empty($eligibility['kyc_approved']) && empty($eligibility['admin_disabled']) && $hasSub;
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Store payments</p>
    <h1 class="mp-heading h2 mb-1">Payouts &amp; online checkout</h1>
    <p class="text-muted small mb-0">Receive card, transfer, and USSD payments through Paystack. Platform fee: <?= $this->esc($feePercent) ?>%<?= $flatKobo > 0 ? ' + ' . $this->esc(format_naira($flatKobo)) : '' ?> per paid order.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Paid orders</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc((string) ($earnings['paid_count'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Gross sales</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc(format_naira((int) ($earnings['gross_kobo'] ?? 0))) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Platform fees</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc(format_naira((int) ($earnings['fee_kobo'] ?? 0))) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Your net share</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc(format_naira((int) ($earnings['net_kobo'] ?? 0))) ?></div>
        </div>
    </div>
</div>

<div class="d-grid gap-4">
    <div class="card mp-card p-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <h2 class="h5 fw-semibold mb-1">Online payments status</h2>
                <?php if (!empty($eligibility['online_enabled']) && !empty($eligibility['eligible'])): ?>
                    <p class="small text-success mb-0">Live — verified buyers can click &ldquo;Pay now&rdquo; or still order on WhatsApp.</p>
                <?php else: ?>
                    <p class="small text-muted mb-0"><?= $this->esc((string) ($eligibility['reason'] ?: 'Online payments are turned off. WhatsApp ordering stays active.')) ?></p>
                <?php endif; ?>
            </div>
            <form method="post" action="/dashboard/payouts/toggle" class="flex-shrink-0">
                <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                <?php if (!empty($eligibility['online_enabled'])): ?>
                    <input type="hidden" name="enabled" value="0">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Turn off Pay now</button>
                <?php else: ?>
                    <input type="hidden" name="enabled" value="1">
                    <button type="submit" class="btn mp-btn-primary btn-sm" <?= $canToggleOn ? '' : 'disabled' ?>>Switch on Pay now</button>
                <?php endif; ?>
            </form>
        </div>

        <hr class="my-3">
        <div class="d-flex flex-wrap gap-3 small">
            <span>KYC: <strong><?= $this->esc(ucfirst((string) ($eligibility['kyc_status'] ?? 'none'))) ?></strong></span>
            <span>Payout account: <strong><?= $hasSub ? 'Verified' : 'Not set up' ?></strong></span>
            <span>Admin control: <strong><?= !empty($eligibility['admin_disabled']) ? 'Disabled' : 'Allowed' ?></strong></span>
        </div>
        <?php if (empty($eligibility['kyc_approved'])): ?>
            <div class="mt-3">
                <a href="/dashboard/verification" class="btn mp-btn-primary btn-sm">Unlock online payments (Verify KYC)</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="card mp-card p-4">
        <h2 class="h5 fw-semibold mb-1">Payout bank account</h2>
        <p class="small text-muted mb-3">Settlements go straight to your bank through Paystack. We store only your subaccount code and the last 4 digits.</p>

        <?php if ($hasSub): ?>
            <div class="p-3 rounded-3 mb-4" style="background:var(--mp-bg-alt,#f5f2eb);border:1px solid var(--mp-border,#e2ddd3);">
                <div class="fw-semibold"><?= $this->esc((string) ($business['payout_bank_name'] ?? 'Bank')) ?></div>
                <div class="small text-muted"><?= $this->esc((string) ($business['payout_account_name'] ?? '')) ?> · ••••<?= $this->esc((string) ($business['payout_account_last4'] ?? '')) ?></div>
                <div class="small text-muted mt-1">Subaccount code: <code><?= $this->esc((string) ($business['paystack_subaccount_code'] ?? '')) ?></code></div>
            </div>
        <?php endif; ?>

        <?php if (!$paystackConfigured): ?>
            <div class="alert alert-warning small mb-3" role="status">Paystack secret key is not configured yet in this environment. Live bank verification will activate once configured.</div>
        <?php endif; ?>

        <form method="post" action="/dashboard/payouts/account">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="payout-bank">Bank</label>
                    <select id="payout-bank" name="bank_code" class="form-select" required <?= empty($eligibility['kyc_approved']) ? 'disabled' : '' ?>>
                        <option value="">Choose your bank</option>
                        <?php foreach ($banks as $bank): ?>
                            <option value="<?= $this->esc($bank['code']) ?>" <?= ((string) ($business['payout_bank_code'] ?? '') === $bank['code']) ? 'selected' : '' ?>>
                                <?= $this->esc($bank['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="payout-account">10-digit account number (NUBAN)</label>
                    <input id="payout-account" name="account_number" type="text" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" class="form-control" placeholder="0123456789" autocomplete="off" required <?= empty($eligibility['kyc_approved']) ? 'disabled' : '' ?>>
                </div>
            </div>
            <button type="submit" class="btn mp-btn-primary btn-sm" <?= (empty($eligibility['kyc_approved']) || !empty($eligibility['admin_disabled'])) ? 'disabled' : '' ?>>
                <?= $hasSub ? 'Update &amp; verify bank account' : 'Verify &amp; connect bank account' ?>
            </button>
        </form>
    </div>
</div>
