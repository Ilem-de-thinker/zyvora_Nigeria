<?php
declare(strict_types=1);

/**
 * Purpose: Merchant Enquiries inbox with status filter, reply on WhatsApp button, and status modal.
 * Inputs: $appName, $pageTitle, $activeSection, $user, $business, $enquiries, $activeFilter, $csrfToken, $flashes.
 * Outputs: Read-only inbox list + reusable modal to update status (new, contacted, closed).
 * Security notes: Escapes all customer messages/names with $this->esc(); normalises WhatsApp link via make_whatsapp_link().
 * Uses: layouts/dashboard, partials/dashboard_modal.php.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
$bizName = (string) $business['name'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">Inbox</p>
        <h1 class="mp-heading h2 mb-1">Enquiries</h1>
        <p class="text-muted small mb-0">Track customer enquiries and reply directly on WhatsApp.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/dashboard/export/enquiries" class="btn mp-btn-outline btn-sm"><i class="bi bi-download me-1" aria-hidden="true"></i>Export CSV</a>
        <?php foreach (['' => 'All', 'new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'] as $key => $label): ?>
            <a href="/dashboard/enquiries<?= $key !== '' ? '?status=' . $this->esc($key) : '' ?>"
               class="btn btn-sm <?= $activeFilter === $key ? 'mp-btn-primary' : 'mp-btn-outline' ?>"><?= $this->esc($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($enquiries === []): ?>
    <div class="mp-dash-empty">
        <h2 class="h5 fw-semibold mb-2">No enquiries<?= $activeFilter !== '' ? ' with this status' : ' yet' ?></h2>
        <p class="text-muted mb-0">When visitors send an enquiry from your page, it appears here right away.</p>
    </div>
<?php else: ?>
    <div class="d-grid gap-3">
        <?php foreach ($enquiries as $enq): ?>
            <?php
            $st = (string) $enq['status'];
            $badgeClass = match ($st) {
                'contacted' => 'mp-badge-contacted',
                'closed' => 'mp-badge-closed',
                default => 'mp-badge-new',
            };
            $normPhone = normalize_ng_phone((string) $enq['phone']) ?? preg_replace('/\D+/', '', (string) $enq['phone']);
            $waReply = $normPhone ? make_whatsapp_link($normPhone, 'Hello ' . (string) $enq['customer_name'] . ', thanks for reaching out to ' . $bizName . '.') : '';
            ?>
            <div class="card mp-card p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="fw-semibold"><?= $this->esc((string) $enq['customer_name']) ?></div>
                        <div class="small text-muted"><?= $this->esc((string) $enq['phone']) ?> · <?= $this->esc(substr((string) $enq['created_at'], 0, 10)) ?></div>
                    </div>
                    <span class="mp-badge <?= $badgeClass ?>"><?= $this->esc(ucfirst($st)) ?></span>
                </div>
                <p class="mb-3" style="white-space:pre-line;"><?= $this->esc((string) $enq['message']) ?></p>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($waReply !== ''): ?>
                        <a class="btn mp-btn-primary btn-sm" href="<?= $this->esc($waReply) ?>" target="_blank" rel="noopener">Reply on WhatsApp</a>
                    <?php endif; ?>
                    <button type="button" class="btn mp-btn-outline btn-sm js-mp-enq-edit"
                        data-id="<?= $this->esc((string) $enq['id']) ?>"
                        data-name="<?= $this->esc((string) $enq['customer_name']) ?>"
                        data-phone="<?= $this->esc((string) $enq['phone']) ?>"
                        data-message="<?= $this->esc((string) $enq['message']) ?>"
                        data-status="<?= $this->esc($st) ?>">Update status</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php ob_start(); ?>
<form id="mp-enquiry-form" method="post" action="/dashboard/enquiries/status">
    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
    <input type="hidden" name="id" value="">
    <p id="mp-enq-who" class="fw-semibold mb-1"></p>
    <p id="mp-enq-msg" class="small text-muted mb-3" style="white-space:pre-line;"></p>
    <div class="mb-4">
        <label class="form-label" for="enq-status">Status</label>
        <select id="enq-status" name="status" class="form-select">
            <option value="new">New</option>
            <option value="contacted">Contacted</option>
            <option value="closed">Closed</option>
        </select>
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm">Save status</button>
    </div>
</form>
<?php
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-enquiry',
    'title' => 'Update enquiry status',
    'size' => 'sm',
    'bodyHtml' => (string) ob_get_clean(),
]);
?>
