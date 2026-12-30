<?php
declare(strict_types=1);

/**
 * Purpose: Admin legal pages editor view for Terms, Privacy, and Refund Policy.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $legalPages, $csrfToken, $flashes.
 * Outputs: Cards/list for each legal page with modal plain-text editor.
 * Security notes: CSRF protected POST; content is escaped on public display.
 * Uses: layouts/admin, partials/dashboard_modal.php, admin.js.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Content</p>
    <h1 class="mp-heading h2 mb-1">Legal pages</h1>
    <p class="text-muted small mb-0">Edit Terms, Privacy, and Refund policies. Separate paragraphs with a blank line. Leave blank to keep default text.</p>
</div>

<div class="row g-3">
    <?php foreach ($legalPages as $lp): ?>
        <div class="col-md-4">
            <div class="card mp-card p-4 h-100 d-flex flex-column">
                <h2 class="h5 fw-semibold mb-1"><?= $this->esc((string) $lp['title']) ?></h2>
                <div class="small text-muted mb-3">
                    <?= $lp['updated_at'] !== '' ? 'Updated ' . $this->esc(substr((string) $lp['updated_at'], 0, 10)) : 'Using built-in default copy' ?>
                </div>
                <div class="mt-auto d-flex gap-2">
                    <a href="<?= $this->esc((string) $lp['url']) ?>" target="_blank" rel="noopener" class="btn mp-btn-outline btn-sm">View</a>
                    <button
                        type="button"
                        class="btn mp-btn-primary btn-sm"
                        data-admin-legal-edit
                        data-slug="<?= $this->esc((string) $lp['slug']) ?>"
                        data-title="<?= $this->esc((string) $lp['title']) ?>"
                        data-content="<?= $this->esc((string) $lp['content']) ?>"
                    >Edit</button>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php ob_start(); ?>
<form method="post" action="/admin/legal/save">
    <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
    <input type="hidden" name="slug" id="legal-edit-slug" value="">
    <div class="small text-muted mb-3">Page slug: <strong id="legal-edit-slug-label"></strong></div>
    <div class="mb-3">
        <label for="legal-edit-title" class="form-label small fw-semibold">Page title</label>
        <input type="text" id="legal-edit-title" name="title" maxlength="120" class="form-control form-control-sm" required>
    </div>
    <div class="mb-4">
        <label for="legal-edit-content" class="form-label small fw-semibold">Body copy (plain text)</label>
        <textarea id="legal-edit-content" name="content" rows="10" maxlength="20000" class="form-control form-control-sm" placeholder="Write clear policy paragraphs separated by a blank line."></textarea>
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm px-3">Save page</button>
    </div>
</form>
<?php
$legalBody = (string) ob_get_clean();
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-legal-edit',
    'title' => 'Edit legal page',
    'size' => 'lg',
    'bodyHtml' => $legalBody,
]);
?>
