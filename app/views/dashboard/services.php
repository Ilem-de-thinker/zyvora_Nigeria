<?php
declare(strict_types=1);

/**
 * Purpose: Read-only Services management list for Business-type merchants with modal create/edit/delete.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $services, $plan, $limitInfo, $csrfToken, $flashes.
 * Outputs: Service list + reusable modal form; delete uses stacked confirmation layer.
 * Security notes: Zero inline editing; escapes all values with $this->esc(); CSRF on POST forms.
 * Uses: layouts/dashboard, partials/dashboard_modal.php.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes', 'aiEnabled'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">Offerings</p>
        <h1 class="mp-heading h2 mb-1">Services</h1>
        <p class="text-muted small mb-0"><?= $this->esc((string) $limitInfo['current']) ?> of <?= $this->esc((string) $limitInfo['limit']) ?> services used on <?= $this->esc((string) $plan['name']) ?>.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (!empty($aiEnabled)): ?>
            <a href="/dashboard/ai/drafts" class="btn mp-btn-outline btn-sm">Drafts</a>
            <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-open="mp-modal-ai-draft">Use AI</button>
        <?php endif; ?>
        <button type="button" class="btn mp-btn-primary btn-sm js-mp-service-new"<?= !$limitInfo['ok'] ? ' disabled' : '' ?>>Add service</button>
    </div>
</div>

<?php if (!$limitInfo['ok']): ?>
    <div class="alert alert-warning small mb-4">
        <?= $this->esc((string) $limitInfo['message']) ?> <a href="/dashboard/billing" class="fw-semibold">View billing</a>
    </div>
<?php endif; ?>

<?php if ($services === []): ?>
    <div class="mp-dash-empty">
        <h2 class="h5 fw-semibold mb-2">No services yet</h2>
        <p class="text-muted mb-3">List the services you offer with optional starting prices and durations so clients can enquire.</p>
        <button type="button" class="btn mp-btn-primary btn-sm js-mp-service-new">Add your first service</button>
    </div>
<?php else: ?>
    <div class="card mp-card overflow-hidden">
        <div class="table-responsive">
            <table class="table mp-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Starting price</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <?php if (!empty($s['image_path'])): ?>
                                        <img src="<?= $this->esc((string) $s['image_path']) ?>" alt="" class="mp-dash-thumb">
                                    <?php else: ?>
                                        <div class="mp-dash-thumb d-flex align-items-center justify-content-center small text-muted">—</div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-semibold"><?= $this->esc((string) $s['name']) ?></div>
                                        <?php if ((int) $s['is_featured'] === 1): ?><span class="small text-muted">Featured</span><?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="fw-semibold"><?= $this->esc(format_service_price($s)) ?></td>
                            <td class="small text-muted"><?= $this->esc((string) ($s['duration_label'] ?: '—')) ?></td>
                            <td>
                                <span class="mp-badge<?= (int) $s['is_active'] === 1 ? '' : ' mp-badge-closed' ?>"><?= (int) $s['is_active'] === 1 ? 'Active' : 'Hidden' ?></span>
                            </td>
                            <td class="text-end">
                                <?php $svcVarCount = (int) ($variantCounts[(int) $s['id']] ?? 0); ?>
                                <button type="button" class="btn mp-btn-outline btn-sm js-mp-svc-variants-open me-1" data-id="<?= $this->esc((string) $s['id']) ?>" data-name="<?= $this->esc((string) $s['name']) ?>">Variants<?= $svcVarCount > 0 ? ' (' . $svcVarCount . ')' : '' ?></button>
                                <button type="button" class="btn mp-btn-outline btn-sm js-mp-service-edit" data-id="<?= $this->esc((string) $s['id']) ?>">Edit</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php ob_start(); ?>
<form id="mp-service-form" method="post" action="/dashboard/services/save" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <input type="hidden" name="id" value="">

    <div class="mb-3">
        <label class="form-label" for="svc-name">Service name</label>
        <input id="svc-name" name="name" type="text" class="form-control" required maxlength="120" data-mp-autofocus>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-6">
            <label class="form-label" for="svc-price">Starting price (₦)</label>
            <input id="svc-price" name="price_naira" type="text" inputmode="decimal" class="form-control" placeholder="Leave blank for quote">
        </div>
        <div class="col-6">
            <label class="form-label" for="svc-label">Or quote label</label>
            <input id="svc-label" name="price_label" type="text" class="form-control" placeholder="Ask for a quote">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="svc-duration">Duration (optional)</label>
        <input id="svc-duration" name="duration_label" type="text" class="form-control" placeholder="e.g. 2 hours or 3–4 weeks">
    </div>
    <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label mb-0" for="svc-desc">Short description</label>
            <?php if (!empty($aiEnabled)): ?>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none js-mp-ai-describe" data-name-input="svc-name" data-target-textarea="svc-desc">Write with AI</button>
            <?php endif; ?>
        </div>
        <textarea id="svc-desc" name="description" class="form-control" rows="3" maxlength="2500"></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label" for="svc-image">Service image (optional)</label>
        <input id="svc-image" name="image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" data-mp-resize data-mp-resize-status="svc-img-status">
        <div id="svc-img-status" class="small text-muted mt-1"></div>
    </div>
    <div class="d-flex flex-wrap gap-4 mb-4">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="svc-active" name="is_active" value="1" checked>
            <label class="form-check-label" for="svc-active">Visible on page</label>
        </div>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="svc-feat" name="is_featured" value="1">
            <label class="form-check-label" for="svc-feat">Featured on home page</label>
        </div>
    </div>
    <div class="d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
        <button id="mp-service-delete-btn" type="button" class="btn btn-outline-danger btn-sm d-none js-mp-confirm-delete">Delete service</button>
        <div class="d-flex gap-2 ms-auto">
            <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
            <button type="submit" class="btn mp-btn-primary btn-sm">Save service</button>
        </div>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-service',
    'title' => 'Add service',
    'titleId' => 'mp-modal-service-title',
    'size' => 'md',
    'bodyHtml' => (string) ob_get_clean(),
]);
if (!empty($aiEnabled)) {
    $this->insert('partials/ai_draft_modal', ['itemType' => 'service', 'csrfToken' => $csrfToken]);
}
ob_start();
?>
<div id="mp-svc-variants-list" class="mb-3 small text-muted">Loading options...</div>
<form id="mp-svc-variant-form" method="post" action="/dashboard/services/variants/save" class="border-top pt-3">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <input type="hidden" name="service_id" id="mp-svc-var-service-id" value="">
    <input type="hidden" name="id" id="mp-svc-var-id" value="">
    <div class="row g-2 mb-2">
        <div class="col-12 col-sm-5">
            <label class="form-label small mb-1" for="mp-svc-var-name">Package / Tier name</label>
            <input id="mp-svc-var-name" name="name" type="text" class="form-control form-control-sm" required maxlength="80" placeholder="Full Home Package">
        </div>
        <div class="col-6 col-sm-3">
            <label class="form-label small mb-1" for="mp-svc-var-delta">Price diff (₦)</label>
            <input id="mp-svc-var-delta" name="price_delta_naira" type="number" step="0.01" class="form-control form-control-sm" value="0" placeholder="0 or 50000">
        </div>
        <div class="col-6 col-sm-4">
            <label class="form-label small mb-1" for="mp-svc-var-dur">Duration override</label>
            <input id="mp-svc-var-dur" name="duration_label" type="text" maxlength="80" class="form-control form-control-sm" placeholder="e.g. 6 weeks">
        </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <button type="button" class="btn mp-btn-outline btn-sm" id="mp-svc-var-reset">Reset</button>
        <button type="submit" class="btn mp-btn-primary btn-sm">Save option</button>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-svc-variants',
    'title' => 'Service packages & tiers',
    'titleId' => 'mp-modal-svc-variants-title',
    'size' => 'md',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
