<?php
declare(strict_types=1);

/**
 * Purpose: Admin Store Reports review queue view rendered inside layouts/admin.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $reports, $selectedStatus, $csrfToken, $flashes.
 * Outputs: Filterable table of user-submitted store reports with status update forms.
 * Security notes: Escapes all user-submitted content via $this->esc(); CSRF token on every POST form.
 * Uses: layouts/admin.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">Trust &amp; safety</p>
        <h1 class="mp-heading h2 mb-1">Store reports</h1>
        <p class="text-muted small mb-0">Review concerns submitted from public storefronts and business pages.</p>
    </div>
    <div class="btn-group btn-group-sm" role="group">
        <a href="/admin/reports" class="btn <?= $selectedStatus === '' ? 'mp-btn-primary' : 'mp-btn-outline' ?>">All</a>
        <a href="/admin/reports?status=open" class="btn <?= $selectedStatus === 'open' ? 'mp-btn-primary' : 'mp-btn-outline' ?>">Open</a>
        <a href="/admin/reports?status=reviewed" class="btn <?= $selectedStatus === 'reviewed' ? 'mp-btn-primary' : 'mp-btn-outline' ?>">Reviewed</a>
        <a href="/admin/reports?status=dismissed" class="btn <?= $selectedStatus === 'dismissed' ? 'mp-btn-primary' : 'mp-btn-outline' ?>">Dismissed</a>
    </div>
</div>

<?php if ($reports === []): ?>
    <div class="card mp-card p-5 text-center text-muted">No store reports match this filter.</div>
<?php else: ?>
    <div class="d-grid gap-3">
        <?php foreach ($reports as $r): ?>
            <div class="card mp-card p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <?php $isHiddenPending = (string) ($r['business_status'] ?? 'active') === 'suspended' && trim((string) ($r['business_hidden_reason'] ?? '')) !== ''; ?>
                        <a href="/admin/merchants/<?= (int) $r['business_id'] ?>" class="fw-semibold text-dark text-decoration-none"><?= $this->esc((string) $r['business_name']) ?></a>
                        <span class="small text-muted">(/<?= $this->esc((string) $r['business_slug']) ?>)</span>
                        <?php if ($isHiddenPending): ?>
                            <span class="badge bg-danger-subtle text-danger ms-1">Hidden pending review</span>
                        <?php elseif ((string) ($r['business_status'] ?? 'active') === 'suspended'): ?>
                            <span class="badge bg-dark text-white ms-1">Suspended</span>
                        <?php endif; ?>
                        <div class="small text-muted">Reason: <strong class="text-dark"><?= $this->esc(str_replace('_', ' ', (string) $r['reason'])) ?></strong> · Reported by <?= $this->esc((string) $r['reporter_name']) ?><?php if (!empty($r['reporter_email'])): ?> (<?= $this->esc((string) $r['reporter_email']) ?>)<?php endif; ?> · <?= $this->esc(substr((string) $r['created_at'], 0, 10)) ?></div>
                    </div>
                    <span class="badge <?= (string) $r['status'] === 'open' ? 'bg-warning-subtle text-warning-emphasis' : ((string) $r['status'] === 'reviewed' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary') ?>"><?= $this->esc(ucfirst((string) $r['status'])) ?></span>
                </div>
                <p class="small mb-3" style="white-space:pre-line;"><?= $this->esc((string) $r['details']) ?></p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <form method="post" action="/admin/merchants/<?= (int) $r['business_id'] ?>/status">
                        <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                        <input type="hidden" name="return_to" value="reports">
                        <?php if ($isHiddenPending): ?>
                            <input type="hidden" name="status" value="active">
                            <input type="hidden" name="reason" value="Cleared after review of report #<?= (int) $r['id'] ?>">
                            <button type="submit" class="btn mp-btn-outline btn-sm"><i class="bi bi-eye me-1" aria-hidden="true"></i>Restore store</button>
                        <?php else: ?>
                            <input type="hidden" name="status" value="hidden">
                            <input type="hidden" name="reason" value="Hidden pending review of report #<?= (int) $r['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-eye-slash me-1" aria-hidden="true"></i>Hide store pending review</button>
                        <?php endif; ?>
                    </form>
                </div>
                <form method="post" action="/admin/reports/status" class="row g-2 align-items-center">
                    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <option value="open"<?= $r['status'] === 'open' ? ' selected' : '' ?>>Open</option>
                            <option value="reviewed"<?= $r['status'] === 'reviewed' ? ' selected' : '' ?>>Reviewed</option>
                            <option value="dismissed"<?= $r['status'] === 'dismissed' ? ' selected' : '' ?>>Dismissed</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <input type="text" name="admin_note" class="form-control form-control-sm" maxlength="500" placeholder="Internal review note" value="<?= $this->esc((string) ($r['admin_note'] ?? '')) ?>">
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn mp-btn-primary btn-sm">Update</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
