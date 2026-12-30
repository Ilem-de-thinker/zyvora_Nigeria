<?php
declare(strict_types=1);

/**
 * Purpose: Read-only Categories list with modal create, edit, ordering, and stacked delete confirm.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $categories, $csrfToken, $flashes.
 * Outputs: Table of categories + reusable modal form.
 * Security notes: Zero inline editing; escapes all values with $this->esc().
 * Uses: layouts/dashboard, partials/dashboard_modal.php.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes', 'aiEnabled'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">Organisation</p>
        <h1 class="mp-heading h2 mb-1">Categories</h1>
        <p class="text-muted small mb-0">Group your catalogue cleanly and control the order categories appear.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (!empty($aiEnabled) && (string) ($business['type'] ?? '') === 'store'): ?>
            <button type="button" class="btn mp-btn-outline btn-sm js-mp-ai-categories">AI auto-categories</button>
        <?php endif; ?>
        <button type="button" class="btn mp-btn-primary btn-sm js-mp-cat-new">Add category</button>
    </div>
</div>

<?php if ($categories === []): ?>
    <div class="mp-dash-empty">
        <h2 class="h5 fw-semibold mb-2">No categories yet</h2>
        <p class="text-muted mb-3">Create categories so customers can filter your items effortlessly.</p>
        <button type="button" class="btn mp-btn-primary btn-sm js-mp-cat-new">Create your first category</button>
    </div>
<?php else: ?>
    <div class="card mp-card overflow-hidden">
        <div class="table-responsive">
            <table class="table mp-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Order</th>
                        <th>Items</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td class="fw-semibold"><?= $this->esc((string) $cat['name']) ?></td>
                            <td class="text-muted small"><?= $this->esc((string) $cat['sort_order']) ?></td>
                            <td class="text-muted small"><?= $this->esc((string) $cat['product_count']) ?></td>
                            <td class="text-end">
                                <button type="button" class="btn mp-btn-outline btn-sm js-mp-cat-edit me-1"
                                    data-id="<?= $this->esc((string) $cat['id']) ?>"
                                    data-name="<?= $this->esc((string) $cat['name']) ?>"
                                    data-sort-order="<?= $this->esc((string) $cat['sort_order']) ?>">Edit</button>
                                <button type="button" class="btn btn-outline-danger btn-sm js-mp-confirm-delete"
                                    data-delete-id="<?= $this->esc((string) $cat['id']) ?>"
                                    data-delete-action="/dashboard/categories/delete"
                                    data-delete-label="Delete category &quot;<?= $this->esc((string) $cat['name']) ?>&quot;?">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php ob_start(); ?>
<form id="mp-category-form" method="post" action="/dashboard/categories/save">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <input type="hidden" name="id" value="">
    <div class="mb-3">
        <label class="form-label" for="cat-name">Category name</label>
        <input id="cat-name" name="name" type="text" class="form-control" required maxlength="80" data-mp-autofocus>
    </div>
    <div class="mb-4">
        <label class="form-label" for="cat-order">Display order (lower appears first)</label>
        <input id="cat-order" name="sort_order" type="number" class="form-control" min="0" max="9999" value="0">
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm">Save category</button>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-category',
    'title' => 'Add category',
    'titleId' => 'mp-modal-category-title',
    'size' => 'sm',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
