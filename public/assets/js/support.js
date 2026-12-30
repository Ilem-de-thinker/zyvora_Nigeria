/**
 * Lightweight vanilla JS helpers for Merchant Help & Customer Support screens.
 * - Live Help Centre suggestions while typing a new ticket subject (#tk-subj).
 * - Canned reply insertion into #cs-reply-body (.js-canned-fill).
 */
document.addEventListener('DOMContentLoaded', () => {
    const subj = document.getElementById('tk-subj');
    const box = document.getElementById('mp-help-suggest');
    if (subj && box) {
        let timer = 0;
        subj.addEventListener('input', () => {
            window.clearTimeout(timer);
            const q = subj.value.trim();
            if (q.length < 3) {
                box.classList.add('d-none');
                box.replaceChildren();
                return;
            }
            timer = window.setTimeout(async () => {
                try {
                    const res = await fetch('/help/suggest?q=' + encodeURIComponent(q));
                    if (!res.ok) return;
                    const data = await res.json();
                    const list = Array.isArray(data.articles) ? data.articles : [];
                    box.replaceChildren();
                    if (list.length === 0) {
                        box.classList.add('d-none');
                        return;
                    }
                    const label = document.createElement('div');
                    label.className = 'text-muted mb-1';
                    label.textContent = 'Helpful guides that may answer this:';
                    box.appendChild(label);
                    list.forEach((a) => {
                        const link = document.createElement('a');
                        link.href = '/help?article=' + encodeURIComponent(a.slug);
                        link.target = '_blank';
                        link.rel = 'noopener';
                        link.className = 'd-block text-decoration-none';
                        link.textContent = '→ ' + a.title;
                        box.appendChild(link);
                    });
                    box.classList.remove('d-none');
                } catch {
                    // Fail silently if offline.
                }
            }, 250);
        });
    }

    document.querySelectorAll('.js-canned-fill').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById('cs-reply-body');
            if (!target) return;
            target.value = btn.getAttribute('data-body') || '';
            target.focus();
        });
    });
});
