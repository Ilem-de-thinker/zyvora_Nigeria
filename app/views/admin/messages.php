<?php
declare(strict_types=1);

/**
 * Purpose: Admin contact messages inbox view with view/status update modal.
 * Inputs: $appName, $pageTitle, $activeSection, $admin, $messages, $statusFilter, $csrfToken, $flashes.
 * Outputs: Inbox table and modal inside layouts/admin.
 * Security notes: Escapes all user-submitted message text via $this->esc().
 * Uses: layouts/admin, partials/dashboard_modal.php, admin.js.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Inbox</p>
    <h1 class="mp-heading h2 mb-1">Contact messages</h1>
    <p class="text-muted small mb-0">Messages sent through the public platform contact form.</p>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach (['all' => 'All', 'new' => 'New', 'read' => 'Read', 'archived' => 'Archived'] as $key => $label): ?>
        <a href="/admin/messages?status=<?= $this->esc($key) ?>" class="btn btn-sm <?= $statusFilter === $key ? 'mp-btn-primary' : 'mp-btn-outline' ?>"><?= $this->esc($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="card mp-card">
    <div class="table-responsive">
        <table class="table mp-table mb-0 align-middle">
            <thead><tr><th>Sender</th><th>Subject</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
                <?php if ($messages === []): ?>
                    <tr><td colspan="5" class="text-muted text-center py-4">No messages found.</td></tr>
                <?php else: ?>
                    <?php foreach ($messages as $m): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= $this->esc((string) $m['name']) ?></div>
                                <div class="small text-muted"><?= $this->esc((string) $m['email']) ?></div>
                            </td>
                            <td class="small"><?= $this->esc((string) $m['subject']) ?></td>
                            <td>
                                <span class="badge <?= (string) $m['status'] === 'new' ? 'bg-warning-subtle text-dark' : 'bg-secondary-subtle text-secondary' ?>">
                                    <?= $this->esc(ucfirst((string) $m['status'])) ?>
                                </span>
                            </td>
                            <td class="small text-muted"><?= $this->esc(substr((string) $m['created_at'], 0, 10)) ?></td>
                            <td class="text-end">
                                <button
                                    type="button"
                                    class="btn mp-btn-outline btn-sm"
                                    data-admin-msg-view
                                    data-id="<?= (int) $m['id'] ?>"
                                    data-name="<?= $this->esc((string) $m['name']) ?>"
                                    data-email="<?= $this->esc((string) $m['email']) ?>"
                                    data-phone="<?= $this->esc((string) ($m['phone'] ?? '')) ?>"
                                    data-subject="<?= $this->esc((string) $m['subject']) ?>"
                                    data-body="<?= $this->esc((string) $m['message']) ?>"
                                    data-status="<?= $this->esc((string) $m['status']) ?>"
                                >Open</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php ob_start(); ?>
<form method="post" action="/admin/messages/status">
    <input type="hidden" name="csrf_token" value="<?= $this->esc((string) $csrfToken) ?>">
    <input type="hidden" name="id" id="msg-edit-id" value="">
    <div class="mb-3 p-3 rounded border bg-light-subtle small">
        <div class="fw-semibold" id="msg-view-sender"></div>
        <div class="text-muted mb-2" id="msg-view-phone"></div>
        <div class="fw-semibold mb-1" id="msg-view-subject"></div>
        <div class="text-dark" id="msg-view-body" style="white-space:pre-wrap;"></div>
    </div>
    <div class="mb-4">
        <label for="msg-edit-status" class="form-label small fw-semibold">Status</label>
        <select id="msg-edit-status" name="status" class="form-select form-select-sm">
            <option value="new">New</option>
            <option value="read">Read</option>
            <option value="archived">Archived</option>
        </select>
    </div>
    <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn mp-btn-outline btn-sm" data-mp-modal-close>Cancel</button>
        <button type="submit" class="btn mp-btn-primary btn-sm px-3">Update status</button>
    </div>
</form>
<?php
$msgBody = (string) ob_get_clean();
$this->insert('partials/dashboard_modal', [
    'id' => 'mp-modal-msg-view',
    'title' => 'Contact message',
    'size' => 'md',
    'bodyHtml' => $msgBody,
]);
?>
