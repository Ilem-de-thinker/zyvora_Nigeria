<?php
declare(strict_types=1);

/**
 * Purpose: Channel A Merchant-to-Zyvora Support view at GET /dashboard/support.
 * Inputs: $tickets, $activeThread, $messages, $attachments, $statusFilter, $supportCfg, $waSupportUrl, $planName, $csrfToken.
 * Outputs: New ticket form, status filters, ticket list, conversation thread, and prefilled WhatsApp support button.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
$attByMsg = [];
foreach (($attachments ?? []) as $att) {
    $attByMsg[(int) ($att['message_id'] ?? 0)][] = $att;
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">Channel A &middot; Merchant Support</p>
        <h1 class="mp-heading h2 mb-1">Help &amp; support</h1>
        <p class="text-muted small mb-0">Support hours: <?= $this->esc((string) ($supportCfg['support_hours'] ?? '')) ?> &middot; Plan: <strong><?= $this->esc((string) ($planName ?? 'Starter')) ?></strong></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/help" target="_blank" rel="noopener" class="btn mp-btn-outline btn-sm">Help Centre</a>
        <?php if (!empty($waSupportUrl)): ?>
            <a href="<?= $this->esc((string) $waSupportUrl) ?>" target="_blank" rel="noopener" class="btn mp-btn-primary btn-sm"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Chat with <?= $this->esc((string) $appName) ?> on WhatsApp</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <form method="post" action="/dashboard/support/create" enctype="multipart/form-data" class="card mp-card p-4 mb-4">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <h2 class="h6 fw-semibold mb-3">Open a new ticket</h2>
            <div class="row g-2 mb-3">
                <div class="col-7">
                    <label class="form-label small" for="tk-cat">Category</label>
                    <select id="tk-cat" name="category" class="form-select form-select-sm">
                        <option value="store_setup">Store setup</option>
                        <option value="payments">Payments &amp; payouts</option>
                        <option value="kyc">Verification (KYC)</option>
                        <option value="billing">Billing &amp; plans</option>
                        <option value="technical">Technical issue</option>
                        <option value="report_abuse">Report abuse</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="col-5">
                    <label class="form-label small" for="tk-prio">Priority</label>
                    <select id="tk-prio" name="priority" class="form-select form-select-sm">
                        <option value="normal">Normal</option>
                        <option value="low">Low</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
            </div>
            <div class="mb-2">
                <label class="form-label small" for="tk-subj">Subject</label>
                <input id="tk-subj" name="subject" type="text" class="form-control form-control-sm" required minlength="4" maxlength="180" placeholder="Short summary of your question">
                <div id="mp-help-suggest" class="small mt-2 d-none"></div>
            </div>
            <div class="mb-3">
                <label class="form-label small" for="tk-body">Message</label>
                <textarea id="tk-body" name="message" class="form-control form-control-sm" rows="4" required minlength="10"></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label small" for="tk-att">Attachment (JPG, PNG, PDF, max 5 MB)</label>
                <input id="tk-att" name="attachment" type="file" class="form-control form-control-sm" accept="image/jpeg,image/png,application/pdf">
            </div>
            <button type="submit" class="btn mp-btn-primary btn-sm w-100">Submit ticket</button>
        </form>

        <div class="card mp-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-semibold mb-0">My tickets</h2>
                <form method="get" action="/dashboard/support" class="d-flex gap-1">
                    <select name="status" class="form-select form-select-sm" aria-label="Filter status">
                        <option value="">All</option>
                        <?php foreach (['open','waiting_on_customer','waiting_on_support','resolved','closed'] as $st): ?>
                            <option value="<?= $st ?>"<?= ($statusFilter ?? '') === $st ? ' selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn mp-btn-outline btn-sm">Go</button>
                </form>
            </div>
            <?php if (empty($tickets)): ?>
                <p class="small text-muted mb-0 py-3 text-center">No tickets yet.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($tickets as $t): ?>
                        <a href="/dashboard/support?thread=<?= (int) $t['id'] ?>" class="list-group-item list-group-item-action px-2 py-3<?= ($activeThread['id'] ?? 0) === $t['id'] ? ' bg-light' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center small">
                                <strong><?= $this->esc((string) $t['reference']) ?></strong>
                                <span class="text-muted"><?= $this->esc(ucwords(str_replace('_', ' ', (string) $t['status']))) ?></span>
                            </div>
                            <div class="small text-truncate"><?= $this->esc((string) $t['subject']) ?></div>
                            <?php if ((int) $t['unread_for_merchant'] > 0): ?><span class="badge bg-dark mt-1"><?= (int) $t['unread_for_merchant'] ?> new</span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <?php if (!empty($activeThread)): ?>
            <div class="card mp-card p-4">
                <div class="border-bottom pb-3 mb-3">
                    <p class="small text-muted mb-1"><?= $this->esc((string) $activeThread['reference']) ?> &middot; <?= $this->esc(ucwords(str_replace('_', ' ', (string) $activeThread['category']))) ?></p>
                    <h2 class="h5 fw-semibold mb-1"><?= $this->esc((string) $activeThread['subject']) ?></h2>
                    <span class="small text-muted">Status: <?= $this->esc(ucwords(str_replace('_', ' ', (string) $activeThread['status']))) ?></span>
                </div>
                <div class="d-grid gap-3 mb-4">
                    <?php foreach ($messages as $m): ?>
                        <div class="p-3 rounded border">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <strong><?= $this->esc((string) $m['sender_name']) ?></strong>
                                <span><?= $this->esc(substr((string) $m['created_at'], 0, 16)) ?> UTC</span>
                            </div>
                            <div style="white-space:pre-line;"><?= $this->esc((string) $m['body']) ?></div>
                            <?php if (!empty($attByMsg[(int) $m['id']])): ?>
                                <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-2">
                                    <?php foreach ($attByMsg[(int) $m['id']] as $att): ?>
                                        <a href="/support/attachment/<?= (int) $att['id'] ?>" target="_blank" rel="noopener" class="small"><?= $this->esc((string) $att['original_name']) ?></a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form method="post" action="/dashboard/support/reply" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                    <input type="hidden" name="thread_id" value="<?= (int) $activeThread['id'] ?>">
                    <textarea name="body" class="form-control mb-2" rows="3" required placeholder="Reply to support..."></textarea>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <input name="attachment" type="file" class="form-control form-control-sm" style="max-width:260px;" accept="image/jpeg,image/png,application/pdf">
                        <button type="submit" class="btn mp-btn-primary btn-sm">Send reply</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="card mp-card p-5 text-center text-muted">
                <p class="mb-0">Select a ticket on the left to read replies, or open a new ticket.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
