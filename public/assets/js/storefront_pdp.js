/**
 * Purpose: PDP gallery switching, lightbox zoom, variant option matrix, Quick View modal, and review/Q&A/alert AJAX.
 */
(() => {
  'use strict';
  const SF = window.SF || {};
  const cfg = window.SF_CONFIG || { slug: '' };

  // Gallery thumbnails + lightbox
  const mainImg = document.getElementById('sf-pdp-main-img');
  const thumbs = Array.from(document.querySelectorAll('.sf-pdp-thumb'));
  thumbs.forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!mainImg) return;
      mainImg.src = btn.dataset.imgSrc || mainImg.src;
      thumbs.forEach((t) => t.classList.remove('is-active'));
      btn.classList.add('is-active');
    });
  });

  const mainWrap = document.getElementById('sf-pdp-main');
  const lightbox = document.getElementById('sf-lightbox');
  const lbImg = document.getElementById('sf-lightbox-img');
  if (mainWrap && lightbox && lbImg && mainImg) {
    mainWrap.addEventListener('click', () => {
      lbImg.src = mainImg.src;
      lightbox.classList.add('is-open');
      const bd = document.getElementById('sf-backdrop');
      if (bd) bd.classList.add('is-open');
    });
  }

  // Variant selection & price/stock/image updates
  const pdpDataEl = document.getElementById('sf-pdp-data');
  if (pdpDataEl) {
    let pdp = {};
    try { pdp = JSON.parse(pdpDataEl.textContent || '{}'); } catch {}
    if (pdp.id && SF.trackRecent) {
      SF.trackRecent({ id: pdp.id, name: pdp.name, slug: pdp.slug, price_kobo: pdp.base_price_kobo, image: pdp.image });
    }
    const priceEl = document.getElementById('sf-pdp-price');
    const stockEl = document.getElementById('sf-pdp-stock');
    const addBtn = document.getElementById('sf-pdp-add');
    const buyBtn = document.getElementById('sf-pdp-buy');
    const stickyAdd = document.getElementById('sf-sticky-add');
    const qtyInput = document.getElementById('sf-pdp-qty');
    const notifyBox = document.getElementById('sf-notify-box');
    const selectedOpts = {};
    let activeVariant = (pdp.variants && pdp.variants[0]) || null;

    const applyVariant = (v) => {
      activeVariant = v;
      const unitKobo = v ? Math.max(0, Number(pdp.base_price_kobo || 0) + Number(v.price_delta_kobo || 0)) : Number(pdp.base_price_kobo || 0);
      if (priceEl && SF.money) priceEl.textContent = SF.money(unitKobo);
      const out = v ? (v.stock_qty !== null && Number(v.stock_qty) <= 0) : (!pdp.is_available);
      if (stockEl) {
        if (out) stockEl.textContent = 'Out of stock';
        else if (v && v.stock_qty !== null && Number(v.stock_qty) <= 5) stockEl.textContent = 'Only ' + v.stock_qty + ' left';
        else stockEl.textContent = 'In stock — ready to dispatch';
      }
      if (addBtn) addBtn.disabled = out;
      if (buyBtn) buyBtn.disabled = out;
      if (stickyAdd) stickyAdd.disabled = out;
      if (notifyBox) notifyBox.hidden = !out;
      if (v && v.image_path && mainImg) mainImg.src = v.image_path;
      const waLink = document.getElementById('sf-pdp-wa');
      if (waLink && pdp.wa_base) {
        const label = v ? ' (' + v.name + ')' : '';
        waLink.href = pdp.wa_base + encodeURIComponent('Hello, I want to order: ' + pdp.name + label);
      }
    };

    document.querySelectorAll('[data-opt-group]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const grp = btn.dataset.optGroup;
        const val = btn.dataset.optVal;
        selectedOpts[grp] = val;
        document.querySelectorAll(`[data-opt-group="${CSS.escape(grp)}"]`).forEach((b) => b.classList.toggle('is-active', b === btn));
        if (btn.dataset.optImg && mainImg) mainImg.src = btn.dataset.optImg;
        const match = (pdp.variants || []).find((v) => {
          const vals = Object.values(selectedOpts);
          return vals.every((ov) => String(v.name || '').toLowerCase().includes(String(ov).toLowerCase()));
        });
        if (match) applyVariant(match);
      });
    });

    document.querySelectorAll('[data-variant-btn]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('[data-variant-btn]').forEach((b) => b.classList.toggle('is-active', b === btn));
        const vid = Number(btn.dataset.variantBtn);
        const found = (pdp.variants || []).find((v) => Number(v.id) === vid);
        if (found) applyVariant(found);
      });
    });

    document.querySelectorAll('[data-qty-step]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (!qtyInput) return;
        const next = Math.max(1, Math.min(99, (Number(qtyInput.value) || 1) + Number(btn.dataset.qtyStep || 1)));
        qtyInput.value = String(next);
      });
    });

    const addCurrent = (goCheckout) => {
      if (!SF.addToCart) return;
      const v = activeVariant;
      const unitKobo = v ? Math.max(0, Number(pdp.base_price_kobo || 0) + Number(v.price_delta_kobo || 0)) : Number(pdp.base_price_kobo || 0);
      SF.addToCart({
        id: pdp.id,
        name: pdp.name,
        slug: pdp.slug,
        price_kobo: unitKobo,
        image: (v && v.image_path) || (mainImg && mainImg.src) || pdp.image,
        variant_id: v ? v.id : 0,
        variant: v ? v.name : Object.values(selectedOpts).join(' / '),
        qty: qtyInput ? Number(qtyInput.value) || 1 : 1,
      });
      if (goCheckout) location.href = '/' + encodeURIComponent(cfg.slug) + '/checkout';
    };
    if (addBtn) addBtn.addEventListener('click', () => addCurrent(false));
    if (buyBtn) buyBtn.addEventListener('click', () => addCurrent(true));
    if (stickyAdd) stickyAdd.addEventListener('click', () => addCurrent(false));
    if (activeVariant) applyVariant(activeVariant);
  }

  // Quick View modal
  const qvModal = document.getElementById('sf-qv-modal');
  const qvBody = document.getElementById('sf-qv-body');
  document.addEventListener('click', async (e) => {
    const qvBtn = e.target.closest('[data-quick-view]');
    if (!qvBtn || !qvModal || !qvBody) return;
    e.preventDefault();
    const pSlug = qvBtn.dataset.quickView;
    qvBody.textContent = 'Loading…';
    qvModal.classList.add('is-open');
    const bd = document.getElementById('sf-backdrop');
    if (bd) bd.classList.add('is-open');
    try {
      const res = await fetch('/' + encodeURIComponent(cfg.slug) + '/quick-view/' + encodeURIComponent(pSlug));
      if (!res.ok) throw new Error();
      const raw = await res.json();
      const d = raw.product || raw;
      qvBody.textContent = '';
      const wrap = document.createElement('div');
      wrap.className = 'sf-split';
      const imgBox = document.createElement('div');
      imgBox.className = 'sf-split-media';
      imgBox.style.aspectRatio = '1/1';
      const img = document.createElement('img');
      img.src = d.image || (raw.images && raw.images[0] && raw.images[0].image_path) || ''; img.alt = d.name || '';
      imgBox.appendChild(img);
      const info = document.createElement('div');
      const h = document.createElement('h3'); h.style.fontSize = '1.6rem'; h.textContent = d.name || '';
      const pr = document.createElement('div'); pr.className = 'sf-pdp-price sf-num'; pr.style.margin = '10px 0';
      pr.textContent = d.price_text || (SF.money ? SF.money(d.price_kobo) : '');
      const desc = document.createElement('p'); desc.className = 'sf-muted'; desc.textContent = (d.short_description || d.description || '').slice(0, 220);
      const acts = document.createElement('div'); acts.style.cssText = 'display:flex;flex-wrap:wrap;gap:10px;margin-top:16px;';
      const add = document.createElement('button'); add.className = 'sf-btn sf-btn-primary'; add.textContent = 'Add to basket';
      add.onclick = () => {
        if (SF.addToCart) SF.addToCart({ id: d.id, name: d.name, slug: d.slug || '', price_kobo: d.price_kobo, image: img.src, qty: 1 });
        if (SF.closeAll) SF.closeAll();
      };
      const full = document.createElement('a'); full.className = 'sf-btn sf-btn-outline'; full.href = d.url || ('/' + encodeURIComponent(cfg.slug) + '/product/' + encodeURIComponent(d.slug || '')); full.textContent = 'View full details';
      acts.append(add, full);
      info.append(h, pr, desc, acts);
      wrap.append(imgBox, info);
      qvBody.appendChild(wrap);
    } catch {
      qvBody.textContent = 'Could not load preview. Please open the product page.';
    }
  });

  // Review helpful vote buttons
  document.addEventListener('click', async (e) => {
    const hb = e.target.closest('[data-helpful-id]');
    if (!hb) return;
    const id = hb.dataset.helpfulId;
    try {
      const fd = new FormData();
      fd.append('csrf_token', cfg.csrf || '');
      fd.append('review_id', id);
      const res = await fetch('/' + encodeURIComponent(cfg.slug) + '/review/' + encodeURIComponent(id) + '/helpful', { method: 'POST', body: fd });
      const data = await res.json();
      if (data && data.ok) {
        hb.textContent = 'Helpful (' + (data.helpful_count ?? data.count ?? 0) + ')';
        hb.disabled = true;
      }
    } catch {}
  });

  // Inline AJAX handling for stock-alert, review, and question forms (backend returns JSON)
  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('form[data-sf-json-form]');
    if (!form) return;
    e.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    let msg = form.querySelector('.sf-form-feedback');
    if (!msg) {
      msg = document.createElement('p');
      msg.className = 'sf-form-feedback';
      msg.style.cssText = 'font-size:13px;margin:6px 0 0;';
      form.appendChild(msg);
    }
    if (btn) btn.disabled = true;
    msg.textContent = 'Sending…';
    msg.style.color = 'var(--sf-muted)';
    try {
      const res = await fetch(form.action, { method: 'POST', body: new FormData(form) });
      const data = await res.json();
      if (data && data.ok) {
        msg.textContent = data.message || 'Submitted.';
        msg.style.color = '#1d6f42';
        form.reset();
      } else {
        msg.textContent = (data && data.error) || 'Could not submit right now.';
        msg.style.color = '#9f1239';
      }
    } catch {
      msg.textContent = 'Network error. Please try again.';
      msg.style.color = '#9f1239';
    } finally {
      if (btn) btn.disabled = false;
    }
  });
})();
