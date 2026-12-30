<?php
declare(strict_types=1);

/**
 * Purpose: Reusable modal allowing merchants to generate single or bulk item drafts via Groq AI.
 * Inputs: $itemType ('product'|'service'), $csrfToken (string).
 * Outputs: Renders partials/dashboard_modal.php with id 'mp-modal-ai-draft'.
 * Security notes: CSRF handled by ai_jobs.js; browser resizes uploaded photos before POST.
 * Uses: partials/dashboard_modal.php.
 */

$noun = ($itemType ?? 'product') === 'service' ? 'service' : 'product';
ob_start();
?>
<form id="mp-ai-draft-form" method="post" action="/dashboard/ai/drafts/start" enctype="multipart/form-data">
    <input type="hidden" name="item_type" value="<?= $this->esc($noun) ?>">
    <p class="small text-muted mb-3">
        Upload one or several photos, or write a short note. Drafts go to a review page before anything is published, and your photos stay attached.
    </p>
    <div class="mb-3">
        <label class="form-label small fw-semibold" for="ai-draft-images">Photos (optional, up to 10)</label>
        <input id="ai-draft-images" name="images[]" type="file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" multiple data-mp-resize data-mp-max-files="10" data-mp-resize-status="ai-draft-img-status">
        <div id="ai-draft-img-status" class="small text-muted mt-1"></div>
    </div>
    <div class="mb-3">
        <label class="form-label small fw-semibold" for="ai-draft-notes">Short description (optional)</label>
        <textarea id="ai-draft-notes" name="notes" rows="3" maxlength="800" class="form-control form-control-sm" placeholder="Key materials, sizes, or what is included. Do not enter phone numbers or emails."></textarea>
    </div>
    <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" id="ai-draft-bulk" name="bulk_mode" value="1">
        <label class="form-check-label small" for="ai-draft-bulk">Bulk mode (create one draft per uploaded photo)</label>
    </div>
    <div id="mp-ai-draft-feedback" class="small text-danger mb-2"></div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm px-3">Generate drafts</button>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-ai-draft',
    'title' => 'Use AI to draft ' . $noun . 's',
    'size' => 'md',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
