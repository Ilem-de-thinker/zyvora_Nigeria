<?php
declare(strict_types=1);

/**
 * Purpose: Version history restore modal, preset confirmation modal, and lightweight image crop modal for Page editor.
 * Inputs: $versions (array), $csrfToken (string).
 * Outputs: Three reusable ZyvoraModal dialogs.
 * Security notes: Escapes all labels; actions post CSRF tokens; cropper runs purely on local canvas before upload.
 * Uses: app/views/partials/dashboard_modal.php, modals.js, page_editor_crop.js, page_editor_sections.js.
 */

ob_start();
?>
<div id="mp-pe-versions-list" class="d-grid gap-2">
    <?php if (empty($versions)): ?>
        <p class="text-muted small mb-0">No published snapshots yet. Click Publish to save your first version.</p>
    <?php else: ?>
        <?php foreach ($versions as $ver): ?>
            <div class="d-flex align-items-center justify-content-between gap-2 p-2 border rounded-3">
                <div>
                    <div class="fw-semibold small">Version <?= $this->esc((string) $ver['version_number']) ?></div>
                    <div class="text-muted" style="font-size:0.75rem;"><?= $this->esc((string) $ver['created_at']) ?></div>
                </div>
                <button type="button" class="btn mp-btn-outline btn-sm js-pe-restore-version" data-version-id="<?= $this->esc((string) $ver['id']) ?>">Restore</button>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php
$versionsHtml = (string) ob_get_clean();
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-pe-modal-versions',
    'title' => 'Published versions (last 10)',
    'size' => 'sm',
    'bodyHtml' => $versionsHtml,
]);

ob_start();
?>
<p class="small text-muted mb-3">Apply <strong id="mp-pe-preset-name"></strong> to your draft? You can undo right after or restore any saved version later.</p>
<div class="d-flex justify-content-end gap-2">
    <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
    <button type="button" id="mp-pe-preset-confirm" class="btn mp-btn-primary btn-sm px-3">Apply preset</button>
</div>
<?php
$presetHtml = (string) ob_get_clean();
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-pe-modal-preset',
    'title' => 'Apply starter preset',
    'size' => 'sm',
    'bodyHtml' => $presetHtml,
]);

ob_start();
?>
<div class="d-grid gap-3">
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <input type="file" id="mp-pe-crop-file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
        <select id="mp-pe-crop-aspect" class="form-select form-select-sm" style="max-width:150px;" aria-label="Aspect ratio">
            <option value="16/9">16:9 Banner</option>
            <option value="4/3">4:3 Standard</option>
            <option value="1/1">1:1 Square</option>
        </select>
    </div>
    <div class="border rounded-3 overflow-hidden bg-light text-center" style="min-height:200px;display:flex;align-items:center;justify-content:center;">
        <canvas id="mp-pe-crop-canvas" style="max-width:100%;max-height:320px;"></canvas>
    </div>
    <div class="d-flex align-items-center gap-2">
        <label for="mp-pe-crop-zoom" class="small text-muted flex-shrink-0">Zoom</label>
        <input type="range" id="mp-pe-crop-zoom" class="form-range" min="1" max="2.5" step="0.05" value="1">
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="button" id="mp-pe-crop-upload" class="btn mp-btn-primary btn-sm px-3" disabled>Crop &amp; upload</button>
    </div>
</div>
<?php
$cropHtml = (string) ob_get_clean();
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-pe-modal-crop',
    'title' => 'Upload & crop image',
    'size' => 'md',
    'bodyHtml' => $cropHtml,
]);
