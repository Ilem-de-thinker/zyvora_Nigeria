<?php
declare(strict_types=1);
/**
 * Purpose: Stepped one-page checkout with contact, delivery/pickup, gift wrap/note/other recipient, discount code & server-priced summary.
 */
$slug = (string) ($business['slug'] ?? '');
$csrf = $_SESSION['csrf_token'] ?? '';
$err = trim((string) ($_GET['error'] ?? ''));
$delOpts = get_delivery_options($business);
$areas = is_array($delOpts['areas'] ?? null) ? $delOpts['areas'] : [];
$defaultFee = (int) ($delOpts['flat_fee_kobo'] ?? 0);
$giftFee = (int) ($business['gift_wrap_fee_kobo'] ?? 0);
$freeThresh = (int) ($business['free_delivery_threshold_kobo'] ?? 0);
$waNum = preg_replace('/\D+/', '', (string) ($business['whatsapp_number'] ?? '')) ?? '';
$extraScripts = '<script src="/assets/js/storefront_checkout.js" defer></script>';
ob_start();
?>
<section class="sf-section-tight">
  <div class="sf-container">
    <h1 class="sf-h2" style="margin-bottom:20px;">Checkout</h1>
    <?php if ($err !== ''): ?>
      <div class="sf-box" style="border-color:#9f1239;color:#9f1239;margin-bottom:18px;font-weight:600;"><?= escape_html($err) ?></div>
    <?php endif; ?>

    <form id="sf-checkout-form" method="post" action="/<?= escape_html($slug) ?>/checkout" data-default-delivery-kobo="<?= $defaultFee ?>" data-gift-fee-kobo="<?= $giftFee ?>" data-free-threshold-kobo="<?= $freeThresh ?>">
      <input type="hidden" name="csrf_token" value="<?= escape_html($csrf) ?>">
      <input type="hidden" id="sf-items-json" name="items_json" value="[]">

      <div class="sf-checkout-grid">
        <div style="display:grid;gap:18px;">
          <div class="sf-box">
            <div class="sf-step-head"><span class="sf-step-num">1</span><h3 style="font-size:1.3rem;">Contact details</h3></div>
            <div style="display:grid;gap:12px;">
              <label>Full name<input type="text" name="buyer_name" class="sf-input" required></label>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <label>Phone number<input type="tel" name="buyer_phone" class="sf-input" placeholder="080..." required></label>
                <label>Email address<input type="email" name="buyer_email" class="sf-input" required></label>
              </div>
            </div>
          </div>

          <div class="sf-box">
            <div class="sf-step-head"><span class="sf-step-num">2</span><h3 style="font-size:1.3rem;">Delivery or pickup</h3></div>
            <div style="display:flex;gap:14px;margin-bottom:14px;">
              <label style="display:flex;align-items:center;gap:8px;font-weight:600;"><input type="radio" name="delivery_method" value="delivery" checked> Doorstep delivery</label>
              <label style="display:flex;align-items:center;gap:8px;font-weight:600;"><input type="radio" name="delivery_method" value="pickup"> In-store pickup</label>
            </div>
            <?php if ($areas !== []): ?>
              <label style="display:block;margin-bottom:12px;">Delivery zone
                <select id="sf-delivery-area" name="delivery_area" class="sf-select">
                  <?php foreach ($areas as $a): ?>
                    <option value="<?= escape_html((string) ($a['name'] ?? '')) ?>" data-fee-kobo="<?= (int) ($a['fee_kobo'] ?? 0) ?>"><?= escape_html((string) ($a['name'] ?? '')) ?> — <?= escape_html(format_naira((int) ($a['fee_kobo'] ?? 0))) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            <?php endif; ?>
            <div style="display:grid;gap:12px;">
              <label>Street address<input type="text" name="delivery_address" class="sf-input"></label>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <label>City<input type="text" name="delivery_city" class="sf-input"></label>
                <label>State<input type="text" name="delivery_state" class="sf-input"></label>
              </div>
              <label>Delivery note (optional)<input type="text" name="delivery_note" class="sf-input" placeholder="Landmark or gate instructions"></label>
            </div>
          </div>

          <div class="sf-box">
            <div class="sf-step-head"><span class="sf-step-num">3</span><h3 style="font-size:1.3rem;">Gift options (optional)</h3></div>
            <label style="display:flex;align-items:center;gap:8px;font-weight:600;">
              <input type="checkbox" id="sf-is-gift" name="is_gift" value="1"> Make this order a gift <?= $giftFee > 0 ? '(+' . escape_html(format_naira($giftFee)) . ')' : '(Complimentary wrap)' ?>
            </label>
            <div id="sf-gift-fields" hidden style="display:grid;gap:12px;margin-top:14px;">
              <label>Handwritten note<textarea name="gift_note" class="sf-textarea" placeholder="Write your message..."></textarea></label>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <label>Recipient name<input type="text" name="gift_recipient_name" class="sf-input"></label>
                <label>Recipient phone<input type="tel" name="gift_recipient_phone" class="sf-input"></label>
              </div>
              <label>Send directly to another address (optional)<input type="text" name="gift_recipient_address" class="sf-input"></label>
            </div>
          </div>
        </div>

        <aside class="sf-box" style="position:sticky;top:96px;">
          <h3 style="font-size:1.3rem;margin-bottom:12px;">Order summary</h3>
          <div id="sf-co-items" style="margin-bottom:14px;"></div>

          <div style="display:flex;gap:8px;margin-bottom:6px;">
            <input type="text" id="sf-discount-code" name="discount_code" class="sf-input" placeholder="Discount code" style="text-transform:uppercase;">
            <button type="button" id="sf-apply-code" class="sf-btn sf-btn-soft">Apply</button>
          </div>
          <div id="sf-code-msg" style="font-size:12.5px;margin-bottom:12px;"></div>

          <div style="display:grid;gap:8px;font-size:14px;border-top:1px solid var(--sf-border);padding-top:12px;">
            <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><span id="sf-co-subtotal" class="sf-num">₦0</span></div>
            <div id="sf-co-discount-row" hidden style="display:flex;justify-content:space-between;color:#1d6f42;"><span>Discount</span><span id="sf-co-discount" class="sf-num">−₦0</span></div>
            <div style="display:flex;justify-content:space-between;"><span>Delivery</span><span id="sf-co-delivery" class="sf-num">₦0</span></div>
            <div id="sf-co-gift-row" hidden style="display:flex;justify-content:space-between;"><span>Gift wrap</span><span id="sf-co-gift" class="sf-num">₦0</span></div>
            <div style="display:flex;justify-content:space-between;font-weight:700;font-size:17px;border-top:1px solid var(--sf-border);padding-top:10px;"><span>Total</span><span id="sf-co-total" class="sf-num">₦0</span></div>
          </div>

          <button type="submit" id="sf-co-submit" class="sf-btn sf-btn-primary sf-btn-lg sf-btn-block" style="margin-top:16px;">Pay securely</button>
          <?php if ($waNum !== ''): ?>
            <a href="https://wa.me/<?= escape_html($waNum) ?>" target="_blank" rel="noopener" class="sf-btn sf-btn-soft sf-btn-block" style="margin-top:8px;">Complete order on WhatsApp</a>
          <?php endif; ?>
          <p style="font-size:12px;color:var(--sf-muted);text-align:center;margin:10px 0 0;">Covered by <a href="/buyer-protection" style="text-decoration:underline;">Zyvora NG Buyer Protection</a>.</p>
        </aside>
      </div>
    </form>
  </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__FILE__) . '/layout.php';
