<?php
declare(strict_types=1);

/**
 * Purpose: Admin plans editor view showing integer kobo pricing and limits with edit modal.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $plans, $csrfToken, $flashes.
 * Outputs: Plans table and reusable edit modal inside layouts/admin.
 * Security notes: Prices edited strictly as integer kobo; CSRF protected POST.
 * Uses: layouts/admin, partials/dashboard_modal.php, format_naira, admin.js.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Subscriptions</p>
    <h1 class="mp-heading h2 mb-1">Plans editor</h1>
    <p class="text-muted small mb-0">All prices are stored in integer kobo (100 kobo = ₦1). Paystack checkout reads directly from these rows.</p>
</div>

<div class="card mp-card">
    <div class="table-responsive">
        <table class="table mp-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Monthly</th>
                    <th>Yearly</th>
                    <th>Items limit</th>
                    <th>Images limit</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($plans as $p): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= $this->esc((string) $p['name']) ?></div>
                            <div class="small text-muted"><?= $this->esc((string) $p['code']) ?></div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold"><?= $this->esc((int) $p['monthly_kobo'] === 0 ? '₦0' : format_naira((int) $p['monthly_kobo'])) ?></div>
                            <div class="text-muted"><?= (int) $p['monthly_kobo'] ?> kobo</div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold"><?= $this->esc((int) $p['yearly_kobo'] === 0 ? '₦0' : format_naira((int) $p['yearly_kobo'])) ?></div>
                            <div class="text-muted"><?= (int) $p['yearly_kobo'] ?> kobo</div>
                        </td>
                        <td class="small"><?= (int) $p['max_items'] ?></td>
                        <td class="small"><?= (int) ($p['max_images'] ?? 6) ?></td>
                        <td><span class="badge <?= (int) $p['is_active'] === 1 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= (int) $p['is_active'] === 1 ? 'Active' : 'Hidden' ?></span></td>
                        <td class="text-end">
                            <button
                                type="button"
                                class="btn mp-btn-outline btn-sm"
                                data-admin-plan-edit
                                data-id="<?= (int) $p['id'] ?>"
                                data-code="<?= $this->esc((string) $p['code']) ?>"
                                data-name="<?= $this->esc((string) $p['name']) ?>"
                                data-monthly="<?= (int) $p['monthly_kobo'] ?>"
                                data-yearly="<?= (int) $p['yearly_kobo'] ?>"
                                data-max-items="<?= (int) $p['max_items'] ?>"
                                data-max-images="<?= (int) ($p['max_images'] ?? 6) ?>"
                                data-active="<?= (int) $p['is_active'] ?>"
                            >Edit</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php ob_start(); ?>
<form method="post" action="/admin/plans/save">
    <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
    <input type="hidden" name="id" id="plan-edit-id" value="">
    <div class="small text-muted mb-3">Plan code: <strong id="plan-edit-code"></strong></div>
    <div class="mb-3">
        <label for="plan-edit-name" class="form-label small fw-semibold">Display name</label>
        <input type="text" id="plan-edit-name" name="name" maxlength="60" class="form-control form-control-sm" required>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-6">
            <label for="plan-edit-monthly" class="form-label small fw-semibold">Monthly (kobo)</label>
            <input type="number" id="plan-edit-monthly" name="monthly_kobo" min="0" step="1" class="form-control form-control-sm" required>
        </div>
        <div class="col-6">
            <label for="plan-edit-yearly" class="form-label small fw-semibold">Yearly (kobo)</label>
            <input type="number" id="plan-edit-yearly" name="yearly_kobo" min="0" step="1" class="form-control form-control-sm" required>
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-6">
            <label for="plan-edit-max-items" class="form-label small fw-semibold">Product/service limit</label>
            <input type="number" id="plan-edit-max-items" name="max_items" min="1" max="10000" class="form-control form-control-sm" required>
        </div>
        <div class="col-6">
            <label for="plan-edit-max-images" class="form-label small fw-semibold">Images per item</label>
            <input type="number" id="plan-edit-max-images" name="max_images" min="1" max="20" class="form-control form-control-sm" required>
        </div>
    </div>
    <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" id="plan-edit-active" name="is_active" value="1">
        <label class="form-check-label small" for="plan-edit-active">Plan is active for new checkouts</label>
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm px-3">Save plan</button>
    </div>
</form>
<?php
$planBody = (string) ob_get_clean();
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-plan-edit',
    'title' => 'Edit subscription plan',
    'size' => 'md',
    'bodyHtml' => $planBody,
]);
?>
