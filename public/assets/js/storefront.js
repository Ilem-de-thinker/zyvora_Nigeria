/**
 * Purpose: Core storefront & business website vanilla JS (basket, wishlist, recently viewed, drawers, reveals, parallax).
 * Inputs: Reads store slug & config from window.SF_CONFIG injected by layout.php.
 * Outputs: Interactive drawers, toasts, live badges, scroll progress, smooth reveals, accordions & tabs.
 * Security notes: Zero innerHTML with untrusted text; uses textContent/createElement or escaped helpers.
 */
(() => {
  'use strict';
  const cfg = window.SF_CONFIG || { slug: '', currency: '₦', anim: 'subtle' };
  const KEY_CART = 'mp_cart_' + cfg.slug;
  const KEY_WISH = 'mp_wish_' + cfg.slug;
  const KEY_RECENT = 'mp_recent_' + cfg.slug;

  const readJson = (k, fallback) => {
    try { const v = localStorage.getItem(k); return v ? JSON.parse(v) : fallback; } catch { return fallback; }
  };
  const writeJson = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} };
  const money = (kobo) => cfg.currency + Math.round((Number(kobo) || 0) / 100).toLocaleString('en-NG');

  // Toast
  let toastTimer = null;
  function showToast(msg) {
    const el = document.getElementById('sf-toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('is-show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('is-show'), 2600);
  }

  // Drawers / backdrop
  const backdrop = document.getElementById('sf-backdrop');
  function closeAll() {
    document.querySelectorAll('.sf-drawer.is-open, .sf-modal.is-open, .sf-filter-panel.is-open').forEach((n) => n.classList.remove('is-open'));
    if (backdrop) backdrop.classList.remove('is-open');
    document.body.style.overflow = '';
  }
  function openDrawer(id) {
    closeAll();
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('is-open');
    if (backdrop) backdrop.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }
  if (backdrop) backdrop.addEventListener('click', closeAll);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });
  document.querySelectorAll('[data-close-overlay]').forEach((b) => b.addEventListener('click', closeAll));
  document.querySelectorAll('[data-open-drawer]').forEach((b) => b.addEventListener('click', () => openDrawer(b.dataset.openDrawer)));

  // Basket state
  function getCart() { return readJson(KEY_CART, []); }
  function saveCart(items) { writeJson(KEY_CART, items); renderCart(); }
  function addToCart(item) {
    const cart = getCart();
    const key = String(item.id) + ':' + String(item.variant_id || item.variant || '');
    const idx = cart.findIndex((x) => (String(x.id) + ':' + String(x.variant_id || x.variant || '')) === key);
    if (idx >= 0) {
      cart[idx].qty = Math.min(99, (Number(cart[idx].qty) || 1) + (Number(item.qty) || 1));
    } else {
      cart.push({
        id: Number(item.id),
        name: String(item.name || 'Item'),
        price_kobo: Number(item.price_kobo || 0),
        image: String(item.image || ''),
        variant_id: item.variant_id ? Number(item.variant_id) : 0,
        variant: String(item.variant || ''),
        slug: String(item.slug || ''),
        qty: Math.max(1, Math.min(99, Number(item.qty) || 1)),
      });
    }
    saveCart(cart);
    showToast('Added to basket');
  }
  function renderCart() {
    const cart = getCart();
    const count = cart.reduce((s, x) => s + (Number(x.qty) || 1), 0);
    const total = cart.reduce((s, x) => s + (Number(x.price_kobo) || 0) * (Number(x.qty) || 1), 0);
    document.querySelectorAll('[data-cart-count]').forEach((el) => {
      el.textContent = String(count);
      el.hidden = count <= 0;
    });
    const list = document.getElementById('sf-cart-items');
    const subEl = document.getElementById('sf-cart-subtotal');
    if (subEl) subEl.textContent = money(total);
    if (!list) return;
    list.textContent = '';
    if (!cart.length) {
      const p = document.createElement('p');
      p.className = 'sf-muted';
      p.style.padding = '24px 0';
      p.textContent = 'Your basket is empty.';
      list.appendChild(p);
      return;
    }
    cart.forEach((item, idx) => {
      const row = document.createElement('div');
      row.style.cssText = 'display:grid;grid-template-columns:64px 1fr;gap:12px;padding:12px 0;border-bottom:1px solid var(--sf-border);';
      const img = document.createElement('img');
      img.src = item.image || '/assets/img/placeholder.png';
      img.alt = item.name;
      img.style.cssText = 'width:64px;height:64px;object-fit:cover;border-radius:6px;background:var(--sf-bg-alt);';
      const info = document.createElement('div');
      const title = document.createElement('div');
      title.style.fontWeight = '600';
      title.textContent = item.name;
      info.appendChild(title);
      if (item.variant) {
        const vr = document.createElement('div');
        vr.className = 'sf-muted';
        vr.style.fontSize = '12.5px';
        vr.textContent = item.variant;
        info.appendChild(vr);
      }
      const pr = document.createElement('div');
      pr.className = 'sf-num';
      pr.style.cssText = 'font-weight:700;font-size:13.5px;margin-top:4px;';
      pr.textContent = money(item.price_kobo * item.qty);
      info.appendChild(pr);
      const ctrl = document.createElement('div');
      ctrl.style.cssText = 'display:flex;align-items:center;gap:8px;margin-top:6px;';
      const minus = document.createElement('button');
      minus.className = 'sf-btn sf-btn-soft sf-btn-sm'; minus.textContent = '−';
      minus.onclick = () => { if (item.qty > 1) { cart[idx].qty--; } else { cart.splice(idx, 1); } saveCart(cart); };
      const q = document.createElement('span'); q.className = 'sf-num'; q.textContent = String(item.qty);
      const plus = document.createElement('button');
      plus.className = 'sf-btn sf-btn-soft sf-btn-sm'; plus.textContent = '+';
      plus.onclick = () => { cart[idx].qty = Math.min(99, cart[idx].qty + 1); saveCart(cart); };
      const rm = document.createElement('button');
      rm.style.cssText = 'margin-left:auto;font-size:12px;color:var(--sf-muted);text-decoration:underline;';
      rm.textContent = 'Remove';
      rm.onclick = () => { cart.splice(idx, 1); saveCart(cart); };
      ctrl.append(minus, q, plus, rm);
      info.appendChild(ctrl);
      row.append(img, info);
      list.appendChild(row);
    });
  }

  // Wishlist
  function getWish() { return readJson(KEY_WISH, []); }
  function toggleWish(item) {
    const wish = getWish();
    const idx = wish.findIndex((x) => Number(x.id) === Number(item.id));
    if (idx >= 0) { wish.splice(idx, 1); showToast('Removed from saved items'); }
    else { wish.unshift(item); showToast('Saved for later'); }
    writeJson(KEY_WISH, wish.slice(0, 60));
    syncWishButtons();
  }
  function syncWishButtons() {
    const ids = new Set(getWish().map((x) => Number(x.id)));
    document.querySelectorAll('[data-wish-id]').forEach((b) => {
      const saved = ids.has(Number(b.dataset.wishId));
      b.classList.toggle('is-saved', saved);
      b.setAttribute('aria-pressed', saved ? 'true' : 'false');
    });
    document.querySelectorAll('[data-wish-count]').forEach((el) => {
      el.textContent = String(ids.size);
      el.hidden = ids.size <= 0;
    });
  }

  // Recently viewed
  function trackRecent(prod) {
    if (!prod || !prod.id) return;
    const list = readJson(KEY_RECENT, []).filter((x) => Number(x.id) !== Number(prod.id));
    list.unshift(prod);
    writeJson(KEY_RECENT, list.slice(0, 10));
  }

  // Delegated clicks for add-to-cart, wishlist, swatches
  document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('[data-add-cart]');
    if (addBtn) {
      e.preventDefault();
      try { addToCart(JSON.parse(addBtn.dataset.addCart || '{}')); } catch {}
      return;
    }
    const wishBtn = e.target.closest('[data-wish-item]');
    if (wishBtn) {
      e.preventDefault();
      try { toggleWish(JSON.parse(wishBtn.dataset.wishItem || '{}')); } catch {}
      return;
    }
    const sw = e.target.closest('[data-swatch-img]');
    if (sw && sw.dataset.swatchImg) {
      const card = sw.closest('.sf-card');
      const img = card && card.querySelector('.sf-card-img-primary');
      if (img) img.src = sw.dataset.swatchImg;
      sw.parentElement.querySelectorAll('.sf-swatch').forEach((s) => s.classList.remove('is-active'));
      sw.classList.add('is-active');
    }
    const acc = e.target.closest('.sf-accordion-btn');
    if (acc) acc.closest('.sf-accordion-item').classList.toggle('is-open');
    const tab = e.target.closest('[data-tab-target]');
    if (tab) {
      const wrap = tab.closest('[data-tabs-wrap]') || document;
      wrap.querySelectorAll('.sf-tab-btn').forEach((b) => b.classList.toggle('is-active', b === tab));
      wrap.querySelectorAll('.sf-tab-panel').forEach((p) => p.classList.toggle('is-active', p.id === tab.dataset.tabTarget));
    }
  });

  // Scroll progress, header shrink & subtle parallax on background shapes
  const header = document.querySelector('.sf-header');
  const progress = document.getElementById('sf-progress');
  const shapes = document.querySelectorAll('.sf-bg-layer [data-parallax]');
  let ticking = false;
  window.addEventListener('scroll', () => {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
      const y = window.scrollY || 0;
      const docH = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
      if (progress) progress.style.width = Math.min(100, (y / docH) * 100).toFixed(1) + '%';
      if (header) header.classList.toggle('is-scrolled', y > 24);
      if (cfg.anim !== 'off') {
        shapes.forEach((s) => {
          const speed = Number(s.dataset.parallax) || 0.08;
          s.style.transform = `translate3d(0, ${(y * speed).toFixed(1)}px, 0)`;
        });
      }
      ticking = false;
    });
  }, { passive: true });

  // Reveal on scroll
  const revEls = document.querySelectorAll('[data-reveal]');
  if ('IntersectionObserver' in window && cfg.anim !== 'off') {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.08 });
    revEls.forEach((el) => io.observe(el));
  } else {
    revEls.forEach((el) => el.classList.add('is-in'));
  }

  // Expose tiny namespace for sibling modules
  window.SF = { cfg, getCart, saveCart, addToCart, renderCart, getWish, toggleWish, trackRecent, showToast, openDrawer, closeAll, money, readJson, KEY_RECENT };
  renderCart();
  syncWishButtons();
})();
