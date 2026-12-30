/**
 * Zyvora Merchant Dashboard Interactions.
 * Handles copy-link button, modal form population (products, services, categories,
 * portfolio, enquiries), stacked delete confirmations, product image ordering, and live Page editor preview.
 */
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.body.dataset.csrfToken || '';

    // 1. Copy public page link button
    document.querySelectorAll('[data-mp-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-mp-copy') || '';
            try {
                await navigator.clipboard.writeText(text);
                const prev = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = prev; }, 1800);
            } catch {
                // Clipboard unavailable in restricted context.
            }
        });
    });

    // 2. Stacked delete confirmation modal trigger
    function wireDeleteConfirm(btn, targetId) {
        const idInput = document.getElementById('mp-confirm-delete-id');
        const form = document.getElementById('mp-confirm-delete-form');
        const msg = document.getElementById('mp-confirm-delete-msg');
        if (!idInput || !form) return;
        form.action = btn.dataset.deleteAction || '';
        idInput.value = targetId || btn.dataset.deleteId || '';
        if (msg) msg.textContent = btn.dataset.deleteLabel || 'This item will be permanently removed.';
        window.ZyvoraModals?.open('mp-modal-confirm-delete', btn);
    }

    document.addEventListener('click', (e) => {
        const delBtn = e.target.closest('.js-mp-confirm-delete');
        if (delBtn) {
            e.preventDefault();
            wireDeleteConfirm(delBtn);
        }
    });

    // 3. Product Add / Edit Modal + Image Management
    const prodForm = document.getElementById('mp-product-form');
    const prodImagesWrap = document.getElementById('mp-product-existing-images');
    const prodDeleteTrigger = document.getElementById('mp-product-delete-btn');

    function formatKoboInput(kobo) {
        if (kobo === null || kobo === undefined || kobo === '') return '';
        const n = Number(kobo);
        if (!Number.isFinite(n) || n <= 0) return '';
        return (n / 100).toFixed(n % 100 === 0 ? 0 : 2);
    }

    async function sendImageAction(productId, imageId, action) {
        const fd = new FormData();
        fd.append('csrf_token', csrfToken);
        fd.append('product_id', String(productId));
        fd.append('image_id', String(imageId));
        fd.append('image_action', action);
        const res = await fetch('/dashboard/products/images/reorder', { method: 'POST', body: fd });
        if (!res.ok) return null;
        return res.json();
    }

    function renderProductImages(productId, images) {
        if (!prodImagesWrap) return;
        prodImagesWrap.innerHTML = '';
        if (!Array.isArray(images) || images.length === 0) {
            prodImagesWrap.innerHTML = '<p class="small text-muted mb-0">No images uploaded yet.</p>';
            return;
        }
        const grid = document.createElement('div');
        grid.className = 'mp-dash-img-grid';
        images.forEach((img, idx) => {
            const tile = document.createElement('div');
            tile.className = 'mp-dash-img-tile';
            const el = document.createElement('img');
            el.src = img.image_path;
            el.alt = '';
            const bar = document.createElement('div');
            bar.className = 'mp-dash-img-bar';

            const makeBtn = (label, action, disabled) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'btn btn-sm btn-light py-0 px-1 border';
                b.style.fontSize = '0.72rem';
                b.textContent = label;
                b.disabled = disabled;
                b.addEventListener('click', async () => {
                    const data = await sendImageAction(productId, img.id, action);
                    if (data && data.ok) renderProductImages(productId, data.images);
                });
                return b;
            };

            bar.appendChild(makeBtn('←', 'up', idx === 0));
            bar.appendChild(makeBtn('→', 'down', idx === images.length - 1));
            bar.appendChild(makeBtn('×', 'delete', false));
            tile.appendChild(el);
            tile.appendChild(bar);
            grid.appendChild(tile);
        });
        prodImagesWrap.appendChild(grid);
    }

    const prodVarShortcut = document.getElementById('mp-prod-variants-shortcut');
    const prodVarBtn = document.getElementById('mp-prod-open-variants-btn');

    document.querySelectorAll('.js-mp-product-new').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!prodForm) return;
            prodForm.reset();
            prodForm.querySelector('[name="id"]').value = '';
            prodForm.querySelector('[name="is_available"]').checked = true;
            prodForm.querySelector('[name="is_featured"]').checked = false;
            document.getElementById('mp-modal-product-title').textContent = 'Add product';
            if (prodImagesWrap) prodImagesWrap.innerHTML = '<p class="small text-muted mb-0">Upload up to 6 images below.</p>';
            if (prodDeleteTrigger) prodDeleteTrigger.classList.add('d-none');
            prodVarShortcut?.classList.add('d-none');
            window.ZyvoraModals?.open('mp-modal-product', btn);
        });
    });

    document.querySelectorAll('.js-mp-product-edit').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.id || '';
            const res = await fetch(`/dashboard/products/${encodeURIComponent(id)}`);
            if (!res.ok) return;
            const data = await res.json();
            if (!data.ok || !prodForm) return;
            const p = data.product;
            prodForm.reset();
            prodForm.querySelector('[name="id"]').value = String(p.id);
            prodForm.querySelector('[name="name"]').value = p.name || '';
            prodForm.querySelector('[name="price_naira"]').value = formatKoboInput(p.price_kobo);
            prodForm.querySelector('[name="compare_at_naira"]').value = formatKoboInput(p.compare_at_kobo);
            prodForm.querySelector('[name="description"]').value = p.description || '';
            prodForm.querySelector('[name="category_id"]').value = p.category_id ? String(p.category_id) : '';
            prodForm.querySelector('[name="variants_text"]').value = p.variants_text || '';
            const stockEl = prodForm.querySelector('[name="stock_qty"]');
            if (stockEl) stockEl.value = (p.stock_qty === null || p.stock_qty === undefined || p.stock_qty === '') ? '' : String(p.stock_qty);
            prodForm.querySelector('[name="is_available"]').checked = Number(p.is_available) === 1;
            prodForm.querySelector('[name="is_featured"]').checked = Number(p.is_featured) === 1;
            document.getElementById('mp-modal-product-title').textContent = 'Edit product';
            renderProductImages(p.id, data.images || []);
            if (prodVarShortcut && prodVarBtn) {
                const vc = Array.isArray(data.variants) ? data.variants.length : 0;
                prodVarShortcut.classList.remove('d-none');
                prodVarBtn.dataset.id = String(p.id);
                prodVarBtn.dataset.name = p.name || 'Product';
                prodVarBtn.innerHTML = `<i class="bi bi-sliders me-1" aria-hidden="true"></i>Manage variant prices &amp; stock${vc > 0 ? ` (${vc})` : ''}`;
            }
            if (prodDeleteTrigger) {
                prodDeleteTrigger.classList.remove('d-none');
                prodDeleteTrigger.dataset.deleteId = String(p.id);
                prodDeleteTrigger.dataset.deleteAction = '/dashboard/products/delete';
                prodDeleteTrigger.dataset.deleteLabel = `Delete "${p.name}" and all its images?`;
            }
            window.ZyvoraModals?.open('mp-modal-product', btn);
        });
    });

    // 4. Service Add / Edit Modal
    const svcForm = document.getElementById('mp-service-form');
    const svcDeleteBtn = document.getElementById('mp-service-delete-btn');
    document.querySelectorAll('.js-mp-service-new').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!svcForm) return;
            svcForm.reset();
            svcForm.querySelector('[name="id"]').value = '';
            svcForm.querySelector('[name="is_active"]').checked = true;
            document.getElementById('mp-modal-service-title').textContent = 'Add service';
            svcDeleteBtn?.classList.add('d-none');
            window.ZyvoraModals?.open('mp-modal-service', btn);
        });
    });
    document.querySelectorAll('.js-mp-service-edit').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const res = await fetch(`/dashboard/services/${encodeURIComponent(btn.dataset.id || '')}`);
            if (!res.ok) return;
            const data = await res.json();
            if (!data.ok || !svcForm) return;
            const s = data.service;
            svcForm.reset();
            svcForm.querySelector('[name="id"]').value = String(s.id);
            svcForm.querySelector('[name="name"]').value = s.name || '';
            svcForm.querySelector('[name="price_naira"]').value = formatKoboInput(s.price_kobo);
            svcForm.querySelector('[name="price_label"]').value = s.price_label || '';
            svcForm.querySelector('[name="duration_label"]').value = s.duration_label || '';
            svcForm.querySelector('[name="description"]').value = s.description || '';
            svcForm.querySelector('[name="is_featured"]').checked = Number(s.is_featured) === 1;
            svcForm.querySelector('[name="is_active"]').checked = Number(s.is_active) === 1;
            document.getElementById('mp-modal-service-title').textContent = 'Edit service';
            if (svcDeleteBtn) {
                svcDeleteBtn.classList.remove('d-none');
                svcDeleteBtn.dataset.deleteId = String(s.id);
                svcDeleteBtn.dataset.deleteAction = '/dashboard/services/delete';
                svcDeleteBtn.dataset.deleteLabel = `Delete service "${s.name}"?`;
            }
            window.ZyvoraModals?.open('mp-modal-service', btn);
        });
    });

    // 5. Category & Portfolio & Enquiry Modals (populated from data-* attributes)
    const catForm = document.getElementById('mp-category-form');
    document.querySelectorAll('.js-mp-cat-new').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!catForm) return;
            catForm.reset();
            catForm.querySelector('[name="id"]').value = '';
            document.getElementById('mp-modal-category-title').textContent = 'Add category';
            window.ZyvoraModals?.open('mp-modal-category', btn);
        });
    });
    document.querySelectorAll('.js-mp-cat-edit').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!catForm) return;
            catForm.querySelector('[name="id"]').value = btn.dataset.id || '';
            catForm.querySelector('[name="name"]').value = btn.dataset.name || '';
            catForm.querySelector('[name="sort_order"]').value = btn.dataset.sortOrder || '0';
            document.getElementById('mp-modal-category-title').textContent = 'Edit category';
            window.ZyvoraModals?.open('mp-modal-category', btn);
        });
    });

    const pfForm = document.getElementById('mp-portfolio-form');
    document.querySelectorAll('.js-mp-pf-new').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!pfForm) return;
            pfForm.reset();
            pfForm.querySelector('[name="id"]').value = '';
            document.getElementById('mp-modal-portfolio-title').textContent = 'Add portfolio item';
            window.ZyvoraModals?.open('mp-modal-portfolio', btn);
        });
    });
    document.querySelectorAll('.js-mp-pf-edit').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!pfForm) return;
            pfForm.reset();
            pfForm.querySelector('[name="id"]').value = btn.dataset.id || '';
            pfForm.querySelector('[name="title"]').value = btn.dataset.title || '';
            pfForm.querySelector('[name="category"]').value = btn.dataset.category || '';
            pfForm.querySelector('[name="client_name"]').value = btn.dataset.clientName || '';
            pfForm.querySelector('[name="completed_on"]').value = btn.dataset.completedOn || '';
            pfForm.querySelector('[name="description"]').value = btn.dataset.description || '';
            pfForm.querySelector('[name="is_featured"]').checked = btn.dataset.isFeatured === '1';
            document.getElementById('mp-modal-portfolio-title').textContent = 'Edit portfolio item';
            window.ZyvoraModals?.open('mp-modal-portfolio', btn);
        });
    });

    const enqForm = document.getElementById('mp-enquiry-form');
    document.querySelectorAll('.js-mp-enq-edit').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!enqForm) return;
            enqForm.querySelector('[name="id"]').value = btn.dataset.id || '';
            enqForm.querySelector('[name="status"]').value = btn.dataset.status || 'new';
            const who = document.getElementById('mp-enq-who');
            const msg = document.getElementById('mp-enq-msg');
            if (who) who.textContent = `${btn.dataset.name || ''} (${btn.dataset.phone || ''})`;
            if (msg) msg.textContent = btn.dataset.message || '';
            window.ZyvoraModals?.open('mp-modal-enquiry', btn);
        });
    });

    // 6. Live preview bindings on "Page editor" simple editor
    const live = document.getElementById('mp-live-preview');
    if (live) {
        const fontMap = {
            editorial: '"Newsreader", Georgia, serif',
            classic: '"Newsreader", Georgia, serif',
            modern: '"Plus Jakarta Sans", sans-serif',
            minimal: '"Plus Jakarta Sans", sans-serif',
        };
        const updateLive = () => {
            const headline = document.getElementById('ed-headline')?.value || live.dataset.defaultName || '';
            const tagline = document.getElementById('ed-tagline')?.value || '';
            const about = document.getElementById('ed-about')?.value || '';
            const footer = document.getElementById('ed-footer')?.value || '';
            const color = document.getElementById('ed-color')?.value || '#1b3d33';
            const tone = document.getElementById('ed-tone')?.value || 'warm';
            const font = document.getElementById('ed-font')?.value || 'editorial';

            live.querySelector('[data-live="headline"]').textContent = headline;
            live.querySelector('[data-live="headline"]').style.fontFamily = fontMap[font] || fontMap.editorial;
            live.querySelector('[data-live="tagline"]').textContent = tagline;
            live.querySelector('[data-live="about"]').textContent = about.slice(0, 140);
            live.querySelector('[data-live="footer"]').textContent = footer;
            live.querySelector('[data-live="canvas"]').style.backgroundColor = tone === 'light' ? '#ffffff' : '#f7f5f0';
            live.querySelectorAll('[data-live-accent]').forEach((el) => { el.style.backgroundColor = color; });

            document.querySelectorAll('[data-live-toggle]').forEach((cb) => {
                const target = live.querySelector(`[data-live-section="${cb.getAttribute('data-live-toggle')}"]`);
                if (target) target.classList.toggle('d-none', !cb.checked);
            });
        };
        document.getElementById('mp-page-editor-form')?.addEventListener('input', updateLive);
        document.getElementById('mp-page-editor-form')?.addEventListener('change', updateLive);
        updateLive();
    }

    // 7. Structured Product Variants & Stock modal
    const varList = document.getElementById('mp-variants-list');
    const varForm = document.getElementById('mp-variant-form');
    const varProductInput = document.getElementById('mp-var-product-id');
    const varIdInput = document.getElementById('mp-var-id');
    const varNameInput = document.getElementById('mp-var-name');
    const varDeltaInput = document.getElementById('mp-var-delta');
    const varStockInput = document.getElementById('mp-var-stock');
    const varTitle = document.getElementById('mp-modal-variants-title');

    const varFeedback = document.getElementById('mp-var-feedback');

    function showVarFeedback(msg, isError) {
        if (!varFeedback) return;
        varFeedback.textContent = msg;
        varFeedback.classList.remove('d-none', 'alert-success', 'alert-danger');
        varFeedback.classList.add(isError ? 'alert-danger' : 'alert-success');
    }

    function updateProdRowVariantCount(productId, count) {
        document.querySelectorAll(`.js-mp-variants-open[data-id="${CSS.escape(String(productId))}"]`).forEach((b) => {
            b.textContent = count > 0 ? `Variants (${count})` : 'Variants';
        });
    }

    async function loadAndRenderVariants(productId) {
        if (!varList) return;
        varList.innerHTML = '<p class="small text-muted mb-0">Loading...</p>';
        const res = await fetch(`/dashboard/products/${encodeURIComponent(productId)}`);
        if (!res.ok) {
            varList.innerHTML = '<p class="small text-danger mb-0">Could not load variants.</p>';
            return;
        }
        const data = await res.json();
        const variants = Array.isArray(data.variants) ? data.variants : [];
        updateProdRowVariantCount(productId, variants.length);
        if (variants.length === 0) {
            varList.innerHTML = '<p class="small text-muted mb-0">No variants yet. Add options like sizes or colours below.</p>';
            return;
        }
        varList.innerHTML = '';
        variants.forEach((v) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between gap-2 py-2 border-bottom';
            const info = document.createElement('div');
            const deltaNaira = (Number(v.price_delta_kobo || 0) / 100);
            const deltaText = deltaNaira === 0 ? 'No price diff' : `${deltaNaira > 0 ? '+' : ''}₦${deltaNaira.toFixed(deltaNaira % 1 === 0 ? 0 : 2)}`;
            const stockText = v.stock_qty === null || v.stock_qty === undefined ? 'Unlimited' : (Number(v.stock_qty) <= 0 ? 'Sold out (0)' : `Stock: ${v.stock_qty}`);
            const strong = document.createElement('strong');
            strong.className = 'text-dark d-block';
            strong.textContent = String(v.name || '');
            const meta = document.createElement('span');
            meta.className = 'small text-muted';
            meta.textContent = `${deltaText} · ${stockText}`;
            info.append(strong, meta);

            const acts = document.createElement('div');
            acts.className = 'd-flex gap-1';
            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.className = 'btn mp-btn-outline btn-sm py-0 px-2';
            editBtn.textContent = 'Edit';
            editBtn.addEventListener('click', () => {
                if (varIdInput) varIdInput.value = String(v.id);
                if (varNameInput) varNameInput.value = String(v.name || '');
                if (varDeltaInput) varDeltaInput.value = String(deltaNaira);
                if (varStockInput) varStockInput.value = (v.stock_qty === null || v.stock_qty === undefined) ? '' : String(v.stock_qty);
            });
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'btn btn-outline-danger btn-sm py-0 px-2';
            delBtn.textContent = '×';
            delBtn.addEventListener('click', async () => {
                const fd = new FormData();
                fd.append('csrf_token', csrfToken);
                fd.append('id', String(v.id));
                const r = await fetch('/dashboard/products/variants/delete', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } });
                if (r.ok) {
                    showVarFeedback('Variant removed.', false);
                    loadAndRenderVariants(productId);
                }
            });
            acts.append(editBtn, delBtn);
            row.append(info, acts);
            varList.appendChild(row);
        });
    }

    const openVariantsModalFor = (pid, pName, triggerBtn) => {
        varFeedback?.classList.add('d-none');
        varForm?.reset();
        if (varProductInput) varProductInput.value = pid;
        if (varIdInput) varIdInput.value = '';
        if (varTitle) varTitle.textContent = `Variants — ${pName || 'Product'}`;
        loadAndRenderVariants(pid);
        window.ZyvoraModals?.open('mp-modal-variants', triggerBtn);
    };

    document.querySelectorAll('.js-mp-variants-open').forEach((btn) => {
        btn.addEventListener('click', () => openVariantsModalFor(btn.dataset.id || '', btn.dataset.name || 'Product', btn));
    });

    prodVarBtn?.addEventListener('click', () => {
        openVariantsModalFor(prodVarBtn.dataset.id || '', prodVarBtn.dataset.name || 'Product', prodVarBtn);
    });

    document.getElementById('mp-var-reset')?.addEventListener('click', () => {
        const pid = varProductInput?.value || '';
        varForm?.reset();
        if (varProductInput) varProductInput.value = pid;
        if (varIdInput) varIdInput.value = '';
    });

    varForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const pid = varProductInput?.value || '';
        const res = await fetch('/dashboard/products/variants/save', {
            method: 'POST',
            body: new FormData(varForm),
            headers: { 'X-Requested-With': 'fetch' },
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.ok) {
            varForm.reset();
            if (varProductInput) varProductInput.value = pid;
            if (varIdInput) varIdInput.value = '';
            showVarFeedback('Variant saved.', false);
            loadAndRenderVariants(pid);
        } else {
            showVarFeedback(String(data.error || 'Could not save variant.'), true);
        }
    });

    // 8. Structured Service Variants / Packages modal
    const svcVarList = document.getElementById('mp-svc-variants-list');
    const svcVarForm = document.getElementById('mp-svc-variant-form');
    const svcVarSvcInput = document.getElementById('mp-svc-var-service-id');
    const svcVarIdInput = document.getElementById('mp-svc-var-id');
    const svcVarNameInput = document.getElementById('mp-svc-var-name');
    const svcVarDeltaInput = document.getElementById('mp-svc-var-delta');
    const svcVarDurInput = document.getElementById('mp-svc-var-dur');
    const svcVarTitle = document.getElementById('mp-modal-svc-variants-title');

    async function loadAndRenderServiceVariants(serviceId) {
        if (!svcVarList) return;
        svcVarList.innerHTML = '<p class="small text-muted mb-0">Loading...</p>';
        const res = await fetch(`/dashboard/services/${encodeURIComponent(serviceId)}`);
        if (!res.ok) {
            svcVarList.innerHTML = '<p class="small text-danger mb-0">Could not load options.</p>';
            return;
        }
        const data = await res.json();
        const variants = Array.isArray(data.variants) ? data.variants : [];
        if (variants.length === 0) {
            svcVarList.innerHTML = '<p class="small text-muted mb-0">No tiers yet. Add packages or durations below.</p>';
            return;
        }
        svcVarList.innerHTML = '';
        variants.forEach((v) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between gap-2 py-2 border-bottom';
            const info = document.createElement('div');
            const deltaNaira = (Number(v.price_delta_kobo || 0) / 100);
            const deltaText = deltaNaira === 0 ? 'Base rate' : `${deltaNaira > 0 ? '+' : ''}₦${deltaNaira.toFixed(deltaNaira % 1 === 0 ? 0 : 2)}`;
            const durText = v.duration_label ? String(v.duration_label) : 'Default duration';
            const strong = document.createElement('strong');
            strong.className = 'text-dark d-block';
            strong.textContent = String(v.name || '');
            const meta = document.createElement('span');
            meta.className = 'small text-muted';
            meta.textContent = `${deltaText} · ${durText}`;
            info.append(strong, meta);

            const acts = document.createElement('div');
            acts.className = 'd-flex gap-1';
            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.className = 'btn mp-btn-outline btn-sm py-0 px-2';
            editBtn.textContent = 'Edit';
            editBtn.addEventListener('click', () => {
                if (svcVarIdInput) svcVarIdInput.value = String(v.id);
                if (svcVarNameInput) svcVarNameInput.value = String(v.name || '');
                if (svcVarDeltaInput) svcVarDeltaInput.value = String(deltaNaira);
                if (svcVarDurInput) svcVarDurInput.value = String(v.duration_label || '');
            });
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'btn btn-outline-danger btn-sm py-0 px-2';
            delBtn.textContent = '×';
            delBtn.addEventListener('click', async () => {
                const fd = new FormData();
                fd.append('csrf_token', csrfToken);
                fd.append('id', String(v.id));
                const r = await fetch('/dashboard/services/variants/delete', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' } });
                if (r.ok) loadAndRenderServiceVariants(serviceId);
            });
            acts.append(editBtn, delBtn);
            row.append(info, acts);
            svcVarList.appendChild(row);
        });
    }

    document.querySelectorAll('.js-mp-svc-variants-open').forEach((btn) => {
        btn.addEventListener('click', () => {
            const sid = btn.dataset.id || '';
            svcVarForm?.reset();
            if (svcVarSvcInput) svcVarSvcInput.value = sid;
            if (svcVarIdInput) svcVarIdInput.value = '';
            if (svcVarTitle) svcVarTitle.textContent = `Options — ${btn.dataset.name || 'Service'}`;
            loadAndRenderServiceVariants(sid);
            window.ZyvoraModals?.open('mp-modal-svc-variants', btn);
        });
    });

    document.getElementById('mp-svc-var-reset')?.addEventListener('click', () => {
        const sid = svcVarSvcInput?.value || '';
        svcVarForm?.reset();
        if (svcVarSvcInput) svcVarSvcInput.value = sid;
        if (svcVarIdInput) svcVarIdInput.value = '';
    });

    svcVarForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const sid = svcVarSvcInput?.value || '';
        const res = await fetch('/dashboard/services/variants/save', {
            method: 'POST',
            body: new FormData(svcVarForm),
            headers: { 'X-Requested-With': 'fetch' },
        });
        if (res.ok) {
            svcVarForm.reset();
            if (svcVarSvcInput) svcVarSvcInput.value = sid;
            if (svcVarIdInput) svcVarIdInput.value = '';
            loadAndRenderServiceVariants(sid);
        }
    });
});
