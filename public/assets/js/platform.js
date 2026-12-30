/**
 * Zyvora platform vanilla JavaScript.
 * Handles IntersectionObserver scroll reveals, hero Store/Business preview toggle,
 * and pricing monthly/yearly toggle. No inline scripts (strict CSP).
 */
document.addEventListener('DOMContentLoaded', () => {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealItems = Array.from(document.querySelectorAll('.mp-reveal'));

    // Group sibling reveals inside rows/grids with clean staggered timing.
    const rowCounters = new WeakMap();
    revealItems.forEach((el) => {
        const parentRow = el.closest('.row, section, .container');
        if (parentRow) {
            const idx = rowCounters.get(parentRow) || 0;
            rowCounters.set(parentRow, idx + 1);
            const delayMs = Math.min(idx, 5) * 75;
            el.style.setProperty('--mp-delay', `${delayMs}ms`);
        }
    });

    if (prefersReduced || !('IntersectionObserver' in window)) {
        revealItems.forEach((el) => el.classList.add('is-visible'));
    } else {
        const observer = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                });
            },
            { threshold: 0.08, rootMargin: '0px 0px -28px 0px' }
        );
        revealItems.forEach((el) => observer.observe(el));
    }

    // Subtle compositor scroll parallax for ambient background orbs.
    if (!prefersReduced && document.querySelector('.mp-bg-stage')) {
        let scrollRaf = 0;
        const syncScrollVar = () => {
            scrollRaf = 0;
            document.documentElement.style.setProperty('--mp-scroll-y', `${Math.min(1200, window.scrollY)}px`);
        };
        window.addEventListener('scroll', () => {
            if (!scrollRaf) scrollRaf = window.requestAnimationFrame(syncScrollVar);
        }, { passive: true });
    }

    // Hero live HTML/CSS page preview switcher (Store vs Business).
    const modeButtons = document.querySelectorAll('.js-preview-mode');
    const previewPanels = document.querySelectorAll('[data-preview-panel]');
    const previewUrl = document.getElementById('hero-preview-url');
    const previewNote = document.getElementById('hero-preview-note');

    modeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const mode = button.getAttribute('data-mode');
            if (!mode) return;

            modeButtons.forEach((btn) => {
                const active = btn.getAttribute('data-mode') === mode;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            previewPanels.forEach((panel) => {
                panel.classList.toggle('d-none', panel.getAttribute('data-preview-panel') !== mode);
            });

            if (previewUrl) {
                const domain = (document.body.getAttribute('data-domain') || window.location.host || 'your-store').replace(/^https?:\/\//i, '');
                previewUrl.textContent = mode === 'store'
                    ? `${domain}/zuri-linen`
                    : `${domain}/ade-studios`;
            }
            if (previewNote) {
                previewNote.textContent = mode === 'store'
                    ? 'Buyers tap one item and open WhatsApp with the order ready.'
                    : 'Clients browse your work and send enquiries directly.';
            }
        });
    });

    // Pricing page monthly/yearly toggle (reads pre-formatted integer kobo strings from data attributes).
    const cycleButtons = document.querySelectorAll('.js-billing-cycle');
    const priceEls = document.querySelectorAll('[data-price-monthly]');
    const periodEls = document.querySelectorAll('[data-period-label]');

    cycleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const cycle = button.getAttribute('data-cycle');
            if (!cycle) return;

            cycleButtons.forEach((btn) => {
                const active = btn.getAttribute('data-cycle') === cycle;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            priceEls.forEach((el) => {
                el.textContent = cycle === 'yearly'
                    ? (el.getAttribute('data-price-yearly') || '')
                    : (el.getAttribute('data-price-monthly') || '');
            });

            periodEls.forEach((el) => {
                const isFree = el.getAttribute('data-is-free') === '1';
                el.textContent = isFree ? 'forever' : (cycle === 'yearly' ? '/ year' : '/ month');
            });
        });
    });
});
