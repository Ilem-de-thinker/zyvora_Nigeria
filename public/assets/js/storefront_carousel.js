/**
 * Purpose: Hero carousel auto-play/controls, horizontal product shelf arrows, flash sale countdown, and stat count-ups.
 */
(() => {
  'use strict';

  // Hero carousel
  document.querySelectorAll('[data-carousel]').forEach((root) => {
    const slides = Array.from(root.querySelectorAll('.sf-slide'));
    const dots = Array.from(root.querySelectorAll('.sf-carousel-dot'));
    if (slides.length <= 1) return;
    let idx = 0;
    let timer = null;
    const show = (n) => {
      idx = (n + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle('is-active', i === idx));
      dots.forEach((d, i) => d.classList.toggle('is-active', i === idx));
    };
    const start = () => { stop(); timer = setInterval(() => show(idx + 1), 6000); };
    const stop = () => { if (timer) { clearInterval(timer); timer = null; } };
    dots.forEach((d, i) => d.addEventListener('click', () => { show(i); start(); }));
    const prev = root.querySelector('.sf-carousel-prev');
    const next = root.querySelector('.sf-carousel-next');
    if (prev) prev.addEventListener('click', () => { show(idx - 1); start(); });
    if (next) next.addEventListener('click', () => { show(idx + 1); start(); });
    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', start);
    start();
  });

  // Horizontal shelf arrows
  document.querySelectorAll('[data-row-scroll]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.rowScroll);
      if (!target) return;
      const dir = Number(btn.dataset.dir) || 1;
      target.scrollBy({ left: dir * target.clientWidth * 0.8, behavior: 'smooth' });
    });
  });

  // Flash sale countdown
  document.querySelectorAll('[data-countdown-end]').forEach((el) => {
    const endMs = Date.parse(el.dataset.countdownEnd || '');
    if (!Number.isFinite(endMs)) return;
    const update = () => {
      const diff = Math.max(0, endMs - Date.now());
      const hrs = Math.floor(diff / 3600000);
      const mins = Math.floor((diff % 3600000) / 60000);
      const secs = Math.floor((diff % 60000) / 1000);
      const pad = (n) => String(n).padStart(2, '0');
      const hEl = el.querySelector('[data-cd-h]');
      const mEl = el.querySelector('[data-cd-m]');
      const sEl = el.querySelector('[data-cd-s]');
      if (hEl) hEl.textContent = pad(hrs);
      if (mEl) mEl.textContent = pad(mins);
      if (sEl) sEl.textContent = pad(secs);
    };
    update();
    setInterval(update, 1000);
  });

  // Stat count-up (real merchant-entered values only)
  const counters = document.querySelectorAll('[data-count-to]');
  if (counters.length && 'IntersectionObserver' in window) {
    const cio = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        const el = en.target;
        const raw = el.dataset.countTo || '';
        const match = raw.match(/^([^\d]*)([\d,]+)(.*)$/);
        if (match) {
          const prefix = match[1];
          const target = Number(match[2].replace(/,/g, ''));
          const suffix = match[3];
          const t0 = performance.now();
          const step = (now) => {
            const p = Math.min(1, (now - t0) / 700);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = prefix + Math.round(target * eased).toLocaleString('en-NG') + suffix;
            if (p < 1) requestAnimationFrame(step);
          };
          requestAnimationFrame(step);
        }
        cio.unobserve(el);
      });
    }, { threshold: 0.25 });
    counters.forEach((c) => cio.observe(c));
  }
})();
