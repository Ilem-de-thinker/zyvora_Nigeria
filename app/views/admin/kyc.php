<?php
declare(strict_types=1);

/**
 * Purpose: Upgraded Admin KYC review queue view with oldest-first tabs, doc viewer links,
 *          duplicate NIN HMAC flag, name-match hints, password-reentry NIN reveal, checklist, and policy settings.
 * Security notes: Never embeds decrypted NIN or raw HMAC; CSRF on every POST; doc links use admin-only endpoints.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
$tabs = [
    'submitted' => 'Submitted',
    'in_review' => 'In review',
    'needs_more_info' => 'Needs info',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'revoked' => 'Revoked',
    'all' => 'All',
];
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Verification</p>
    <h1 class="mp-heading h2 mb-1">KYC review queue</h1>
    <p class="text-muted small mb-0">Oldest submissions first. Revealing a full NIN requires your admin password and is recorded in the audit log.</p>
</div>

<div class="card mp-card p-3 mb-4">
    <form method="post" action="/admin/kyc/settings" class="d-flex flex-wrap align-items-center gap-3 small">
        <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
        <label class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" name="require_cac_for_payments" value="1" <?= !empty($requireCac) ? 'checked' : '' ?>>
            <span class="form-check-label fw-semibold">Require CAC for payments</span>
        </label>
        <label class="d-flex align-items-center gap-2 mb-0">
            <span class="text-muted">Purge rejected/abandoned after</span>
            <input type="number" name="kyc_retention_days" min="7" max="365" value="<?= (int) $retentionDays ?>" class="form-control form-control-sm" style="width:78px;">
            <span class="text-muted">days</span>
        </label>
        <button type="submit" class="btn mp-btn-outline btn-sm">Save policy</button>
    </form>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="/admin/kyc?status=<?= $this->esc($key) ?>" class="btn btn-sm <?= $statusFilter === $key ? 'mp-btn-primary' : 'mp-btn-outline' ?>"><?= $this->esc($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="card mp-card">
    <div class="table-responsive">
        <table class="table mp-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Merchant</th>
                    <th>Identity &amp; signals</th>
                    <th>Documents</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Review</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($submissions === []): ?>
                    <tr><td colspan="6" class="text-muted text-center py-4">No KYC submissions in this queue.</td></tr>
                <?php else: ?>
                    <?php foreach ($submissions as $row):
                        $id = (int) $row['id'];
                        $st = (string) $row['status'];
                        $masked = !empty($row['nin_last3']) ? kyc_mask_nin((string) $row['nin_last3']) : '—';
                        $chk = json_decode((string) ($row['admin_checklist_json'] ?? '{}'), true) ?: [];
                        $badge = match ($st) {
                            'approved' => 'bg-success-subtle text-success',
                            'rejected', 'revoked' => 'bg-danger-subtle text-danger',
                            'needs_more_info' => 'bg-info-subtle text-info',
                            default => 'bg-warning-subtle text-dark',
                        };
                    ?>
                        <tr>
                            <td class="small">
                                <div class="fw-semibold"><?= $this->esc((string) $row['business_name']) ?></div>
                                <div class="text-muted"><?= $this->esc((string) $row['owner_email']) ?></div>
                                <?php if (!empty($row['cac_number'])): ?><div class="text-muted">CAC: <?= $this->esc((string) $row['cac_number']) ?></div><?php endif; ?>
                            </td>
                            <td class="small">
                                <div><?= $this->esc((string) ($row['full_name'] ?? '—')) ?></div>
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <code id="nin-display-<?= $id ?>"><?= $this->esc($masked) ?></code>
                                    <?php if (!empty($row['nin_last3'])): ?>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-kyc-reveal-btn="<?= $id ?>">Reveal</button>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <?php if (!empty($row['duplicate_nin'])): ?>
                                        <span class="badge bg-danger-subtle text-danger">Duplicate NIN (<?= (int) $row['duplicate_count'] ?>)</span>
                                    <?php endif; ?>
                                    <?php $pm = $row['name_match_payout']; ?>
                                    <span class="badge <?= $pm['level'] === 'high' ? 'bg-success-subtle text-success' : ($pm['level'] === 'medium' ? 'bg-warning-subtle text-dark' : 'bg-secondary-subtle text-secondary') ?>">
                                        Bank match <?= (int) $pm['score'] ?>%
                                    </span>
                                </div>
                            </td>
                            <td class="small">
                                <?php if (!empty($row['nin_doc_path'])): ?><a href="/admin/kyc/doc/<?= $id ?>/nin" target="_blank" rel="noopener" class="d-block">NIN / ID &rarr;</a><?php endif; ?>
                                <?php if (!empty($row['selfie_doc_path'])): ?><a href="/admin/kyc/doc/<?= $id ?>/selfie" target="_blank" rel="noopener" class="d-block">Selfie &rarr;</a><?php endif; ?>
                                <?php if (!empty($row['cac_doc_path'])): ?><a href="/admin/kyc/doc/<?= $id ?>/cac" target="_blank" rel="noopener" class="d-block">CAC cert &rarr;</a><?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $badge ?>"><?= $this->esc(ucwords(str_replace('_', ' ', $st))) ?></span>
                            </td>
                            <td class="small text-muted"><?= $this->esc(substr((string) ($row['submitted_at'] ?? $row['created_at']), 0, 10)) ?></td>
                            <td style="min-width:250px;">
                                <form method="post" action="/admin/kyc/review" class="d-grid gap-2 small">
                                    <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <div class="d-flex flex-wrap gap-2">
                                        <label><input type="checkbox" name="checklist[id_legible]" value="1" <?= !empty($chk['id_legible']) ? 'checked' : '' ?>> ID</label>
                                        <label><input type="checkbox" name="checklist[selfie_match]" value="1" <?= !empty($chk['selfie_match']) ? 'checked' : '' ?>> Selfie</label>
                                        <label><input type="checkbox" name="checklist[name_match]" value="1" <?= !empty($chk['name_match']) ? 'checked' : '' ?>> Name</label>
                                        <label><input type="checkbox" name="checklist[cac_valid]" value="1" <?= !empty($chk['cac_valid']) ? 'checked' : '' ?>> CAC</label>
                                    </div>
                                    <input type="text" name="reviewer_note" class="form-control form-control-sm" value="<?= $this->esc((string) ($row['reviewer_note'] ?? '')) ?>" placeholder="Reviewer note...">
                                    <div class="d-flex gap-1">
                                        <select name="status" class="form-select form-select-sm" required>
                                            <option value="in_review" <?= $st === 'in_review' ? 'selected' : '' ?>>In review</option>
                                            <option value="approved" <?= $st === 'approved' ? 'selected' : '' ?>>Approve</option>
                                            <option value="needs_more_info" <?= $st === 'needs_more_info' ? 'selected' : '' ?>>Needs info</option>
                                            <option value="rejected" <?= $st === 'rejected' ? 'selected' : '' ?>>Reject</option>
                                            <option value="revoked" <?= $st === 'revoked' ? 'selected' : '' ?>>Revoke</option>
                                        </select>
                                        <button type="submit" class="btn mp-btn-primary btn-sm">Save</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php ob_start(); ?>
<form id="kyc-reveal-form" class="d-grid gap-3">
    <input type="hidden" id="kyc-reveal-id" value="">
    <p class="small text-muted mb-0">Re-enter your admin password to decrypt and view this NIN. This action is recorded in the audit log.</p>
    <div>
        <label class="form-label small fw-semibold" for="kyc-reveal-password">Admin password</label>
        <input type="password" id="kyc-reveal-password" class="form-control form-control-sm" autocomplete="current-password" required>
    </div>
    <div id="kyc-reveal-error" class="small text-danger" hidden></div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm">Reveal NIN</button>
    </div>
</form>
<?php
$revealBody = (string) ob_get_clean();
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-kyc-reveal',
    'title' => 'Confirm identity to reveal NIN',
    'size' => 'sm',
    'bodyHtml' => $revealBody,
]);
?>

<script>
(function () {
    var activeBtn = null;
    var idInput = document.getElementById('kyc-reveal-id');
    var pwInput = document.getElementById('kyc-reveal-password');
    var errEl = document.getElementById('kyc-reveal-error');
    var form = document.getElementById('kyc-reveal-form');

    document.querySelectorAll('[data-kyc-reveal-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeBtn = btn;
            idInput.value = btn.getAttribute('data-kyc-reveal-btn') || '';
            pwInput.value = '';
            errEl.hidden = true;
            if (window.ZyvoraModal) { window.ZyvoraModal.open('mp-modal-kyc-reveal'); }
        });
    });

    if (form) {
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            errEl.hidden = true;
            var id = idInput.value;
            var fd = new FormData();
            fd.append('csrf_token', <?= json_encode((string) $csrfToken) ?>);
            fd.append('id', id);
            fd.append('admin_password', pwInput.value);
            fetch('/admin/kyc/reveal', { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d && d.ok && d.nin) {
                        var el = document.getElementById('nin-display-' + id);
                        if (el) el.textContent = d.nin;
                        if (activeBtn) activeBtn.remove();
                        if (window.ZyvoraModal) { window.ZyvoraModal.close('mp-modal-kyc-reveal'); }
                    } else {
                        errEl.textContent = (d && d.error) || 'Could not reveal NIN.';
                        errEl.hidden = false;
                    }
                })
                .catch(function () {
                    errEl.textContent = 'Request failed. Please try again.';
                    errEl.hidden = false;
                });
        });
    }
})();
</script>
