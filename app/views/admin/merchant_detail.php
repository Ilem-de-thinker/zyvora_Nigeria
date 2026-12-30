<?php
declare(strict_types=1);

/**
 * Purpose: Admin merchant detail view with suspend/reactivate modal, subscriptions, and KYC history.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $merchant, $productCount, $serviceCount, $enquiryCount,
 *         $subscriptions, $kycRows, $subHealth, $csrfToken, $flashes.
 * Outputs: Merchant detail page inside layouts/admin with stacked status confirmation modal.
 * Security notes: Status mutation uses POST + CSRF inside modal; escapes all merchant data.
 * Uses: layouts/admin, partials/dashboard_modal.php, format_naira.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
$isSuspended = (string) $merchant['status'] === 'suspended';
$nextStatus = $isSuspended ? 'active' : 'suspended';
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <a href="/admin/merchants" class="small text-muted text-decoration-none">&larr; Back to merchants</a>
        <h1 class="mp-heading h2 mt-1 mb-1"><?= $this->esc((string) $merchant['name']) ?></h1>
        <div class="small text-muted">/<?= $this->esc((string) $merchant['slug']) ?> · <?= $this->esc((string) $merchant['owner_email']) ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="/<?= $this->esc((string) $merchant['slug']) ?>" target="_blank" rel="noopener" class="btn mp-btn-outline btn-sm">View page</a>
        <button type="button" class="btn <?= $isSuspended ? 'mp-btn-primary' : 'btn-danger' ?> btn-sm" data-mp-modal-open="mp-modal-merchant-status">
            <?= $isSuspended ? 'Reactivate merchant' : 'Suspend merchant' ?>
        </button>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Status</div>
            <div class="fw-semibold mt-1"><?= $this->esc(ucfirst((string) $merchant['status'])) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Subscription</div>
            <div class="fw-semibold mt-1"><?= $this->esc((string) $subHealth['plan_name']) ?> (<?= $this->esc(ucfirst((string) $subHealth['status'])) ?>)</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted"><?= (string) $merchant['type'] === 'store' ? 'Products' : 'Services' ?></div>
            <div class="fw-semibold mt-1"><?= $this->esc((string) ((string) $merchant['type'] === 'store' ? $productCount : $serviceCount)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Enquiries / WA clicks</div>
            <div class="fw-semibold mt-1"><?= $this->esc((string) $enquiryCount) ?> / <?= $this->esc((string) $merchant['whatsapp_clicks']) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mp-card h-100">
            <div class="p-3 border-bottom"><h2 class="h6 fw-semibold mb-0">Profile details</h2></div>
            <dl class="row p-3 mb-0 small g-2">
                <dt class="col-4 text-muted">Owner</dt><dd class="col-8"><?= $this->esc((string) $merchant['owner_name']) ?></dd>
                <dt class="col-4 text-muted">Type</dt><dd class="col-8"><?= $this->esc(ucfirst((string) $merchant['type'])) ?></dd>
                <dt class="col-4 text-muted">Category</dt><dd class="col-8"><?= $this->esc((string) ($merchant['category'] ?? '—')) ?></dd>
                <dt class="col-4 text-muted">WhatsApp</dt><dd class="col-8"><?= $this->esc((string) ($merchant['whatsapp_number'] ?? '—')) ?></dd>
                <dt class="col-4 text-muted">Email</dt><dd class="col-8"><?= $this->esc((string) ($merchant['contact_email'] ?: $merchant['owner_email'])) ?></dd>
                <dt class="col-4 text-muted">Joined</dt><dd class="col-8"><?= $this->esc(substr((string) $merchant['created_at'], 0, 10)) ?></dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mp-card h-100">
            <div class="p-3 border-bottom"><h2 class="h6 fw-semibold mb-0">Subscription history</h2></div>
            <div class="table-responsive">
                <table class="table mp-table mb-0 small align-middle">
                    <thead><tr><th>Plan</th><th>Cycle</th><th>Amount</th><th>Status</th><th>Ends</th></tr></thead>
                    <tbody>
                        <?php if ($subscriptions === []): ?>
                            <tr><td colspan="5" class="text-muted text-center py-3">No paid subscription records.</td></tr>
                        <?php else: ?>
                            <?php foreach ($subscriptions as $sub): ?>
                                <tr>
                                    <td><?= $this->esc((string) $sub['plan_name']) ?></td>
                                    <td><?= $this->esc(ucfirst((string) $sub['billing_cycle'])) ?></td>
                                    <td><?= $this->esc(format_naira((int) $sub['amount_kobo'])) ?></td>
                                    <td><span class="mp-badge"><?= $this->esc(ucfirst((string) $sub['status'])) ?></span></td>
                                    <td class="text-muted"><?= !empty($sub['ends_at']) ? $this->esc(substr((string) $sub['ends_at'], 0, 10)) : '—' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ((string) $merchant['type'] === 'store'): ?>
    <?php $payDisabled = (int) ($merchant['admin_payments_disabled'] ?? 0) === 1; ?>
    <div class="card mp-card p-3 mt-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
        <div class="small">
            <div class="fw-semibold">Store online payments</div>
            <div class="text-muted">
                Toggle: <?= (int) ($merchant['online_payments_enabled'] ?? 0) === 1 ? 'On' : 'Off' ?>
                · Admin status: <strong><?= $payDisabled ? 'Disabled' : 'Allowed' ?></strong>
                <?php if (!empty($merchant['payout_account_last4'])): ?>
                    · Payout: <?= $this->esc((string) ($merchant['payout_bank_name'] ?? 'Bank')) ?> ••••<?= $this->esc((string) $merchant['payout_account_last4']) ?>
                <?php else: ?>
                    · Payout: Not configured
                <?php endif; ?>
            </div>
        </div>
        <button type="button" class="btn <?= $payDisabled ? 'mp-btn-primary' : 'btn-outline-danger' ?> btn-sm flex-shrink-0" data-mp-modal-open="mp-modal-store-payments">
            <?= $payDisabled ? 'Re-allow payments' : 'Disable payments' ?>
        </button>
    </div>
    <?php ob_start(); ?>
    <form method="post" action="/admin/merchants/<?= (int) $merchant['id'] ?>/payments">
        <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
        <input type="hidden" name="disable" value="<?= $payDisabled ? '0' : '1' ?>">
        <p class="small text-muted mb-3">
            <?= $payDisabled
                ? 'This allows the store to turn Pay now back on if its KYC is approved and payout account is connected.'
                : 'This immediately hides Pay now and blocks new checkout requests for this store. WhatsApp ordering stays active.' ?>
        </p>
        <div class="mb-3">
            <label for="pay-ctrl-reason" class="form-label small fw-semibold">Reason (audit log)</label>
            <input type="text" id="pay-ctrl-reason" name="reason" class="form-control form-control-sm" maxlength="240" placeholder="Optional internal reason">
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
            <button type="submit" class="btn <?= $payDisabled ? 'mp-btn-primary' : 'btn-danger' ?> btn-sm px-3">
                <?= $payDisabled ? 'Confirm re-allow' : 'Confirm disable' ?>
            </button>
        </div>
    </form>
    <?php
    $this->insert('partials/dashboard_modal', [
        'id' => 'mp-modal-store-payments',
        'title' => $payDisabled ? 'Re-allow online payments' : 'Disable online payments',
        'size' => 'sm',
        'bodyHtml' => (string) ob_get_clean(),
    ]);
    ?>
<?php endif; ?>

<?php ob_start(); ?>
<form method="post" action="/admin/merchants/<?= (int) $merchant['id'] ?>/status">
    <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
    <input type="hidden" name="status" value="<?= $this->esc($nextStatus) ?>">
    <p class="small text-muted mb-3">
        <?= $isSuspended
            ? 'Reactivating will allow this merchant’s public page to go live again.'
            : 'Suspending immediately hides this merchant’s public page from visitors and /explore.' ?>
    </p>
    <div class="mb-3">
        <label for="status-reason" class="form-label small fw-semibold">Internal note (optional)</label>
        <input type="text" id="status-reason" name="reason" class="form-control form-control-sm" maxlength="240" placeholder="Reason recorded in audit log">
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn <?= $isSuspended ? 'mp-btn-primary' : 'btn-danger' ?> btn-sm px-3">
            <?= $isSuspended ? 'Confirm reactivate' : 'Confirm suspend' ?>
        </button>
    </div>
</form>
<?php
$statusBody = (string) ob_get_clean();
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-merchant-status',
    'title' => $isSuspended ? 'Reactivate merchant' : 'Suspend merchant',
    'size' => 'sm',
    'bodyHtml' => $statusBody,
]);
?>
