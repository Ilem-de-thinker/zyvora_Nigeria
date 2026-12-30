<?php
declare(strict_types=1);

/**
 * Purpose: Read-only Products management list with Add/Edit stackable modal and browser image resizing.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $products, $categories, $plan, $limitInfo, $csrfToken, $flashes.
 * Outputs: Product list + reusable dashboard modal for create/edit; delete opens stacked confirm modal.
 * Security notes: Zero inline editing; escapes all values with $this->esc(); CSRF on POST forms.
 * Uses: layouts/dashboard, partials/dashboard_modal.php.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes', 'aiEnabled'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">Store catalogue</p>
        <h1 class="mp-heading h2 mb-1">Products</h1>
        <p class="text-muted small mb-0"><?= $this->esc((string) $limitInfo['current']) ?> of <?= $this->esc((string) $limitInfo['limit']) ?> products used on <?= $this->esc((string) $plan['name']) ?>.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/dashboard/export/products" class="btn mp-btn-outline btn-sm"><i class="bi bi-download me-1" aria-hidden="true"></i>Export CSV</a>
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-open="mp-modal-import-csv"><i class="bi bi-upload me-1" aria-hidden="true"></i>Import CSV</button>
        <?php if (!empty($aiEnabled)): ?>
            <a href="/dashboard/ai/drafts" class="btn mp-btn-outline btn-sm">Drafts</a>
            <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-open="mp-modal-ai-draft">Use AI</button>
        <?php endif; ?>
        <button type="button" class="btn mp-btn-primary btn-sm js-mp-product-new"<?= !$limitInfo['ok'] ? ' disabled' : '' ?>>Add product</button>
    </div>
</div>

<?php if (!$limitInfo['ok']): ?>
    <div class="alert alert-warning small mb-4">
        <?= $this->esc((string) $limitInfo['message']) ?> <a href="/dashboard/billing" class="fw-semibold">View billing</a>
    </div>
<?php endif; ?>

<?php if ($products === []): ?>
    <div class="mp-dash-empty">
        <h2 class="h5 fw-semibold mb-2">No products yet</h2>
        <p class="text-muted mb-3">Add your first product with photos and a naira price so customers can order on WhatsApp.</p>
        <button type="button" class="btn mp-btn-primary btn-sm js-mp-product-new">Add your first product</button>
    </div>
<?php else: ?>
    <div class="card mp-card overflow-hidden">
        <div class="table-responsive">
            <table class="table mp-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <?php if (!empty($p['thumb_path'])): ?>
                                        <img src="<?= $this->esc((string) $p['thumb_path']) ?>" alt="" class="mp-dash-thumb">
                                    <?php else: ?>
                                        <div class="mp-dash-thumb d-flex align-items-center justify-content-center small text-muted">—</div>
                                    <?php endif; ?>
                                     <?php $prodVarCount = (int) ($variantCounts[(int) $p['id']] ?? 0); ?>
                                     <div class="min-w-0">
                                         <div class="fw-semibold"><?= $this->esc((string) $p['name']) ?></div>
                                         <div class="small text-muted">
                                             <?php if ((int) $p['is_featured'] === 1): ?>Featured<?php endif; ?>
                                             <?php if ((int) $p['is_featured'] === 1 && $prodVarCount > 0): ?> · <?php endif; ?>
                                             <?php if ($prodVarCount > 0): ?><?= $prodVarCount ?> <?= $prodVarCount === 1 ? 'variant' : 'variants' ?><?php endif; ?>
                                         </div>
                                     </div>
                                 </div>
                             </td>
                             <td class="text-muted small"><?= $this->esc((string) ($p['category_name'] ?: 'Uncategorised')) ?></td>
                             <td class="fw-semibold"><?= $this->esc(format_naira((int) $p['price_kobo'])) ?></td>
                             <td>
                                 <?php if ((int) $p['is_available'] === 1): ?>
                                     <span class="mp-badge">In stock</span>
                                 <?php else: ?>
                                     <span class="mp-badge mp-badge-sold">Sold out</span>
                                 <?php endif; ?>
                             </td>
                             <td class="text-end text-nowrap">
                                 <button type="button" class="btn mp-btn-outline btn-sm js-mp-variants-open" data-id="<?= $this->esc((string) $p['id']) ?>" data-name="<?= $this->esc((string) $p['name']) ?>" data-var-count="<?= $prodVarCount ?>">Variants<?= $prodVarCount > 0 ? ' (' . $prodVarCount . ')' : '' ?></button>
                                 <button type="button" class="btn mp-btn-outline btn-sm js-mp-product-edit" data-id="<?= $this->esc((string) $p['id']) ?>">Edit</button>
                             </td>
                         </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php ob_start(); ?>
<form id="mp-product-form" method="post" action="/dashboard/products/save" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <input type="hidden" name="id" value="">

    <div class="mb-3">
        <label class="form-label" for="prod-name">Product name</label>
        <input id="prod-name" name="name" type="text" class="form-control" required maxlength="120" data-mp-autofocus>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-6">
            <label class="form-label" for="prod-price">Price (₦)</label>
            <input id="prod-price" name="price_naira" type="text" inputmode="decimal" class="form-control" required placeholder="15000">
        </div>
        <div class="col-6">
            <label class="form-label" for="prod-compare">Compare-at price (₦)</label>
            <input id="prod-compare" name="compare_at_naira" type="text" inputmode="decimal" class="form-control" placeholder="Optional">
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <label class="form-label" for="prod-category">Category</label>
            <select id="prod-category" name="category_id" class="form-select">
                <option value="">None</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $this->esc((string) $cat['id']) ?>"><?= $this->esc((string) $cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="prod-variants">Variants (comma separated)</label>
            <input id="prod-variants" name="variants_text" type="text" class="form-control" placeholder="S, M, L, XL">
            <div class="form-text" style="font-size:0.72rem;">Auto-creates options on new items.</div>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="prod-stock">Stock qty (optional)</label>
            <input id="prod-stock" name="stock_qty" type="number" min="0" max="100000" step="1" class="form-control" placeholder="Unlimited">
        </div>
    </div>
    <div id="mp-prod-variants-shortcut" class="d-none mb-3">
        <button type="button" id="mp-prod-open-variants-btn" class="btn mp-btn-outline btn-sm">
            <i class="bi bi-sliders me-1" aria-hidden="true"></i>Manage variant prices &amp; stock
        </button>
    </div>
    <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label mb-0" for="prod-desc">Description</label>
            <?php if (!empty($aiEnabled)): ?>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none js-mp-ai-describe" data-name-input="prod-name" data-target-textarea="prod-desc">Write with AI</button>
            <?php endif; ?>
        </div>
        <textarea id="prod-desc" name="description" class="form-control" rows="3" maxlength="3000"></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label">Current images (use arrows to reorder)</label>
        <div id="mp-product-existing-images" class="mb-2"></div>
        <label class="form-label small text-muted" for="prod-images">Upload new images (up to 6 total, resized in browser)</label>
        <input id="prod-images" name="images[]" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" multiple data-mp-resize data-mp-max-files="6" data-mp-resize-status="prod-img-status">
        <div id="prod-img-status" class="small text-muted mt-1"></div>
    </div>
    <div class="d-flex flex-wrap gap-4 mb-4">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="prod-avail" name="is_available" value="1" checked>
            <label class="form-check-label" for="prod-avail">In stock</label>
        </div>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="prod-feat" name="is_featured" value="1">
            <label class="form-check-label" for="prod-feat">Featured on home page</label>
        </div>
    </div>
    <div class="d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
        <button id="mp-product-delete-btn" type="button" class="btn btn-outline-danger btn-sm d-none js-mp-confirm-delete">Delete product</button>
        <div class="d-flex gap-2 ms-auto">
            <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
            <button type="submit" class="btn mp-btn-primary btn-sm">Save product</button>
        </div>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-product',
    'title' => 'Add product',
    'titleId' => 'mp-modal-product-title',
    'size' => 'md',
    'bodyHtml' => (string) ob_get_clean(),
]);
if (!empty($aiEnabled)) {
    $this->insert('partials/ai_draft_modal', ['itemType' => 'product', 'csrfToken' => $csrfToken]);
}
ob_start();
?>
<div id="mp-variants-list" class="mb-3 small text-muted">Loading variants...</div>
<div id="mp-var-feedback" class="alert alert-success py-2 px-3 small d-none mb-3" role="status"></div>
<form id="mp-variant-form" method="post" action="/dashboard/products/variants/save" class="border-top pt-3">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <input type="hidden" name="product_id" id="mp-var-product-id" value="">
    <input type="hidden" name="id" id="mp-var-id" value="">
    <div class="row g-2 mb-2">
        <div class="col-12 col-sm-5">
            <label class="form-label small mb-1" for="mp-var-name">Option name</label>
            <input id="mp-var-name" name="name" type="text" class="form-control form-control-sm" required maxlength="80" placeholder="Large / Black">
        </div>
        <div class="col-6 col-sm-4">
            <label class="form-label small mb-1" for="mp-var-delta">Price diff (₦)</label>
            <input id="mp-var-delta" name="price_delta_naira" type="number" step="0.01" class="form-control form-control-sm" value="0" placeholder="0 or 2000">
        </div>
        <div class="col-6 col-sm-3">
            <label class="form-label small mb-1" for="mp-var-stock">Stock</label>
            <input id="mp-var-stock" name="stock_qty" type="number" min="0" max="100000" class="form-control form-control-sm" placeholder="Unlim.">
        </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <button type="button" class="btn mp-btn-outline btn-sm" id="mp-var-reset">Reset</button>
        <button type="submit" class="btn mp-btn-primary btn-sm">Save variant</button>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-variants',
    'title' => 'Product variants',
    'titleId' => 'mp-modal-variants-title',
    'size' => 'md',
    'bodyHtml' => (string) ob_get_clean(),
]);
ob_start();
?>
<form method="post" action="/dashboard/products/import/preview" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <p class="small text-muted mb-3">Upload a CSV file to preview products and catch any row errors before importing. Cells starting with <code>=</code>, <code>+</code>, <code>-</code>, or <code>@</code> are safely neutralized.</p>
    <div class="mb-3">
        <a href="/dashboard/products/import-template" class="btn mp-btn-outline btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1" aria-hidden="true"></i>Download CSV template</a>
    </div>
    <div class="mb-4">
        <label class="form-label" for="mp-csv-file">CSV file (max 2 MB, up to 250 rows)</label>
        <input id="mp-csv-file" name="csv_file" type="file" class="form-control" accept=".csv,text/csv" required>
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm">Preview import</button>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-import-csv',
    'title' => 'Import products from CSV',
    'size' => 'md',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
