<?php
declare(strict_types=1);

/**
 * Purpose: Preview parsed product CSV rows and row-by-row validation errors before confirming import.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $parsed, $plan, $csrfToken, $flashes.
 * Outputs: Summary counts, row-level errors table, valid rows preview table, and CSRF-protected confirm button.
 * Security notes: Escapes all imported CSV text with $this->esc(); clearly marks formula-guarded cells.
 * Uses: layouts/dashboard, format_naira.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
$validRows = is_array($parsed['valid_rows'] ?? null) ? $parsed['valid_rows'] : [];
$errors = is_array($parsed['errors'] ?? null) ? $parsed['errors'] : [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">CSV Import Preview</p>
        <h1 class="mp-heading h2 mb-1">Review before importing</h1>
        <p class="text-muted small mb-0">Found <strong><?= count($validRows) ?></strong> valid row<?= count($validRows) === 1 ? '' : 's' ?> and <strong><?= count($errors) ?></strong> row error<?= count($errors) === 1 ? '' : 's' ?> out of <?= (int) ($parsed['total_rows'] ?? 0) ?> row(s).</p>
    </div>
    <a href="/dashboard/products" class="btn mp-btn-outline btn-sm">Back to products</a>
</div>

<?php if ($errors !== []): ?>
    <div class="card mp-card border-danger-subtle p-3 p-md-4 mb-4">
        <h2 class="h6 fw-semibold text-danger mb-2">Rows skipped due to errors</h2>
        <div class="table-responsive">
            <table class="table table-sm mb-0 align-middle">
                <thead><tr><th>Row</th><th>Sample</th><th>Issue</th></tr></thead>
                <tbody>
                    <?php foreach ($errors as $err): ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $err['row'] ?></td>
                            <td class="small text-muted"><?= $this->esc((string) $err['raw']) ?></td>
                            <td class="small text-danger"><?= $this->esc((string) $err['message']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="card mp-card overflow-hidden mb-4">
    <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h6 fw-semibold mb-0">Ready to import (<?= count($validRows) ?>)</h2>
        <?php if ($validRows !== []): ?>
            <form method="post" action="/dashboard/products/import/confirm">
                <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                <button type="submit" class="btn mp-btn-primary btn-sm"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Import <?= count($validRows) ?> product<?= count($validRows) === 1 ? '' : 's' ?></button>
            </form>
        <?php endif; ?>
    </div>
    <?php if ($validRows === []): ?>
        <div class="p-4 text-center text-muted small">No valid rows found. Fix the errors above and upload again.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table mp-table table-sm align-middle mb-0">
                <thead><tr><th>Row</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Notes</th></tr></thead>
                <tbody>
                    <?php foreach ($validRows as $row): ?>
                        <tr>
                            <td class="small text-muted">#<?= (int) $row['row'] ?></td>
                            <td class="fw-semibold"><?= $this->esc((string) $row['name']) ?></td>
                            <td class="small text-muted"><?= $this->esc((string) ($row['category'] ?: '—')) ?></td>
                            <td><?= $this->esc(format_naira((int) $row['price_kobo'])) ?></td>
                            <td class="small"><?= $row['stock_qty'] !== null ? (int) $row['stock_qty'] : 'Unlimited' ?></td>
                            <td class="small">
                                <?php if (!empty($row['formula_guarded'])): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Formula prefix escaped</span>
                                <?php else: ?>
                                    <span class="text-muted">OK</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
