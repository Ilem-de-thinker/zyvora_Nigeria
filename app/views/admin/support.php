<?php
declare(strict_types=1);

/**
 * Purpose: Unified Admin Support Area view for GET /admin/support with 6 tabs:
 *          Merchant tickets, Disputes, Reports, Help centre, Canned replies, Settings.
 * Inputs: $tab, $metrics, $supportCfg, $threads, $disputesList, $activeThread, $activeDispute, $activeOrder,
 *         $activeTrustScore, $activeStrikes, $accessBlocked, $messages, $attachments, $admins, $helpArticles, $cannedReplies, $filters, $csrfToken.
 */

$this->layout('layouts/admin', compact('appName', 'pageTitle', 'activeSection', 'admin', 'csrfToken', 'flashes'));
$tabs = [
    'tickets' => 'Merchant tickets',
    'disputes' => 'Disputes',
    'reports' => 'Reports',
    'help' => 'Help centre',
    'canned' => 'Canned replies',
    'settings' => 'Settings',
];
?>
<div class="mb-4">
    <p class="mp-eyebrow mb-1">Unified Support Hub</p>
    <h1 class="mp-heading h2 mb-2">Support, disputes &amp; reports</h1>
    <div class="row g-3 mt-1">
        <div class="col-6 col-md-3"><div class="card mp-card p-3"><div class="small text-muted">Open tickets</div><div class="h4 mb-0"><?= (int) $metrics['open_tickets'] ?></div></div></div>
        <div class="col-6 col-md-3"><div class="card mp-card p-3"><div class="small text-muted">Open disputes</div><div class="h4 mb-0"><?= (int) $metrics['open_disputes'] ?></div></div></div>
        <div class="col-6 col-md-3"><div class="card mp-card p-3"><div class="small text-muted">Open reports</div><div class="h4 mb-0"><?= (int) $metrics['open_reports'] ?></div></div></div>
        <div class="col-6 col-md-3"><div class="card mp-card p-3"><div class="small text-muted">Avg first response</div><div class="h4 mb-0"><?= $this->esc((string) $metrics['avg_first_response_hrs']) ?>h</div></div></div>
    </div>
</div>

<ul class="nav nav-tabs mb-4">
    <?php foreach ($tabs as $k => $lbl): ?>
        <li class="nav-item">
            <a class="nav-link<?= $tab === $k ? ' active fw-semibold' : '' ?>" href="/admin/support?tab=<?= $k ?>"><?= $this->esc($lbl) ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if (!empty($accessBlocked)): ?>
    <div class="alert alert-danger">Private customer-to-merchant threads cannot be viewed by admins unless escalated or reported. This attempt has been logged.</div>
<?php endif; ?>

<?php if (in_array($tab, ['tickets', 'disputes', 'reports'], true)): ?>
    <form method="get" action="/admin/support" class="row g-2 mb-3">
        <input type="hidden" name="tab" value="<?= $this->esc($tab) ?>">
        <div class="col-md-4"><input type="search" name="q" class="form-control form-control-sm" placeholder="Search ref, store, email..." value="<?= $this->esc((string) ($filters['q'] ?? '')) ?>"></div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm"><option value="">All status</option>
                <?php foreach (['open','waiting_on_support','waiting_on_customer','resolved','closed'] as $s): ?>
                    <option value="<?= $s ?>"<?= ($filters['status'] ?? '') === $s ? ' selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="priority" class="form-select form-select-sm"><option value="">All priority</option>
                <?php foreach (['low','normal','high','urgent'] as $p): ?>
                    <option value="<?= $p ?>"<?= ($filters['priority'] ?? '') === $p ? ' selected' : '' ?>><?= ucfirst($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn mp-btn-outline btn-sm w-100">Apply</button></div>
    </form>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card mp-card p-2">
                <?php if (empty($threads)): ?>
                    <p class="small text-muted text-center p-4 mb-0">No items in this queue.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($threads as $t): ?>
                            <?php
                            $ageHours = (time() - (strtotime((string) $t['created_at']) ?: time())) / 3600;
                            $overdue = empty($t['first_response_at']) && $ageHours > (int) $supportCfg['sla_first_response_hours'];
                            ?>
                            <a href="/admin/support?tab=<?= $this->esc($tab) ?>&thread=<?= (int) $t['id'] ?>" class="list-group-item list-group-item-action px-2 py-3<?= ($activeThread['id'] ?? 0) === $t['id'] ? ' bg-light' : '' ?>">
                                <div class="d-flex justify-content-between small">
                                    <strong><?= $this->esc((string) $t['reference']) ?><?= !empty($t['plan_tier']) && $t['plan_tier'] !== 'starter' ? ' <span class="badge bg-dark">Paid</span>' : '' ?></strong>
                                    <span><?= $overdue ? '<span class="badge bg-danger">SLA overdue</span>' : $this->esc(ucwords(str_replace('_', ' ', (string) $t['status']))) ?></span>
                                </div>
                                <div class="small text-truncate"><?= $this->esc((string) $t['subject']) ?></div>
                                <div class="small text-muted"><?= $this->esc((string) ($t['business_name'] ?? $t['requester_email'] ?? 'Visitor')) ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-7">
            <?php if (!empty($activeThread)): ?>
                <div class="card mp-card p-4 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-3">
                        <div>
                            <p class="small text-muted mb-1"><?= $this->esc((string) $activeThread['reference']) ?> &middot; <?= $this->esc((string) ($activeThread['business_name'] ?? '')) ?></p>
                            <h2 class="h5 fw-semibold mb-0"><?= $this->esc((string) $activeThread['subject']) ?></h2>
                        </div>
                        <?php if ($activeTrustScore !== null): ?>
                            <span class="badge bg-secondary">Admin Trust Score: <?= (int) $activeTrustScore ?>/100</span>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="/admin/support/thread" class="row g-2 mb-3">
                        <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                        <input type="hidden" name="thread_id" value="<?= (int) $activeThread['id'] ?>">
                        <input type="hidden" name="tab" value="<?= $this->esc($tab) ?>">
                        <input type="hidden" name="op" value="update_meta">
                        <div class="col-4"><select name="status" class="form-select form-select-sm"><?php foreach (['open','waiting_on_support','waiting_on_customer','resolved','closed'] as $s): ?><option value="<?= $s ?>"<?= $activeThread['status'] === $s ? ' selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?></select></div>
                        <div class="col-3"><select name="priority" class="form-select form-select-sm"><?php foreach (['low','normal','high','urgent'] as $p): ?><option value="<?= $p ?>"<?= $activeThread['priority'] === $p ? ' selected' : '' ?>><?= ucfirst($p) ?></option><?php endforeach; ?></select></div>
                        <div class="col-3"><select name="assigned_admin_id" class="form-select form-select-sm"><option value="">Unassigned</option><?php foreach ($admins as $ad): ?><option value="<?= (int) $ad['id'] ?>"<?= (int) ($activeThread['assigned_admin_id'] ?? 0) === (int) $ad['id'] ? ' selected' : '' ?>><?= $this->esc((string) $ad['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="col-2"><button type="submit" class="btn mp-btn-outline btn-sm w-100">Save</button></div>
                    </form>

                    <div class="d-grid gap-2 mb-3">
                        <?php foreach ($messages as $m): ?>
                            <div class="p-3 rounded border<?= (int) $m['is_internal_note'] === 1 ? ' bg-warning-subtle border-warning' : '' ?>">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <strong><?= $this->esc((string) $m['sender_name']) ?><?= (int) $m['is_internal_note'] === 1 ? ' (Internal note — hidden)' : '' ?></strong>
                                    <span><?= $this->esc(substr((string) $m['created_at'], 0, 16)) ?> UTC</span>
                                </div>
                                <div style="white-space:pre-line;"><?= $this->esc((string) $m['body']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($attachments)): ?>
                        <div class="mb-3 small">
                            <strong>Attachments:</strong>
                            <?php foreach ($attachments as $att): ?>
                                <a class="ms-2" href="/support/attachment/<?= (int) $att['id'] ?>" target="_blank" rel="noopener"><?= $this->esc((string) $att['original_name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="/admin/support/thread" class="border-top pt-3">
                        <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                        <input type="hidden" name="thread_id" value="<?= (int) $activeThread['id'] ?>">
                        <input type="hidden" name="tab" value="<?= $this->esc($tab) ?>">
                        <textarea name="body" class="form-control form-control-sm mb-2" rows="3" required placeholder="Write a reply or internal note..."></textarea>
                        <div class="d-flex gap-2">
                            <button type="submit" name="op" value="reply" class="btn mp-btn-primary btn-sm">Send reply</button>
                            <button type="submit" name="op" value="internal_note" class="btn mp-btn-outline btn-sm">Save internal note</button>
                        </div>
                    </form>
                </div>

                <?php if (!empty($activeDispute)): ?>
                    <div class="card mp-card p-4">
                        <h3 class="h6 fw-semibold mb-3">Dispute decision &amp; refund</h3>
                        <form method="post" action="/admin/support/dispute" class="mb-3">
                            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                            <input type="hidden" name="dispute_id" value="<?= (int) $activeDispute['id'] ?>">
                            <div class="row g-2 mb-2">
                                <div class="col-md-5"><select name="outcome" class="form-select form-select-sm"><?php foreach (['dismissed','resolved_between_parties','refund_buyer','replacement_required','merchant_warned','merchant_restricted'] as $o): ?><option value="<?= $o ?>"><?= ucwords(str_replace('_', ' ', $o)) ?></option><?php endforeach; ?></select></div>
                                <div class="col-md-7"><input name="admin_note" type="text" class="form-control form-control-sm" placeholder="Decision / audit note"></div>
                            </div>
                            <button type="submit" name="op" value="resolve" class="btn mp-btn-outline btn-sm">Record decision</button>
                        </form>
                        <?php if (!empty($activeOrder) && in_array((string) ($activeOrder['payment_status'] ?? ''), ['paid', 'shipped', 'delivered'], true)): ?>
                            <form method="post" action="/admin/support/dispute" class="border-top pt-3 mb-3">
                                <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                                <input type="hidden" name="dispute_id" value="<?= (int) $activeDispute['id'] ?>">
                                <input type="hidden" name="op" value="refund">
                                <input type="hidden" name="expected_reference" value="<?= $this->esc((string) $activeOrder['reference']) ?>">
                                <div class="small mb-2">Refund order <strong><?= $this->esc((string) $activeOrder['reference']) ?></strong> (<?= $this->esc(format_naira((int) $activeOrder['total_kobo'])) ?>)</div>
                                <input name="admin_note" type="text" class="form-control form-control-sm mb-2" required placeholder="Reason note for audit log">
                                <div class="form-check small mb-2"><input class="form-check-input" type="checkbox" name="confirm_refund" value="1" id="conf-ref"><label class="form-check-label" for="conf-ref">I confirm issuing this refund.</label></div>
                                <button type="submit" class="btn btn-danger btn-sm">Issue Paystack / manual refund</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="/admin/support/dispute" class="border-top pt-3 d-flex flex-wrap gap-2">
                            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
                            <input type="hidden" name="dispute_id" value="<?= (int) $activeDispute['id'] ?>">
                            <input type="hidden" name="op" value="strike">
                            <select name="action_type" class="form-select form-select-sm" style="max-width:190px;"><option value="warning">Warn merchant</option><option value="hide_products">Hide products</option><option value="disable_payments">Disable payments</option><option value="suspend_store">Suspend store</option></select>
                            <input name="admin_note" type="text" class="form-control form-control-sm" style="max-width:220px;" placeholder="Strike reason">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Apply strike</button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="card mp-card p-5 text-center text-muted">Select a conversation to inspect, reply, or resolve.</div>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($tab === 'help'): ?>
    <div class="card mp-card p-4 mb-4">
        <h2 class="h6 fw-semibold mb-3">Create Help Centre article</h2>
        <form method="post" action="/admin/support/admin" class="row g-2">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <input type="hidden" name="section" value="help">
            <div class="col-md-5"><input name="title" class="form-control form-control-sm" placeholder="Article title" required></div>
            <div class="col-md-3"><input name="category" class="form-control form-control-sm" value="store_setup" required></div>
            <div class="col-md-4"><input name="summary" class="form-control form-control-sm" placeholder="One-line summary" required></div>
            <div class="col-12"><textarea name="body" class="form-control form-control-sm" rows="3" placeholder="Article body" required></textarea></div>
            <div class="col-12 d-flex justify-content-between align-items-center"><label class="small"><input type="checkbox" name="is_published" value="1" checked> Published</label><button type="submit" class="btn mp-btn-primary btn-sm">Save article</button></div>
        </form>
    </div>
    <div class="card mp-card p-3">
        <div class="table-responsive"><table class="table table-sm small mb-0"><thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Votes</th></tr></thead><tbody>
            <?php foreach ($helpArticles as $ha): ?><tr><td><?= $this->esc((string) $ha['title']) ?></td><td><?= $this->esc((string) $ha['category']) ?></td><td><?= (int) $ha['is_published'] === 1 ? 'Published' : 'Draft' ?></td><td><?= (int) $ha['helpful_yes'] ?> / <?= (int) $ha['helpful_no'] ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
<?php elseif ($tab === 'canned'): ?>
    <div class="card mp-card p-4 mb-4">
        <h2 class="h6 fw-semibold mb-3">Add admin canned reply</h2>
        <form method="post" action="/admin/support/admin" class="row g-2">
            <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
            <input type="hidden" name="section" value="canned">
            <div class="col-md-4"><input name="title" class="form-control form-control-sm" placeholder="Title" required></div>
            <div class="col-md-8"><input name="body" class="form-control form-control-sm" placeholder="Template ({{name}}, {{store}}, {{ref}}, {{order_ref}})" required></div>
            <div class="col-12"><button type="submit" class="btn mp-btn-primary btn-sm">Add reply</button></div>
        </form>
    </div>
    <div class="card mp-card p-3">
        <?php foreach ($cannedReplies as $cr): ?>
            <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                <div><strong><?= $this->esc((string) $cr['title']) ?></strong>: <?= $this->esc((string) $cr['body']) ?></div>
                <form method="post" action="/admin/support/admin"><input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>"><input type="hidden" name="section" value="canned"><input type="hidden" name="delete_id" value="<?= (int) $cr['id'] ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <form method="post" action="/admin/support/admin" class="card mp-card p-4" style="max-width:680px;">
        <input type="hidden" name="csrf_token" value="<?= $this->esc($csrfToken) ?>">
        <input type="hidden" name="section" value="settings">
        <h2 class="h6 fw-semibold mb-3">Support settings &amp; SLA policy</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label small">Support email</label><input name="support_email" class="form-control form-control-sm" value="<?= $this->esc((string) $supportCfg['support_email']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Support WhatsApp (234...)</label><input name="support_whatsapp" class="form-control form-control-sm" value="<?= $this->esc((string) $supportCfg['support_whatsapp']) ?>"></div>
            <div class="col-12"><label class="form-label small">Working hours (shown to merchants &amp; buyers)</label><input name="support_hours" class="form-control form-control-sm" value="<?= $this->esc((string) $supportCfg['support_hours']) ?>"></div>
            <div class="col-md-3"><label class="form-label small">First reply SLA (h)</label><input name="sla_first_response_hours" type="number" class="form-control form-control-sm" value="<?= (int) $supportCfg['sla_first_response_hours'] ?>"></div>
            <div class="col-md-3"><label class="form-label small">Resolution SLA (h)</label><input name="sla_resolution_hours" type="number" class="form-control form-control-sm" value="<?= (int) $supportCfg['sla_resolution_hours'] ?>"></div>
            <div class="col-md-3"><label class="form-label small">Escalate after (h)</label><input name="escalation_after_hours" type="number" class="form-control form-control-sm" value="<?= (int) $supportCfg['escalation_after_hours'] ?>"></div>
            <div class="col-md-3"><label class="form-label small">Dispute window (h)</label><input name="dispute_window_hours" type="number" class="form-control form-control-sm" value="<?= (int) $supportCfg['dispute_window_hours'] ?>"></div>
        </div>
        <button type="submit" class="btn mp-btn-primary btn-sm mt-3">Save settings</button>
    </form>
<?php endif; ?>
