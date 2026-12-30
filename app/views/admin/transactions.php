<?php
declare(strict_types=1);

/**
 * Purpose: Admin transactions list view showing all store orders, fees, merchant shares, and dispute/refund note modal.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $transactions, $summary, $statusFilter, $search, $csrfToken, $flashes.
 * Outputs: Summary cards, search/filter bar, read-only transactions table, and note/refund modal.
 * Security notes: Guarded by require_admin(); all output escaped; notes/refund mutation uses POST + CSRF inside modal.
 * Uses: layouts/admin, partials/dashboard_modal.php, format_naira, admin.js.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Payments</p>
    <h1 class="mp-heading h2 mb-1">Store transactions</h1>
    <p class="text-muted small mb-0">All buyer Paystack orders across verified stores with platform fee splits and dispute notes.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Paid orders</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc((string) ($summary['paid_count'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Gross volume</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc(format_naira((int) ($summary['gross_kobo'] ?? 0))) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Platform fees</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc(format_naira((int) ($summary['fees_kobo'] ?? 0))) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Merchant payouts</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc(format_naira((int) ($summary['merchant_kobo'] ?? 0))) ?></div>
        </div>
    </div>
</div>

<form method="get" action="/admin/transactions" class="card mp-card p-3 mb-3">
    <div class="row g-2 align-items-center">
        <div class="col-md-6">
            <input type="search" name="q" class="form-control form-control-sm" placeholder="Search order #, buyer email, Paystack ref, or store" value="<?= $this->esc($search) ?>">
        </div>
        <div class="col-md-4">
            <select name="status" class="form-select form-select-sm">
                <option value="">All statuses</option>
                <?php foreach (['pending', 'paid', 'shipped', 'delivered', 'cancelled', 'refunded'] as $st): ?>
                    <option value="<?= $this->esc($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $this->esc(ucfirst($st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn mp-btn-primary btn-sm">Filter</button>
        </div>
    </div>
</form>

<div class="card mp-card">
    <div class="table-responsive">
        <table class="table mp-table mb-0 align-middle small">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Store</th>
                    <th>Buyer</th>
                    <th>Total</th>
                    <th>Fee / Share</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transactions === []): ?>
                    <tr><td colspan="8" class="text-center text-muted py-5">No store transactions found.</td></tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= $this->esc((string) $tx['order_number']) ?></div>
                                <div class="text-muted"><?= $this->esc((string) $tx['paystack_reference']) ?></div>
                            </td>
                            <td><a href="/admin/merchants/<?= (int) $tx['business_id'] ?>" class="text-decoration-none"><?= $this->esc((string) $tx['store_name']) ?></a></td>
                            <td>
                                <div><?= $this->esc((string) $tx['buyer_name']) ?></div>
                                <div class="text-muted"><?= $this->esc((string) $tx['buyer_email']) ?></div>
                            </td>
                            <td class="fw-semibold"><?= $this->esc(format_naira((int) $tx['total_kobo'])) ?></td>
                            <td>
                                <div>Fee: <?= $this->esc(format_naira((int) $tx['platform_fee_kobo'])) ?></div>
                                <div class="text-muted">Store: <?= $this->esc(format_naira((int) $tx['merchant_share_kobo'])) ?></div>
                            </td>
                            <td>
                                <span class="mp-badge"><?= $this->esc(ucfirst((string) $tx['status'])) ?></span>
                                <?php if (!empty($tx['dispute_note']) || !empty($tx['refund_note'])): ?>
                                    <div class="text-danger mt-1">Has note</div>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?= $this->esc(substr((string) $tx['created_at'], 0, 10)) ?></td>
                            <td class="text-end">
                                <button type="button" class="btn mp-btn-outline btn-sm"
                                        data-admin-tx-edit
                                        data-id="<?= (int) $tx['id'] ?>"
                                        data-order-number="<?= $this->esc((string) $tx['order_number']) ?>"
                                        data-status="<?= $this->esc((string) $tx['status']) ?>"
                                        data-dispute="<?= $this->esc((string) ($tx['dispute_note'] ?? '')) ?>"
                                        data-refund="<?= $this->esc((string) ($tx['refund_note'] ?? '')) ?>"
                                        data-admin-note="<?= $this->esc((string) ($tx['admin_note'] ?? '')) ?>">
                                    Notes
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php ob_start(); ?>
<form method="post" action="/admin/transactions/note">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <input type="hidden" name="id" id="tx-note-id" value="">
    <p class="small text-muted mb-3">Order: <strong id="tx-note-number"></strong> (<span id="tx-note-status"></span>)</p>
    <div class="mb-3">
        <label for="tx-dispute-note" class="form-label small fw-semibold">Dispute note</label>
        <textarea id="tx-dispute-note" name="dispute_note" class="form-control form-control-sm" rows="2" maxlength="1000"></textarea>
    </div>
    <div class="mb-3">
        <label for="tx-refund-note" class="form-label small fw-semibold">Refund note</label>
        <textarea id="tx-refund-note" name="refund_note" class="form-control form-control-sm" rows="2" maxlength="1000"></textarea>
    </div>
    <div class="mb-3">
        <label for="tx-admin-note" class="form-label small fw-semibold">Internal admin note</label>
        <textarea id="tx-admin-note" name="admin_note" class="form-control form-control-sm" rows="2" maxlength="1000"></textarea>
    </div>
    <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" id="tx-mark-refunded" name="mark_refunded" value="1">
        <label class="form-check-label small" for="tx-mark-refunded">Mark this paid order as refunded</label>
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm">Save notes</button>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-tx-note',
    'title' => 'Transaction notes',
    'size' => 'md',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
