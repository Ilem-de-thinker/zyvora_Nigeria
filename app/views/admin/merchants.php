<?php
declare(strict_types=1);

/**
 * Purpose: Admin merchants list view with search and type/status filters.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $merchants, $q, $typeFilter, $statusFilter, $csrfToken, $flashes.
 * Outputs: Searchable table linking to /admin/merchants/{id}.
 * Security notes: Escapes all merchant and query values.
 * Uses: layouts/admin.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Directory management</p>
    <h1 class="mp-heading h2 mb-1">Merchants</h1>
    <p class="text-muted small mb-0">Search stores and service businesses, inspect subscriptions, or manage status.</p>
</div>

<form method="get" action="/admin/merchants" class="card mp-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="merchant-q" class="form-label small text-muted mb-1">Search</label>
            <input type="search" id="merchant-q" name="q" value="<?= $this->esc($q) ?>" class="form-control form-control-sm" placeholder="Business name, slug, or email">
        </div>
        <div class="col-6 col-md-2">
            <label for="merchant-type" class="form-label small text-muted mb-1">Type</label>
            <select id="merchant-type" name="type" class="form-select form-select-sm">
                <option value="">All types</option>
                <option value="store"<?= $typeFilter === 'store' ? ' selected' : '' ?>>Store</option>
                <option value="business"<?= $typeFilter === 'business' ? ' selected' : '' ?>>Business</option>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="merchant-status" class="form-label small text-muted mb-1">Status</label>
            <select id="merchant-status" name="status" class="form-select form-select-sm">
                <option value="">All statuses</option>
                <option value="active"<?= $statusFilter === 'active' ? ' selected' : '' ?>>Active</option>
                <option value="draft"<?= $statusFilter === 'draft' ? ' selected' : '' ?>>Draft</option>
                <option value="suspended"<?= $statusFilter === 'suspended' ? ' selected' : '' ?>>Suspended</option>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn mp-btn-primary btn-sm">Filter</button>
        </div>
    </div>
</form>

<div class="card mp-card">
    <div class="table-responsive">
        <table class="table mp-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Merchant</th>
                    <th>Type</th>
                    <th>Category</th>
                    <th>Plan</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($merchants === []): ?>
                    <tr><td colspan="6" class="text-muted text-center py-4">No merchants match your filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($merchants as $m): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= $this->esc((string) $m['name']) ?></div>
                                <div class="small text-muted">/<?= $this->esc((string) $m['slug']) ?> · <?= $this->esc((string) $m['email']) ?></div>
                            </td>
                            <td><span class="mp-badge"><?= $this->esc(ucfirst((string) $m['type'])) ?></span></td>
                            <td class="small text-muted"><?= $this->esc((string) ($m['category'] ?? '—')) ?></td>
                            <td class="small"><?= $this->esc((string) ($m['active_plan'] ?? 'Starter')) ?></td>
                            <td><span class="badge <?= (string) $m['status'] === 'active' ? 'bg-success-subtle text-success' : ((string) $m['status'] === 'suspended' ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary') ?>"><?= $this->esc(ucfirst((string) $m['status'])) ?></span></td>
                            <td class="text-end"><a href="/admin/merchants/<?= (int) $m['id'] ?>" class="btn mp-btn-outline btn-sm">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
