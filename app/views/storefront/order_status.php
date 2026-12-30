<?php
declare(strict_types=1);

/**
 * Purpose: Luxury isolated buyer order status & receipt page view reached by random status_token.
 * Inputs: $business, $theme, $categories, $activePage, $seoTitle, $order, $items, $paymentFlag.
 * Outputs: Payment confirmation/failure banner, itemized receipt, status progression, and WhatsApp contact button.
 * Security notes: All text escaped via $this->esc(); reached strictly by unguessable status_token.
 * Uses: storefront/layout, format_naira, make_whatsapp_link, storefront_checkout.js.
 */

$this->layout('storefront/layout', get_defined_vars());
$slug = (string) ($business['slug'] ?? '');
$storeName = (string) ($business['name'] ?? 'Store');
$orderNum = (string) ($order['order_number'] ?? '');
$status = (string) ($order['status'] ?? 'pending');
$waLink = make_whatsapp_link(
    (string) ($business['whatsapp_number'] ?? ''),
    'Hello ' . $storeName . ', I am checking on order ' . $orderNum . '.'
);
$isPaidSuccess = $paymentFlag === 'success' && in_array($status, ['paid', 'shipped', 'delivered'], true);
$steps = ['pending', 'paid', 'shipped', 'delivered'];
$currentIdx = array_search($status, $steps, true);
?>
<section class="sf-section" <?= $isPaidSuccess ? 'data-sf-clear-basket="1"' : '' ?>>
    <div class="sf-container" style="max-width:760px;">
        <?php if ($isPaidSuccess): ?>
            <div class="sf-alert sf-alert-success">
                <strong>Payment confirmed.</strong> Thank you for your order — a receipt has been sent to your email.
            </div>
        <?php elseif ($paymentFlag === 'failed'): ?>
            <div class="sf-alert sf-alert-error">
                <strong>Payment was not completed.</strong> No charge was confirmed. You can retry checkout or message us on WhatsApp.
            </div>
        <?php elseif ($status === 'pending'): ?>
            <div class="sf-alert">
                <strong>Awaiting payment confirmation.</strong> If you just paid, refresh this page in a moment.
            </div>
        <?php endif; ?>

        <div class="sf-co-card" style="padding:2rem;">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;align-items:flex-end;">
                <div>
                    <p class="sf-eyebrow" style="margin-bottom:0.35rem;">Order receipt</p>
                    <h1 class="sf-h2 sf-num" style="margin:0;"><?= $this->esc($orderNum) ?></h1>
                </div>
                <span class="sf-kicker" style="color:var(--sf-brand);"><?= $this->esc(ucfirst($status)) ?></span>
            </div>

            <?php if ($currentIdx !== false): ?>
                <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:0.5rem;">
                    <?php foreach ($steps as $idx => $stepName): ?>
                        <div style="text-align:center;font-size:0.78rem;padding:0.55rem 0.25rem;border-radius:var(--sf-radius-eff);border:1px solid var(--sf-border);<?= $idx <= $currentIdx ? 'background:var(--sf-brand);color:var(--sf-brand-ink);border-color:var(--sf-brand);font-weight:600;' : 'color:var(--sf-muted);' ?>">
                            <?= $this->esc(ucfirst($stepName)) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="border-top:1px solid var(--sf-border);padding-top:0.85rem;">
                <?php foreach ($items as $item): ?>
                    <div class="sf-co-line">
                        <span>
                            <?= (int) $item['quantity'] ?> &times; <?= $this->esc((string) $item['product_name']) ?>
                            <?php if (!empty($item['variant_text'])): ?>
                                <span style="color:var(--sf-muted);">(<?= $this->esc((string) $item['variant_text']) ?>)</span>
                            <?php endif; ?>
                        </span>
                        <span class="sf-num" style="font-weight:600;"><?= $this->esc(format_naira((int) $item['line_total_kobo'])) ?></span>
                    </div>
                <?php endforeach; ?>
                <div style="display:flex;justify-content:space-between;font-weight:700;font-size:1.08rem;padding-top:0.9rem;">
                    <span>Total paid</span>
                    <span class="sf-num"><?= $this->esc(format_naira((int) $order['total_kobo'])) ?></span>
                </div>
            </div>

            <div style="font-size:0.88rem;color:var(--sf-muted);">
                <div><strong style="color:var(--sf-ink);">Recipient:</strong> <?= $this->esc((string) $order['buyer_name']) ?></div>
                <?php if (!empty($order['delivery_address'])): ?>
                    <div><?= $this->esc((string) $order['delivery_address']) ?>, <?= $this->esc((string) $order['delivery_city']) ?>, <?= $this->esc((string) $order['delivery_state']) ?></div>
                <?php endif; ?>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:0.7rem;">
                <?php if ($waLink !== ''): ?>
                    <a href="<?= $this->esc($waLink) ?>" target="_blank" rel="noopener" class="sf-btn sf-btn-brand"><i class="bi bi-whatsapp" aria-hidden="true"></i>Chat on WhatsApp with <?= $this->esc($storeName) ?></a>
                <?php endif; ?>
                <a href="/<?= $this->esc($slug) ?>/products" class="sf-btn">Back to store</a>
            </div>
        </div>

        <div class="sf-co-card" style="padding:1.5rem;margin-top:1.25rem;">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;align-items:center;margin-bottom:0.85rem;">
                <h2 class="sf-h3" style="margin:0;font-size:1.15rem;">Need help with this order?</h2>
                <a href="/buyer-protection" style="font-size:0.82rem;text-decoration:underline;color:var(--sf-muted);">Buyer protection</a>
            </div>
            <form method="post" action="/<?= $this->esc($slug) ?>/order/<?= $this->esc((string) ($order['status_token'] ?? '')) ?>/support" enctype="multipart/form-data" style="display:grid;gap:0.75rem;">
                <input type="hidden" name="csrf_token" value="<?= $this->esc((string) ($csrfToken ?? generate_csrf_token())) ?>">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.7rem;">
                    <label style="font-size:0.84rem;">Action
                        <select name="mode" class="sf-select">
                            <option value="support">Message the store</option>
                            <option value="escalate">Escalate to Zyvora NG</option>
                        </select>
                    </label>
                    <label style="font-size:0.84rem;">Issue type
                        <select name="issue_type" class="sf-select">
                            <option value="where_is_order">Where is my order?</option>
                            <option value="wrong_or_damaged">Wrong or damaged item</option>
                            <option value="non_delivery">Order not delivered</option>
                            <option value="change_or_cancel">Change or cancel</option>
                            <option value="refund_request">Refund request</option>
                            <option value="payment_problem">Payment problem</option>
                            <option value="suspected_scam">Suspected scam</option>
                            <option value="other">Other</option>
                        </select>
                    </label>
                </div>
                <label style="font-size:0.84rem;">Message
                    <textarea name="message" class="sf-textarea" rows="3" required minlength="10" placeholder="Tell us what happened so we can help quickly..."></textarea>
                </label>
                <label style="font-size:0.84rem;">Optional photo or PDF evidence (max 5 MB)
                    <input type="file" name="evidence" class="sf-input" accept="image/jpeg,image/png,application/pdf">
                </label>
                <div>
                    <button type="submit" class="sf-btn sf-btn-brand sf-btn-sm">Send message</button>
                </div>
            </form>
        </div>

        <p style="font-size:0.78rem;color:var(--sf-muted);margin-top:0.9rem;">Bookmark this private link to check your order progress anytime.</p>
    </div>
</section>
<script src="/assets/js/storefront_checkout.js"></script>
