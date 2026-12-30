/**
 * Merchant Dashboard Orders modal loader.
 * Fetches scoped JSON order details via /dashboard/orders/{id} and renders safely with textContent only.
 */
document.addEventListener('DOMContentLoaded', () => {
    const bodyEl = document.getElementById('mp-order-detail-body');
    const titleEl = document.getElementById('mp-modal-order-title');
    const idInput = document.getElementById('mp-order-status-id');
    const statusSel = document.getElementById('mp-order-status-select');
    const waLink = document.getElementById('mp-order-wa-link');

    const addLine = (parent, label, value, bold = false) => {
        const row = document.createElement('div');
        row.className = 'd-flex justify-content-between gap-3 py-1';
        const l = document.createElement('span');
        l.className = bold ? 'fw-semibold' : 'text-muted';
        l.textContent = label;
        const r = document.createElement('span');
        r.className = bold ? 'fw-semibold text-end' : 'text-end';
        r.textContent = value;
        row.append(l, r);
        parent.appendChild(row);
    };

    const openModal = (id) => {
        if (window.ZyvoraModal && typeof window.ZyvoraModal.open === 'function') {
            window.ZyvoraModal.open(id);
            return;
        }
        const el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    };

    document.querySelectorAll('.js-mp-order-view').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const orderId = btn.dataset.id;
            if (!orderId || !bodyEl) return;

            bodyEl.textContent = 'Loading order details…';
            if (waLink) waLink.classList.add('d-none');
            openModal('mp-modal-order-detail');

            try {
                const res = await fetch(`/dashboard/orders/${encodeURIComponent(orderId)}`, {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok || !data.ok || !data.order) {
                    bodyEl.textContent = 'Could not load that order.';
                    return;
                }

                const o = data.order;
                if (titleEl) titleEl.textContent = `Order ${o.order_number}`;
                if (idInput) idInput.value = String(o.id);
                if (statusSel && ['shipped', 'delivered', 'cancelled', 'refunded'].includes(o.status)) {
                    statusSel.value = o.status;
                }

                if (waLink && typeof o.whatsapp_url === 'string' && o.whatsapp_url.startsWith('https://wa.me/')) {
                    waLink.href = o.whatsapp_url;
                    waLink.classList.remove('d-none');
                }

                bodyEl.textContent = '';

                const meta = document.createElement('div');
                meta.className = 'mb-3 pb-2 border-bottom';
                addLine(meta, 'Status', String(o.status || '').toUpperCase(), true);
                addLine(meta, 'Buyer', `${o.buyer_name} (${o.buyer_phone})`);
                addLine(meta, 'Email', o.buyer_email);
                addLine(meta, 'Delivery', `${o.delivery_address}, ${o.delivery_city}, ${o.delivery_state}`);
                if (o.delivery_note) addLine(meta, 'Note', o.delivery_note);
                if (o.paid_at) addLine(meta, 'Paid at', String(o.paid_at).slice(0, 16).replace('T', ' '));
                if (o.dispute_note) addLine(meta, 'Dispute note', o.dispute_note);
                if (o.refund_note) addLine(meta, 'Refund note', o.refund_note);
                bodyEl.appendChild(meta);

                const itemsWrap = document.createElement('div');
                itemsWrap.className = 'mb-3 pb-2 border-bottom';
                (o.items || []).forEach((item) => {
                    const label = item.variant_text
                        ? `${item.quantity} × ${item.product_name} (${item.variant_text})`
                        : `${item.quantity} × ${item.product_name}`;
                    addLine(itemsWrap, label, item.line_display);
                });
                bodyEl.appendChild(itemsWrap);

                const totals = document.createElement('div');
                addLine(totals, 'Order total', o.total_display, true);
                addLine(totals, 'Platform fee', o.fee_display);
                addLine(totals, 'Your payout share', o.net_display, true);
                bodyEl.appendChild(totals);
            } catch {
                bodyEl.textContent = 'Network error while loading order details.';
            }
        });
    });
});
