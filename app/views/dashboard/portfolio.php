<?php
declare(strict_types=1);

/**
 * Purpose: Read-only Portfolio gallery grid with modal image upload, edit, and stacked delete confirm.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $items, $csrfToken, $flashes.
 * Outputs: Portfolio card grid + reusable modal form.
 * Security notes: Zero inline editing; escapes all values with $this->esc(); CSRF on POST forms.
 * Uses: layouts/dashboard, partials/dashboard_modal.php.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">Showcase</p>
        <h1 class="mp-heading h2 mb-1">Portfolio</h1>
        <p class="text-muted small mb-0">Upload photos of completed work to display in your public gallery.</p>
    </div>
    <button type="button" class="btn mp-btn-primary btn-sm js-mp-pf-new">Add project</button>
</div>

<?php if ($items === []): ?>
    <div class="mp-dash-empty">
        <h2 class="h5 fw-semibold mb-2">No portfolio items yet</h2>
        <p class="text-muted mb-3">Show prospective clients your best work with a photo, category, and short note.</p>
        <button type="button" class="btn mp-btn-primary btn-sm js-mp-pf-new">Add your first project</button>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($items as $item): ?>
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card mp-card h-100 overflow-hidden d-flex flex-column">
                    <img src="<?= $this->esc((string) $item['image_path']) ?>" alt="<?= $this->esc((string) $item['title']) ?>" style="width:100%;aspect-ratio:4/3;object-fit:cover;">
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <?php if (!empty($item['category'])): ?><div class="small text-muted mb-1"><?= $this->esc((string) $item['category']) ?></div><?php endif; ?>
                        <h2 class="h6 fw-semibold mb-1"><?= $this->esc((string) $item['title']) ?></h2>
                        <?php if (!empty($item['description'])): ?><p class="small text-muted mb-3"><?= $this->esc(mb_substr((string) $item['description'], 0, 100)) ?></p><?php endif; ?>
                        <div class="d-flex gap-2 mt-auto">
                            <button type="button" class="btn mp-btn-outline btn-sm flex-grow-1 js-mp-pf-edit"
                                data-id="<?= $this->esc((string) $item['id']) ?>"
                                data-title="<?= $this->esc((string) $item['title']) ?>"
                                data-category="<?= $this->esc((string) ($item['category'] ?? '')) ?>"
                                data-client-name="<?= $this->esc((string) ($item['client_name'] ?? '')) ?>"
                                data-completed-on="<?= $this->esc((string) ($item['completed_on'] ?? '')) ?>"
                                data-description="<?= $this->esc((string) ($item['description'] ?? '')) ?>"
                                data-is-featured="<?= $this->esc((string) ((int) $item['is_featured'])) ?>">Edit</button>
                            <button type="button" class="btn btn-outline-danger btn-sm js-mp-confirm-delete"
                                data-delete-id="<?= $this->esc((string) $item['id']) ?>"
                                data-delete-action="/dashboard/portfolio/delete"
                                data-delete-label="Delete &quot;<?= $this->esc((string) $item['title']) ?>&quot; from your portfolio?">Delete</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php ob_start(); ?>
<form id="mp-portfolio-form" method="post" action="/dashboard/portfolio/save" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <input type="hidden" name="id" value="">
    <div class="mb-3">
        <label class="form-label" for="pf-title">Project title</label>
        <input id="pf-title" name="title" type="text" class="form-control" required maxlength="120" data-mp-autofocus>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-6">
            <label class="form-label" for="pf-cat">Category</label>
            <input id="pf-cat" name="category" type="text" class="form-control" placeholder="e.g. Residential">
        </div>
        <div class="col-6">
            <label class="form-label" for="pf-date">Year / date</label>
            <input id="pf-date" name="completed_on" type="text" class="form-control" placeholder="2026">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="pf-client">Client name (optional)</label>
        <input id="pf-client" name="client_name" type="text" class="form-control" maxlength="100">
    </div>
    <div class="mb-3">
        <label class="form-label" for="pf-desc">Short note</label>
        <textarea id="pf-desc" name="description" class="form-control" rows="2" maxlength="1000"></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label" for="pf-image">Project image</label>
        <input id="pf-image" name="image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" data-mp-resize data-mp-resize-status="pf-img-status">
        <div id="pf-img-status" class="small text-muted mt-1"></div>
    </div>
    <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" id="pf-feat" name="is_featured" value="1">
        <label class="form-check-label" for="pf-feat">Featured on home page</label>
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm">Save project</button>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-portfolio',
    'title' => 'Add portfolio item',
    'titleId' => 'mp-modal-portfolio-title',
    'size' => 'md',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
