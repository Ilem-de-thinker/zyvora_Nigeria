<?php
declare(strict_types=1);

/**
 * Purpose: Channel B Customer-to-Merchant Support Inbox view at GET /dashboard/customer-support.
 * Inputs: $threads, $unreadCount, $activeThread, $messages, $attachments, $order, $dispute, $cannedReplies, $replyBadge, $statusFilter, $catFilter.
 * Outputs: Inbox list, thread view, order context sidebar, quick actions, and canned replies manager.
 */

$this->layout('layouts/dashboard', compact('appName', 'pageTitle', 'activeSection', 'user', 'business', 'csrfToken', 'flashes'));
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="mp-eyebrow mb-1">Channel B &middot; Customer Inbox</p>
        <h1 class="mp-heading h2 mb-1">Customer support</h1>
        <p class="text-muted small mb-0">
            <?= (int) ($unreadCount ?? 0) ?> unread message(s)
            <?php if (!empty($replyBadge)): ?> &middot; <span class="text-dark fw-semibold"><?= $this->esc((string) $replyBadge) ?></span><?php endif; ?>
        </p>
    </div>
    <form method="get" action="/dashboard/customer-support" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm" aria-label="Status">
            <option value="">All statuses</option>
            <?php foreach (['open','waiting_on_support','waiting_on_customer','resolved','closed'] as $st): ?>
                <option value="<?= $st ?>"<?= ($statusFilter ?? '') === $st ? ' selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn mp-btn-outline btn-sm">Filter</button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mp-card p-2">
            <?php if (empty($threads)): ?>
                <p class="small text-muted text-center p-4 mb-0">No customer messages yet.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($threads as $t): ?>
                        <a href="/dashboard/customer-support?thread=<?= (int) $t['id'] ?>" class="list-group-item list-group-item-action px-2 py-3<?= ($activeThread['id'] ?? 0) === $t['id'] ? ' bg-light' : '' ?>">
                            <div class="d-flex justify-content-between small">
                                <strong><?= $this->esc((string) $t['reference']) ?></strong>
                                <span class="text-muted"><?= (string) $t['channel'] === 'dispute' ? 'DISPUTE' : $this->esc(ucwords(str_replace('_', ' ', (string) $t['status']))) ?></span>
                            </div>
                            <div class="small text-truncate"><?= $this->esc((string) $t['subject']) ?></div>
                            <div class="small text-muted"><?= $this->esc((string) ($t['requester_name'] ?? 'Customer')) ?></div>
                            <?php if ((int) $t['unread_for_merchant'] > 0): ?><span class="badge bg-dark mt-1"><?= (int) $t['unread_for_merchant'] ?> unread</span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <form method="post" action="/dashboard/customer-support/reply" class="card mp-card p-3 mt-3">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <input type="hidden" name="action" value="save_canned">
            <h2 class="h6 fw-semibold mb-2">Add canned reply</h2>
            <input name="canned_title" type="text" class="form-control form-control-sm mb-2" placeholder="Short title" required>
            <textarea name="canned_body" class="form-control form-control-sm mb-2" rows="2" placeholder="Reply template (supports {{name}}, {{order_ref}})" required></textarea>
            <button type="submit" class="btn mp-btn-outline btn-sm w-100">Save reply</button>
        </form>
    </div>

    <div class="col-lg-8">
        <?php if (!empty($activeThread)): ?>
            <div class="card mp-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-3">
                    <div>
                        <p class="small text-muted mb-1"><?= $this->esc((string) $activeThread['reference']) ?> &middot; <?= $this->esc(ucwords(str_replace('_', ' ', (string) $activeThread['category']))) ?></p>
                        <h2 class="h5 fw-semibold mb-0"><?= $this->esc((string) $activeThread['subject']) ?></h2>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <form method="post" action="/dashboard/customer-support/reply">
                            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                            <input type="hidden" name="thread_id" value="<?= (int) $activeThread['id'] ?>">
                            <input type="hidden" name="action" value="mark_resolved">
                            <button type="submit" class="btn mp-btn-outline btn-sm">Mark resolved</button>
                        </form>
                        <?php if (!empty($order)): ?>
                            <form method="post" action="/dashboard/customer-support/reply">
                                <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                                <input type="hidden" name="thread_id" value="<?= (int) $activeThread['id'] ?>">
                                <input type="hidden" name="action" value="mark_shipped">
                                <button type="submit" class="btn mp-btn-outline btn-sm">Mark shipped</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($order)): ?>
                    <div class="alert alert-light border small d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <span><strong>Order:</strong> <?= $this->esc((string) $order['reference']) ?></span>
                        <span><strong>Total:</strong> <?= $this->esc(format_naira((int) $order['total_kobo'])) ?></span>
                        <span><strong>Payment:</strong> <?= $this->esc(ucfirst((string) $order['payment_status'])) ?></span>
                        <span><strong>Status:</strong> <?= $this->esc(ucfirst((string) $order['status'])) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($dispute)): ?>
                    <div class="alert alert-warning small mb-3">
                        <strong>Dispute escalated to <?= $this->esc((string) $appName) ?>.</strong>
                        <?php if (!empty($dispute['merchant_deadline_at'])): ?>Response due by <?= $this->esc(substr((string) $dispute['merchant_deadline_at'], 0, 16)) ?> UTC.<?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="d-grid gap-3 mb-4">
                    <?php foreach ($messages as $m): ?>
                        <div class="p-3 rounded border">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <strong><?= $this->esc((string) $m['sender_name']) ?> (<?= $this->esc(ucfirst((string) $m['sender_role'])) ?>)</strong>
                                <span><?= $this->esc(substr((string) $m['created_at'], 0, 16)) ?> UTC</span>
                            </div>
                            <div style="white-space:pre-line;"><?= $this->esc((string) $m['body']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (!empty($cannedReplies)): ?>
                    <div class="mb-2 d-flex flex-wrap gap-1">
                        <?php foreach ($cannedReplies as $cr): ?>
                            <?php $filled = support_render_canned((string) $cr['body'], ['name' => (string) ($activeThread['requester_name'] ?? 'there'), 'order_ref' => (string) ($order['reference'] ?? ''), 'store' => (string) $business['name'], 'ref' => (string) $activeThread['reference']]); ?>
                            <button type="button" class="btn btn-sm btn-light border js-canned-fill" data-body="<?= $this->esc($filled) ?>"><?= $this->esc((string) $cr['title']) ?></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="/dashboard/customer-support/reply">
                    <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                    <input type="hidden" name="thread_id" value="<?= (int) $activeThread['id'] ?>">
                    <input type="hidden" name="action" value="reply">
                    <textarea id="cs-reply-body" name="body" class="form-control mb-2" rows="3" required placeholder="Reply to your customer..."></textarea>
                    <button type="submit" class="btn mp-btn-primary btn-sm">Send reply</button>
                </form>
            </div>
        <?php else: ?>
            <div class="card mp-card p-5 text-center text-muted">
                <p class="mb-0">Choose a customer conversation from the left to view order details and respond.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
