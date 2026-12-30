<?php
declare(strict_types=1);

/**
 * Purpose: Admin Platform Health view rendered inside layouts/admin.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $dbSizeDisplay, $walSizeDisplay, $tableCount, $uploadsSizeDisplay, $lastBackup, $errorCount24h, $warningCount24h, $recentErrors, $openReports, $hiddenStores, $checks, $csrfToken, $flashes.
 * Outputs: Clean operational overview of database size, backup recency, 24h error counts, and writable paths.
 * Security notes: Escapes all log summaries and filenames with $this->esc().
 * Uses: layouts/admin.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Operations</p>
    <h1 class="mp-heading h2 mb-1">Platform health</h1>
    <p class="text-muted small mb-0">Live database size, latest backup status, and errors logged in the last 24 hours.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card mp-card p-3 p-md-4 h-100">
            <div class="small text-muted mb-1">Database size</div>
            <div class="h4 fw-semibold mb-1"><?= $this->esc($dbSizeDisplay) ?></div>
            <div class="small text-muted"><?= (int) $tableCount ?> tables · WAL <?= $this->esc($walSizeDisplay) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card mp-card p-3 p-md-4 h-100">
            <div class="small text-muted mb-1">Uploads size</div>
            <div class="h4 fw-semibold mb-1"><?= $this->esc($uploadsSizeDisplay) ?></div>
            <div class="small text-muted">public/uploads/</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card mp-card p-3 p-md-4 h-100">
            <div class="small text-muted mb-1">Last backup</div>
            <?php if ($lastBackup !== null): ?>
                <div class="h6 fw-semibold mb-1"><?= $this->esc(substr((string) $lastBackup['created_at'], 0, 16)) ?></div>
                <div class="small text-muted text-truncate"><?= $this->esc((string) ($lastBackup['db_file'] ?? '')) ?></div>
            <?php else: ?>
                <div class="h6 fw-semibold text-warning-emphasis mb-1">None recorded</div>
                <div class="small text-muted">Run ./scripts/backup.sh</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card mp-card p-3 p-md-4 h-100">
            <div class="small text-muted mb-1">Errors (last 24h)</div>
            <div class="h4 fw-semibold mb-1 <?= $errorCount24h > 0 ? 'text-danger' : 'text-success' ?>"><?= (int) $errorCount24h ?></div>
            <div class="small text-muted"><?= (int) $warningCount24h ?> warning(s) · <a href="/admin/reports" class="text-decoration-none"><?= (int) $openReports ?> open report(s)</a></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card mp-card p-4 h-100">
            <h2 class="h5 fw-semibold mb-3">Storage &amp; moderation</h2>
            <ul class="list-group list-group-flush mb-3">
                <?php foreach ($checks as $chk): ?>
                    <li class="list-group-item bg-transparent px-0 d-flex justify-content-between align-items-center">
                        <span class="small"><?= $this->esc((string) $chk['label']) ?></span>
                        <span class="badge <?= $chk['ok'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>"><?= $chk['ok'] ? 'OK' : 'Fix' ?></span>
                    </li>
                <?php endforeach; ?>
                <li class="list-group-item bg-transparent px-0 d-flex justify-content-between align-items-center">
                    <span class="small">Hidden stores pending review</span>
                    <span class="badge bg-secondary-subtle text-secondary"><?= (int) $hiddenStores ?></span>
                </li>
            </ul>
            <p class="small text-muted mb-0">Backup command: <code>./scripts/backup.sh</code></p>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mp-card p-4 h-100">
            <h2 class="h5 fw-semibold mb-3">Recent errors (last 24h)</h2>
            <?php if ($recentErrors === []): ?>
                <p class="small text-success mb-0"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>No errors logged in the last 24 hours.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recentErrors as $err): ?>
                        <div class="list-group-item bg-transparent px-0 py-2">
                            <div class="small text-muted"><?= $this->esc(substr((string) $err['time'], 0, 19)) ?> UTC</div>
                            <div class="small text-danger text-break"><?= $this->esc((string) $err['message']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
