/**
 * Purpose: Instant FTS5 search suggestions dropdown + mobile full-screen search modal.
 */
(() => {
  'use strict';
  const cfg = window.SF_CONFIG || { slug: '' };
  if (!cfg.slug) return;

  function wireSearch(input, drop) {
    if (!input || !drop) return;
    let timer = null;
    let ctrl = null;
    input.addEventListener('input', () => {
      const q = input.value.trim();
      clearTimeout(timer);
      if (q.length < 2) { drop.classList.remove('is-open'); drop.textContent = ''; return; }
      timer = setTimeout(async () => {
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        try {
          const url = '/' + encodeURIComponent(cfg.slug) + '/search-suggest?q=' + encodeURIComponent(q);
          const res = await fetch(url, { signal: ctrl.signal });
          if (!res.ok) return;
          const data = await res.json();
          drop.textContent = '';
          const items = data.products || [];
          const cats = data.categories || [];
          if (!items.length && !cats.length) {
            const p = document.createElement('div');
            p.className = 'sf-suggest-item sf-muted';
            p.textContent = 'No instant matches — press Enter to search all products.';
            drop.appendChild(p);
          } else {
            cats.forEach((c) => {
              const a = document.createElement('a');
              a.className = 'sf-suggest-item';
              a.href = '/' + encodeURIComponent(cfg.slug) + '/products?category=' + encodeURIComponent(c.slug);
              a.textContent = 'Category: ' + c.name;
              drop.appendChild(a);
            });
            items.forEach((it) => {
              const a = document.createElement('a');
              a.className = 'sf-suggest-item';
              a.href = it.url || ('/' + encodeURIComponent(cfg.slug) + '/product/' + encodeURIComponent(it.slug || ''));
              if (it.image) {
                const img = document.createElement('img');
                img.className = 'sf-suggest-thumb';
                img.src = it.image; img.alt = it.name || '';
                a.appendChild(img);
              }
              const box = document.createElement('div');
              const nm = document.createElement('div'); nm.style.fontWeight = '600'; nm.textContent = it.name || '';
              const pr = document.createElement('div'); pr.className = 'sf-num sf-muted'; pr.style.fontSize = '12.5px';
              pr.textContent = it.price_text || ('₦' + Math.round((Number(it.price_kobo) || 0) / 100).toLocaleString('en-NG'));
              box.append(nm, pr);
              a.appendChild(box);
              drop.appendChild(a);
            });
          }
          drop.classList.add('is-open');
        } catch {}
      }, 180);
    });
    document.addEventListener('click', (e) => {
      if (!drop.contains(e.target) && e.target !== input) drop.classList.remove('is-open');
    });
  }

  wireSearch(document.getElementById('sf-search-input'), document.getElementById('sf-suggest-drop'));
  wireSearch(document.getElementById('sf-mob-search-input'), document.getElementById('sf-mob-suggest-drop'));
})();
