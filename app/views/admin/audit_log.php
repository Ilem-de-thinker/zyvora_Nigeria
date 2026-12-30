<?php
declare(strict_types=1);

/**
 * Purpose: Admin read-only audit log viewer.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $logs, $q, $csrfToken, $flashes.
 * Outputs: Searchable table of recent admin and billing audit entries.
 * Security notes: Escapes all logged fields; audit details never store secrets.
 * Uses: layouts/admin.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Security &amp; history</p>
    <h1 class="mp-heading h2 mb-1">Audit log</h1>
    <p class="text-muted small mb-0">Recent admin actions, KYC decisions, plan edits, and subscription activations.</p>
</div>

<form method="get" action="/admin/audit-log" class="card mp-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-9">
            <label for="audit-q" class="form-label small text-muted mb-1">Filter by action, email, or merchant</label>
            <input type="search" id="audit-q" name="q" value="<?= $this->esc($q) ?>" class="form-control form-control-sm" placeholder="e.g. subscription.activated or kyc.approved">
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" class="btn mp-btn-primary btn-sm">Filter</button>
        </div>
    </div>
</form>

<div class="card mp-card">
    <div class="table-responsive">
        <table class="table mp-table mb-0 align-middle small">
            <thead><tr><th>When (UTC)</th><th>Action</th><th>Actor</th><th>Merchant</th><th>Details</th></tr></thead>
            <tbody>
                <?php if ($logs === []): ?>
                    <tr><td colspan="5" class="text-muted text-center py-4">No audit entries found.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="text-muted text-nowrap"><?= $this->esc(substr(str_replace('T', ' ', (string) $log['created_at']), 0, 19)) ?></td>
                            <td><code><?= $this->esc((string) $log['action']) ?></code></td>
                            <td><?= $this->esc((string) ($log['user_email'] ?? 'system')) ?></td>
                            <td><?= $this->esc((string) ($log['business_name'] ?? '—')) ?></td>
                            <td class="text-muted text-break" style="max-width:300px;"><?= $this->esc((string) ($log['details_json'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
