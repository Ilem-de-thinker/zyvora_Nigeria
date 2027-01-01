<?php
declare(strict_types=1);
/**
 * Purpose: Multi-purpose storefront info view (wishlist, full basket, delivery & returns, FAQ, policies).
 */
$slug = (string) ($business['slug'] ?? '');
$mode = (string) ($infoPage ?? 'faq');
ob_start();
?>
<section class="sf-section">
  <div class="sf-container" style="max-width:<?= in_array($mode, ['wishlist', 'basket'], true) ? '1060px' : '820px' ?>;">
    <nav class="sf-crumbs"><a href="/<?= escape_html($slug) ?>">Home</a><span>/</span><span><?= escape_html((string) ($pageHeading ?? 'Info')) ?></span></nav>
    <h1 class="sf-h2" style="margin-bottom:20px;"><?= escape_html((string) ($pageHeading ?? 'Information')) ?></h1>

    <?php if ($mode === 'wishlist'): ?>
      <div id="sf-wish-page-grid" class="sf-grid"></div>
      <p id="sf-wish-empty" class="sf-muted" hidden>You have not saved any items yet.</p>
      <script>
      document.addEventListener('DOMContentLoaded', () => {
        const list = (window.SF && window.SF.getWish) ? window.SF.getWish() : [];
        const grid = document.getElementById('sf-wish-page-grid');
        const empty = document.getElementById('sf-wish-empty');
        if (!list.length) { empty.hidden = false; return; }
        list.forEach((it) => {
          const card = document.createElement('article'); card.className = 'sf-card';
          const a = document.createElement('a'); a.className = 'sf-card-media'; a.href = '/<?= escape_html($slug) ?>/product/' + encodeURIComponent(it.slug);
          const img = document.createElement('img'); img.src = it.image || ''; img.alt = it.name || ''; a.appendChild(img);
          const body = document.createElement('div'); body.className = 'sf-card-body';
          const t = document.createElement('a'); t.className = 'sf-card-title'; t.href = a.href; t.textContent = it.name;
          const p = document.createElement('div'); p.className = 'sf-price sf-num'; p.textContent = window.SF.money(it.price_kobo);
          const btn = document.createElement('button'); btn.className = 'sf-btn sf-btn-primary sf-btn-sm sf-btn-block'; btn.textContent = 'Add to basket';
          btn.onclick = () => window.SF.addToCart({ ...it, qty: 1 });
          body.append(t, p, btn); card.append(a, body); grid.appendChild(card);
        });
      });
      </script>
    <?php elseif ($mode === 'basket'): ?>
      <div class="sf-box">
        <div id="sf-cart-items-page"></div>
        <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:20px;">
          <a href="/<?= escape_html($slug) ?>/products" class="sf-btn sf-btn-soft">Continue shopping</a>
          <a href="/<?= escape_html($slug) ?>/checkout" class="sf-btn sf-btn-primary">Proceed to checkout</a>
        </div>
      </div>
      <script>
      document.addEventListener('DOMContentLoaded', () => {
        const src = document.getElementById('sf-cart-items');
        const dst = document.getElementById('sf-cart-items-page');
        if (src && dst) dst.innerHTML = src.innerHTML;
      });
      </script>
    <?php elseif ($mode === 'delivery-returns'): ?>
      <?php
      $delText = trim((string) ($business['delivery_note'] ?? ''));
      $retText = trim((string) (($business['returns_policy_text'] ?? '') !== '' ? $business['returns_policy_text'] : ($business['refund_note'] ?? '')));
      ?>
      <div class="sf-box" style="display:grid;gap:14px;line-height:1.7;">
        <?php if ($delText !== ''): ?>
          <div><strong>Dispatch &amp; delivery</strong><p class="sf-muted"><?= escape_html($delText) ?></p></div>
        <?php endif; ?>
        <?php if ($retText !== ''): ?>
          <div><strong>Returns &amp; exchanges</strong><p class="sf-muted"><?= escape_html($retText) ?></p></div>
        <?php endif; ?>
        <?php if ($delText === '' && $retText === ''): ?>
          <p class="sf-muted" style="margin:0;">No delivery or returns policy has been published yet.</p>
          <?= editor_prompt_html('Add your delivery and returns policies in Dashboard → Delivery & Content.', !empty($isPreview)) ?>
        <?php endif; ?>
      </div>
    <?php elseif ($mode === 'policies'): ?>
      <?php $rawCurrency = $business['currency_symbol'] ?? '₦'; $currencySym = trim((string) $rawCurrency) !== '' ? (string) $rawCurrency : '₦'; ?>
      <div class="sf-box" style="display:grid;gap:14px;line-height:1.7;">
        <div><strong>Privacy &amp; order handling</strong><p class="sf-muted">Your contact and delivery details are used to fulfil your order.</p></div>
        <div><strong>Pricing &amp; currency</strong><p class="sf-muted">Prices are displayed in <?= escape_html($currencySym) ?>. Totals and discounts are verified at checkout.</p></div>
        <?php if (trim((string) ($business['refund_note'] ?? '')) !== ''): ?>
          <div><strong>Refunds</strong><p class="sf-muted"><?= escape_html((string) $business['refund_note']) ?></p></div>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div>
        <?php
        $faqs = json_decode((string) ($business['faqs_json'] ?? '[]'), true);
        if (!is_array($faqs)) {
            $faqs = [];
        }
        $faqs = array_values(array_filter($faqs, static fn ($fq) => is_array($fq) && trim((string) ($fq['q'] ?? '')) !== ''));
        if ($faqs === []): ?>
          <p class="sf-muted">No FAQs have been published yet.</p>
          <?= editor_prompt_html('Add your FAQs in Dashboard → Content.', !empty($isPreview)) ?>
        <?php else:
          foreach ($faqs as $fq): ?>
            <div class="sf-accordion-item">
              <button type="button" class="sf-accordion-btn"><span><?= escape_html((string) ($fq['q'] ?? '')) ?></span><span>+</span></button>
              <div class="sf-accordion-body"><?= escape_html((string) ($fq['a'] ?? '')) ?></div>
            </div>
          <?php endforeach;
        endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php
$content = (string) ob_get_clean();
require dirname(__FILE__) . '/layout.php';
