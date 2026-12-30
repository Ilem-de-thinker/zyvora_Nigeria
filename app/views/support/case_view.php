<?php
declare(strict_types=1);

/**
 * Purpose: Random-token buyer/reporter conversation & dispute timeline view for GET /support/case/{token}.
 * Inputs: $thread, $messages, $attachments, $dispute, $events, $order, $supportCfg, $csrfToken.
 * Outputs: Escaped plain-text message timeline, evidence links, reply form with JPG/PNG/PDF upload, and WhatsApp link.
 * Security notes: Zero internal admin notes; escapes every message verbatim via $this->esc().
 */

$this->layout('layouts/platform', [
    'appName' => $appName ?? 'Zyvora NG',
    'pageTitle' => $pageTitle ?? 'Support case',
    'baseDomain' => $baseDomain ?? '',
    'brand' => $brand ?? [],
    'csrfToken' => $csrfToken ?? '',
    'flashes' => $flashes ?? [],
]);
$token = (string) $thread['access_token'];
$attByMsg = [];
foreach (($attachments ?? []) as $att) {
    $attByMsg[(int) ($att['message_id'] ?? 0)][] = $att;
}
$waLink = '';
if (!empty($thread['business_whatsapp']) && (string) $thread['channel'] === 'customer_merchant') {
    $waLink = make_whatsapp_link((string) $thread['business_whatsapp'], 'Hello, following up on support ref ' . (string) $thread['reference'] . '.');
}
?>
<section class="container mp-section" style="max-width:860px;">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <p class="mp-eyebrow mb-1"><?= $this->esc(strtoupper(str_replace('_', ' ', (string) $thread['channel']))) ?> &middot; <?= $this->esc((string) $thread['reference']) ?></p>
            <h1 class="h3 mb-1" style="font-family:var(--mp-font-display);"><?= $this->esc((string) $thread['subject']) ?></h1>
            <p class="small text-muted mb-0">
                Status: <strong class="text-dark"><?= $this->esc(ucwords(str_replace('_', ' ', (string) $thread['status']))) ?></strong>
                <?php if (!empty($thread['business_name'])): ?> &middot; Store: <?= $this->esc((string) $thread['business_name']) ?><?php endif; ?>
            </p>
        </div>
        <?php if ($waLink !== ''): ?>
            <a href="<?= $this->esc($waLink) ?>" target="_blank" rel="noopener" class="btn mp-btn-outline btn-sm"><i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Chat on WhatsApp</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($dispute)): ?>
        <div class="card mp-card p-3 mb-4">
            <div class="d-flex flex-wrap justify-content-between gap-2 small">
                <span><strong>Dispute status:</strong> <?= $this->esc(ucwords(str_replace('_', ' ', (string) $dispute['status']))) ?></span>
                <?php if (!empty($dispute['outcome'])): ?><span><strong>Outcome:</strong> <?= $this->esc(ucwords(str_replace('_', ' ', (string) $dispute['outcome']))) ?></span><?php endif; ?>
                <?php if (!empty($dispute['merchant_deadline_at']) && empty($dispute['outcome'])): ?><span><strong>Seller response due:</strong> <?= $this->esc(substr((string) $dispute['merchant_deadline_at'], 0, 16)) ?> UTC</span><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($order)): ?>
        <div class="card mp-card p-3 mb-4 small d-flex flex-wrap justify-content-between gap-2">
            <span><strong>Order:</strong> <?= $this->esc((string) $order['reference']) ?></span>
            <span><strong>Total:</strong> <?= $this->esc(format_naira((int) $order['total_kobo'])) ?></span>
            <span><strong>Payment:</strong> <?= $this->esc(ucfirst((string) $order['payment_status'])) ?></span>
            <span><strong>Fulfillment:</strong> <?= $this->esc(ucfirst((string) $order['status'])) ?></span>
        </div>
    <?php endif; ?>

    <div class="d-grid gap-3 mb-4">
        <?php foreach (($messages ?? []) as $msg): ?>
            <div class="card mp-card p-3">
                <div class="d-flex justify-content-between align-items-center mb-2 small text-muted">
                    <strong><?= $this->esc((string) $msg['sender_name']) ?> (<?= $this->esc(ucfirst((string) $msg['sender_role'])) ?>)</strong>
                    <span><?= $this->esc(substr((string) $msg['created_at'], 0, 16)) ?> UTC</span>
                </div>
                <div style="white-space:pre-line;"><?= $this->esc((string) $msg['body']) ?></div>
                <?php if (!empty($attByMsg[(int) $msg['id']])): ?>
                    <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-2">
                        <?php foreach ($attByMsg[(int) $msg['id']] as $att): ?>
                            <a class="small text-decoration-none" href="/support/attachment/<?= (int) $att['id'] ?>?token=<?= $this->esc($token) ?>" target="_blank" rel="noopener">
                                <i class="bi bi-paperclip me-1" aria-hidden="true"></i><?= $this->esc((string) $att['original_name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <form method="post" action="/support/case/<?= $this->esc($token) ?>/reply" enctype="multipart/form-data" class="card mp-card p-4">
        <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? '')) ?>">
        <h2 class="h6 fw-semibold mb-2">Add a reply</h2>
        <div class="mb-3">
            <textarea name="body" class="form-control" rows="4" required placeholder="Write your message here..."></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label small" for="case-att">Optional attachment (JPG, PNG, or PDF, max 5 MB)</label>
            <input id="case-att" name="attachment" type="file" class="form-control form-control-sm" accept="image/jpeg,image/png,application/pdf">
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="small text-muted">Support hours: <?= $this->esc((string) ($supportCfg['support_hours'] ?? '')) ?></span>
            <button type="submit" class="btn mp-btn-primary btn-sm">Send reply</button>
        </div>
    </form>
</section>
