<?php
declare(strict_types=1);

/**
 * Purpose: Read-only Store orders list view with earnings summary and order detail modal.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $orders, $earnings, $statusFilter, $csrfToken, $flashes.
 * Outputs: Earnings cards, status filter chips, read-only orders table, and modal for viewing/updating an order.
 * Security notes: Scoped to business_id server-side; all output escaped; status updates use POST + CSRF inside modal.
 * Uses: layouts/dashboard, partials/dashboard_modal.php, format_naira, orders_dashboard.js.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
$filters = [
    '' => 'All',
    'paid' => 'Paid',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'pending' => 'Pending',
    'cancelled' => 'Cancelled',
    'refunded' => 'Refunded',
];
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">Store</p>
        <h1 class="mp-heading h2 mb-1">Orders</h1>
        <p class="text-muted small mb-0">Paid online orders, delivery details, and settlement breakdown.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/dashboard/export/orders" class="btn mp-btn-outline btn-sm"><i class="bi bi-download me-1" aria-hidden="true"></i>Export CSV</a>
        <a href="/dashboard/payouts" class="btn mp-btn-outline btn-sm">Payout settings</a>
    </div>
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
            <div class="small text-muted">Gross volume</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc(format_naira((int) ($earnings['gross_kobo'] ?? 0))) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Platform fee</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc(format_naira((int) ($earnings['fee_kobo'] ?? 0))) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card mp-card p-3">
            <div class="small text-muted">Net earnings</div>
            <div class="h4 fw-semibold mb-0 mt-1"><?= $this->esc(format_naira((int) ($earnings['net_kobo'] ?? 0))) ?></div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ($filters as $val => $label): ?>
        <a href="/dashboard/orders<?= $val !== '' ? '?status=' . $this->esc($val) : '' ?>"
           class="btn btn-sm <?= $statusFilter === $val ? 'mp-btn-primary' : 'mp-btn-outline' ?>">
            <?= $this->esc($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="card mp-card">
    <div class="table-responsive">
        <table class="table mp-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Buyer</th>
                    <th>Total</th>
                    <th>Your share</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">No orders match this filter yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td class="fw-semibold"><?= $this->esc((string) $ord['order_number']) ?></td>
                            <td>
                                <div><?= $this->esc((string) $ord['buyer_name']) ?></div>
                                <div class="small text-muted"><?= $this->esc((string) $ord['buyer_phone']) ?></div>
                            </td>
                            <td><?= $this->esc(format_naira((int) $ord['total_kobo'])) ?></td>
                            <td><?= $this->esc(format_naira((int) $ord['merchant_share_kobo'])) ?></td>
                            <td><span class="mp-badge"><?= $this->esc(ucfirst((string) $ord['status'])) ?></span></td>
                            <td class="small text-muted"><?= $this->esc(substr((string) $ord['created_at'], 0, 10)) ?></td>
                            <td class="text-end">
                                <button type="button" class="btn mp-btn-outline btn-sm js-mp-order-view" data-id="<?= (int) $ord['id'] ?>">Details</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php ob_start(); ?>
<div id="mp-order-detail-body" class="small">
    <p class="text-muted mb-0">Loading order details&hellip;</p>
</div>
<hr class="my-3">
<form id="mp-order-status-form" method="post" action="/dashboard/orders/status">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <input type="hidden" name="id" id="mp-order-status-id" value="">
    <label for="mp-order-status-select" class="form-label small fw-semibold">Update fulfillment status</label>
    <div class="d-flex flex-wrap gap-2">
        <select id="mp-order-status-select" name="status" class="form-select form-select-sm" style="max-width:200px;">
            <option value="shipped">Shipped</option>
            <option value="delivered">Delivered</option>
            <option value="cancelled">Cancelled</option>
            <option value="refunded">Refunded</option>
        </select>
        <button type="submit" class="btn mp-btn-primary btn-sm">Update status</button>
        <a id="mp-order-wa-link" href="#" target="_blank" rel="noopener" class="btn mp-btn-outline btn-sm ms-auto d-none">Message on WhatsApp</a>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-order-detail',
    'title' => 'Order details',
    'titleId' => 'mp-modal-order-title',
    'size' => 'md',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
<script src="/assets/js/orders_dashboard.js"></script>
