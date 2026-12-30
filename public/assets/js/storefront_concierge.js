/**
 * Purpose: Conversational Help me buy shopping assistant drawer with embedded product cards, variant picker, discount code & WhatsApp handoff.
 */
(() => {
  'use strict';
  const cfg = window.SF_CONFIG || { slug: '', wa: '', storeName: '' };
  const log = document.getElementById('sf-hmb-log');
  const form = document.getElementById('sf-hmb-form');
  const input = document.getElementById('sf-hmb-input');
  if (!log || !form || !input) return;

  const history = [];

  function addBubble(text, isUser) {
    const b = document.createElement('div');
    b.className = 'sf-chat-msg ' + (isUser ? 'is-user' : 'is-bot');
    b.textContent = text;
    log.appendChild(b);
    log.scrollTop = log.scrollHeight;
    return b;
  }

  function appendRecommendations(items, discountCode) {
    if (!Array.isArray(items) || !items.length) return;
    items.forEach((it) => {
      const card = document.createElement('div');
      card.className = 'sf-chat-card';
      if (it.image) {
        const img = document.createElement('img');
        img.src = it.image; img.alt = it.name || '';
        card.appendChild(img);
      }
      const box = document.createElement('div');
      const link = document.createElement('a');
      link.href = '/' + encodeURIComponent(cfg.slug) + '/product/' + encodeURIComponent(it.slug || '');
      link.style.fontWeight = '600';
      link.style.fontSize = '13.5px';
      link.textContent = it.name || 'Item';
      const pr = document.createElement('div');
      pr.className = 'sf-num';
      pr.style.cssText = 'font-size:13px;font-weight:700;margin:2px 0;';
      pr.textContent = '₦' + Math.round((Number(it.price_kobo) || 0) / 100).toLocaleString('en-NG');
      const why = document.createElement('div');
      why.className = 'sf-muted';
      why.style.fontSize = '12px';
      why.textContent = it.reason || '';
      const add = document.createElement('button');
      add.type = 'button';
      add.className = 'sf-btn sf-btn-primary sf-btn-sm';
      add.style.marginTop = '6px';
      add.textContent = 'Add to basket';
      add.onclick = () => {
        if (window.SF && window.SF.addToCart) {
          window.SF.addToCart({ id: it.id, name: it.name, slug: it.slug, price_kobo: it.price_kobo, image: it.image || '', qty: 1 });
        }
      };
      box.append(link, pr, why, add);
      card.appendChild(box);
      log.appendChild(card);
    });
    if (discountCode) {
      const codeEl = document.createElement('div');
      codeEl.className = 'sf-chat-msg is-bot';
      codeEl.textContent = 'Code you can use at checkout: ' + discountCode;
      log.appendChild(codeEl);
    }
    log.scrollTop = log.scrollHeight;
  }

  async function ask(msg) {
    const clean = msg.trim();
    if (!clean) return;
    addBubble(clean, true);
    history.push('Buyer: ' + clean);
    input.value = '';
    const wait = addBubble('Checking what fits best…', false);
    try {
      const fd = new FormData();
      fd.append('csrf_token', cfg.csrf || '');
      fd.append('prompt', clean);
      const res = await fetch('/' + encodeURIComponent(cfg.slug) + '/help-me-buy', { method: 'POST', body: fd });
      const data = await res.json();
      const reply = (data && (data.reply || data.summary || data.message)) || 'Here are a few options worth looking at.';
      wait.textContent = reply;
      history.push('Assistant: ' + reply);
      appendRecommendations(data.items || data.recommendations || [], data.discount_code || '');
      const waBtn = document.getElementById('sf-hmb-wa');
      if (waBtn && cfg.wa) {
        waBtn.href = 'https://wa.me/' + encodeURIComponent(cfg.wa) + '?text=' + encodeURIComponent('Hi ' + (cfg.storeName || '') + ', summary of what I asked:\n' + history.slice(-4).join('\n'));
      }
    } catch {
      wait.textContent = 'I could not reach the assistant right now. You can browse all products or tap WhatsApp below.';
    }
  }

  form.addEventListener('submit', (e) => { e.preventDefault(); ask(input.value); });
  document.querySelectorAll('[data-hmb-quick]').forEach((b) => b.addEventListener('click', () => ask(b.dataset.hmbQuick || '')));
})();
