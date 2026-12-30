/**
 * Purpose: Checkout basket hydration, delivery/pickup fee preview, gift wrap toggle, and server discount validation.
 */
(() => {
  'use strict';
  const form = document.getElementById('sf-checkout-form');
  if (!form || !window.SF) return;
  const { getCart, money, cfg } = window.SF;
  const items = getCart();
  const itemsInput = document.getElementById('sf-items-json');
  const summaryList = document.getElementById('sf-co-items');
  const subEl = document.getElementById('sf-co-subtotal');
  const delEl = document.getElementById('sf-co-delivery');
  const discRow = document.getElementById('sf-co-discount-row');
  const discEl = document.getElementById('sf-co-discount');
  const giftRow = document.getElementById('sf-co-gift-row');
  const giftEl = document.getElementById('sf-co-gift');
  const totEl = document.getElementById('sf-co-total');
  const giftCheck = document.getElementById('sf-is-gift');
  const giftFields = document.getElementById('sf-gift-fields');
  const giftFeeKobo = Number(form.dataset.giftFeeKobo || 0);
  const freeThreshKobo = Number(form.dataset.freeThresholdKobo || 0);
  const submitBtn = document.getElementById('sf-co-submit');

  let discountKobo = 0;
  let deliveryKobo = Number(form.dataset.defaultDeliveryKobo || 0);
  const subtotalKobo = items.reduce((s, it) => s + (Number(it.price_kobo) || 0) * (Number(it.qty) || 1), 0);

  if (itemsInput) itemsInput.value = JSON.stringify(items);
  if (submitBtn && !items.length) submitBtn.disabled = true;

  if (summaryList) {
    summaryList.textContent = '';
    if (!items.length) {
      const p = document.createElement('p'); p.className = 'sf-muted'; p.textContent = 'Your basket is empty.';
      summaryList.appendChild(p);
    } else {
      items.forEach((it) => {
        const r = document.createElement('div');
        r.style.cssText = 'display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--sf-border);font-size:13.5px;';
        const l = document.createElement('div');
        l.textContent = it.name + (it.variant ? ' (' + it.variant + ')' : '') + ' × ' + it.qty;
        const p = document.createElement('div'); p.className = 'sf-num'; p.style.fontWeight = '600';
        p.textContent = money(it.price_kobo * it.qty);
        r.append(l, p);
        summaryList.appendChild(r);
      });
    }
  }

  function recalc() {
    const methodEl = form.querySelector('input[name="delivery_method"]:checked');
    const isPickup = methodEl && methodEl.value === 'pickup';
    const areaSel = document.getElementById('sf-delivery-area');
    let fee = 0;
    if (!isPickup) {
      if (areaSel && areaSel.selectedOptions[0] && areaSel.selectedOptions[0].dataset.feeKobo) {
        fee = Number(areaSel.selectedOptions[0].dataset.feeKobo) || 0;
      } else {
        fee = deliveryKobo;
      }
      if (freeThreshKobo > 0 && subtotalKobo >= freeThreshKobo) fee = 0;
    }
    const isGift = giftCheck && giftCheck.checked;
    const gFee = isGift ? giftFeeKobo : 0;
    if (giftFields) giftFields.hidden = !isGift;
    if (giftRow) giftRow.hidden = !isGift || gFee <= 0;
    if (giftEl) giftEl.textContent = money(gFee);
    if (discRow) discRow.hidden = discountKobo <= 0;
    if (discEl) discEl.textContent = '−' + money(discountKobo);
    if (subEl) subEl.textContent = money(subtotalKobo);
    if (delEl) delEl.textContent = fee > 0 ? money(fee) : 'Free';
    if (totEl) totEl.textContent = money(Math.max(0, subtotalKobo - discountKobo + fee + gFee));
  }

  form.querySelectorAll('input[name="delivery_method"], #sf-delivery-area, #sf-is-gift').forEach((n) => n.addEventListener('change', recalc));
  const codeBtn = document.getElementById('sf-apply-code');
  const codeInput = document.getElementById('sf-discount-code');
  const codeMsg = document.getElementById('sf-code-msg');
  if (codeBtn && codeInput) {
    codeBtn.addEventListener('click', async () => {
      const code = codeInput.value.trim();
      if (!code) return;
      try {
        const fd = new FormData();
        fd.append('csrf_token', cfg.csrf || '');
        fd.append('code', code);
        fd.append('subtotal_kobo', String(subtotalKobo));
        const res = await fetch('/' + encodeURIComponent(cfg.slug) + '/discount/check', { method: 'POST', body: fd });
        const d = await res.json();
        if (d && d.ok) {
          discountKobo = Number(d.discount_kobo || 0);
          if (codeMsg) { codeMsg.textContent = 'Code applied: saving ' + money(discountKobo); codeMsg.style.color = '#1d6f42'; }
        } else {
          discountKobo = 0;
          if (codeMsg) { codeMsg.textContent = (d && d.error) || 'Invalid code.'; codeMsg.style.color = '#9f1239'; }
        }
        recalc();
      } catch {}
    });
  }
  recalc();
})();
