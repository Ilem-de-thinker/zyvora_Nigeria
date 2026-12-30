/* Page editor controls: style bindings, sections reordering (drag/arrows/keyboard), presets, reset section, and version history. */
(function () {
    'use strict';

    var editor = window.ZyvoraEditor;
    var preview = window.ZyvoraPreview;
    if (!editor || !preview) return;

    var sectionsEl = document.getElementById('mp-pe-sections-list');
    var colorPicker = document.getElementById('pe-brand-color');
    var colorHex = document.getElementById('pe-brand-hex');
    var versionsList = document.getElementById('mp-pe-versions-list');
    var pendingPresetKey = '';
    var dragIndex = -1;

    function matchesPresetStyle(pStyle, curStyle) {
        if (!pStyle || !curStyle) return false;
        var keys = ['theme_variant', 'brand_color', 'bg_tone', 'bg_motif', 'bg_intensity', 'animation_level', 'font_choice', 'corner_style', 'button_style', 'spacing_density'];
        for (var i = 0; i < keys.length; i++) {
            var k = keys[i];
            if (String(pStyle[k] || '').toLowerCase() !== String(curStyle[k] || '').toLowerCase()) return false;
        }
        return true;
    }

    function syncPresetButtons() {
        var st = editor.state.draft.style || {};
        var matchedLabel = '';
        document.querySelectorAll('.js-pe-preset-pick').forEach(function (btn) {
            var raw = btn.getAttribute('data-preset-style') || '';
            var isMatch = false;
            try {
                isMatch = matchesPresetStyle(JSON.parse(raw), st);
            } catch (e) { isMatch = false; }
            btn.classList.toggle('is-active', isMatch);
            btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
            if (isMatch) matchedLabel = btn.getAttribute('data-preset-label') || '';
        });
        var note = document.getElementById('pe-active-preset-note');
        if (note) note.textContent = matchedLabel ? ('Active: ' + matchedLabel) : 'Custom look';
    }

    function syncStyleInputs() {
        var st = editor.state.draft.style || {};
        var brandHex = String(st.brand_color || '#1f2933').toLowerCase();
        if (colorPicker && /^#[0-9a-f]{6}$/i.test(brandHex)) colorPicker.value = brandHex;
        if (colorHex) colorHex.value = brandHex;
        var codeBadge = document.getElementById('pe-active-color-code');
        if (codeBadge) codeBadge.textContent = brandHex.toUpperCase();

        document.querySelectorAll('.js-pe-swatch').forEach(function (sw) {
            var on = sw.getAttribute('data-color') === brandHex;
            sw.classList.toggle('is-active', on);
            sw.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        document.querySelectorAll('.js-pe-style-btn').forEach(function (btn) {
            var k = btn.getAttribute('data-style-key');
            var v = btn.getAttribute('data-style-value');
            var on = !!(k && st[k] && String(st[k]) === String(v));
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        document.querySelectorAll('.js-pe-style-input').forEach(function (sel) {
            var k = sel.getAttribute('data-style-key');
            if (k && st[k]) sel.value = st[k];
        });
        syncPresetButtons();

        var ps = editor.state.draft.settings || {};
        document.querySelectorAll('.js-pe-setting-input').forEach(function (inp) {
            var k = inp.getAttribute('data-setting-key');
            if (!k) return;
            if (inp.type === 'checkbox') {
                inp.checked = k in ps ? !!ps[k] : true;
            } else if (k in ps) {
                inp.value = ps[k] || '';
            }
        });
    }

    function setBrandColor(hex) {
        var clean = String(hex || '').trim().toLowerCase();
        if (colorHex) colorHex.value = clean;
        if (/^#[0-9a-f]{6}$/.test(clean)) {
            editor.pushUndo();
            editor.state.draft.style.brand_color = clean;
            editor.state.draft.style.brand_ink = preview.pickInk(clean);
            syncStyleInputs();
            preview.pushStyleTokens();
            editor.scheduleSave(false);
        }
    }

    document.querySelectorAll('.js-pe-swatch').forEach(function (sw) {
        sw.addEventListener('click', function () { setBrandColor(sw.getAttribute('data-color')); });
    });
    if (colorPicker) colorPicker.addEventListener('input', function () { setBrandColor(colorPicker.value); });
    if (colorHex) colorHex.addEventListener('change', function () { setBrandColor(colorHex.value); });

    document.querySelectorAll('.js-pe-style-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var k = btn.getAttribute('data-style-key');
            var v = btn.getAttribute('data-style-value');
            if (!k || !v) return;
            editor.pushUndo();
            var prevVal = editor.state.draft.style[k];
            editor.state.draft.style[k] = v;
            syncStyleInputs();
            preview.pushStyleTokens();
            if (k === 'theme_variant' && prevVal !== v) {
                editor.saveDraft(true);
            } else {
                editor.scheduleSave(false);
            }
        });
    });

    document.querySelectorAll('.js-pe-style-input').forEach(function (sel) {
        sel.addEventListener('change', function () {
            editor.pushUndo();
            editor.state.draft.style[sel.getAttribute('data-style-key')] = sel.value;
            syncStyleInputs();
            preview.pushStyleTokens();
            editor.scheduleSave(false);
        });
    });

    document.querySelectorAll('.js-pe-setting-input').forEach(function (inp) {
        var evt = inp.type === 'checkbox' ? 'change' : 'input';
        inp.addEventListener(evt, function () {
            var key = inp.getAttribute('data-setting-key');
            if (!editor.state.draft.settings) editor.state.draft.settings = {};
            if (inp.type === 'checkbox') {
                editor.pushUndo();
                editor.state.draft.settings[key] = inp.checked;
                editor.scheduleSave(true);
                return;
            }
            editor.state.draft.settings[key] = inp.value;
            if (key === 'announcement_text') preview.pushField('announcement', 'text', inp.value);
            if (key === 'footer_note') preview.pushField('footer', 'footer_note', inp.value);
            editor.scheduleSave(false);
        });
    });

    function moveSection(fromIdx, toIdx) {
        var list = editor.state.draft.sections || [];
        if (toIdx < 0 || toIdx >= list.length || fromIdx === toIdx) return;
        editor.pushUndo();
        var item = list.splice(fromIdx, 1)[0];
        list.splice(toIdx, 0, item);
        renderSections();
        editor.scheduleSave(true);
    }

    function makeField(labelText, control) {
        var wrap = document.createElement('div');
        var lbl = document.createElement('label');
        lbl.className = 'form-label small fw-semibold mb-1';
        lbl.textContent = labelText;
        wrap.appendChild(lbl);
        wrap.appendChild(control);
        return wrap;
    }

    function renderSections() {
        if (!sectionsEl) return;
        while (sectionsEl.firstChild) sectionsEl.removeChild(sectionsEl.firstChild);

        var list = editor.state.draft.sections || [];
        var allowed = editor.state.allowedSections || {};

        list.forEach(function (sec, idx) {
            var key = sec.key;
            var meta = allowed[key] || { label: key, variants: { a: 'Default' } };
            var isSelected = editor.state.selectedKey === key;
            var locked = key === 'header' || key === 'footer';

            var card = document.createElement('div');
            card.className = 'mp-pe-sec-card' + (isSelected ? ' is-selected' : '');
            card.draggable = true;
            card.addEventListener('dragstart', function () { dragIndex = idx; });
            card.addEventListener('dragover', function (e) { e.preventDefault(); });
            card.addEventListener('drop', function (e) { e.preventDefault(); if (dragIndex >= 0) moveSection(dragIndex, idx); dragIndex = -1; });

            var head = document.createElement('div');
            head.className = 'mp-pe-sec-head';

            var drag = document.createElement('span');
            drag.className = 'mp-pe-drag';
            drag.textContent = '⋮⋮';
            drag.title = 'Drag to reorder';
            head.appendChild(drag);

            var title = document.createElement('span');
            title.className = 'small fw-semibold flex-grow-1 text-truncate';
            title.textContent = meta.label;
            head.appendChild(title);

            var upBtn = document.createElement('button');
            upBtn.type = 'button';
            upBtn.className = 'btn btn-sm btn-link p-0 px-1 text-muted';
            upBtn.textContent = '↑';
            upBtn.setAttribute('aria-label', 'Move ' + meta.label + ' up');
            upBtn.disabled = idx === 0;
            upBtn.addEventListener('click', function (e) { e.stopPropagation(); moveSection(idx, idx - 1); });
            head.appendChild(upBtn);

            var downBtn = document.createElement('button');
            downBtn.type = 'button';
            downBtn.className = 'btn btn-sm btn-link p-0 px-1 text-muted';
            downBtn.textContent = '↓';
            downBtn.setAttribute('aria-label', 'Move ' + meta.label + ' down');
            downBtn.disabled = idx === list.length - 1;
            downBtn.addEventListener('click', function (e) { e.stopPropagation(); moveSection(idx, idx + 1); });
            head.appendChild(downBtn);

            if (!locked) {
                var toggle = document.createElement('input');
                toggle.type = 'checkbox';
                toggle.className = 'form-check-input m-0';
                toggle.checked = !!sec.enabled;
                toggle.setAttribute('aria-label', 'Toggle ' + meta.label);
                toggle.addEventListener('click', function (e) { e.stopPropagation(); });
                toggle.addEventListener('change', function () {
                    editor.pushUndo();
                    sec.enabled = toggle.checked;
                    editor.scheduleSave(true);
                });
                head.appendChild(toggle);
            }

            head.addEventListener('click', function () {
                editor.state.selectedKey = key;
                preview.highlight(key);
                renderSections();
            });
            card.appendChild(head);

            if (isSelected) {
                var body = document.createElement('div');
                body.className = 'mp-pe-sec-fields';

                var variantKeys = Object.keys(meta.variants || {});
                if (variantKeys.length > 1) {
                    var vGrid = document.createElement('div');
                    vGrid.className = 'mp-pe-opt-grid mp-pe-opt-grid-2';
                    variantKeys.forEach(function (vk) {
                        var activeVar = (sec.variant || 'a') === vk;
                        var vBtn = document.createElement('button');
                        vBtn.type = 'button';
                        vBtn.className = 'mp-pe-opt-btn' + (activeVar ? ' is-active' : '');
                        vBtn.setAttribute('aria-pressed', activeVar ? 'true' : 'false');
                        var vLbl = document.createElement('span');
                        vLbl.className = 'text-truncate';
                        vLbl.textContent = meta.variants[vk];
                        var vChk = document.createElement('i');
                        vChk.className = 'bi bi-check-lg mp-pe-opt-check';
                        vChk.setAttribute('aria-hidden', 'true');
                        vBtn.append(vLbl, vChk);
                        vBtn.addEventListener('click', function () {
                            if (sec.variant === vk) return;
                            editor.pushUndo();
                            sec.variant = vk;
                            if (key === 'hero' && sec.variant === 'd' && (!Array.isArray(sec.slides) || sec.slides.length === 0)) {
                                sec.slides = [{
                                    eyebrow: 'Featured edition',
                                    headline: sec.headline || '',
                                    text: sec.text || '',
                                    button_label: sec.button_label || '',
                                    button_link: sec.button_link || '',
                                    image: sec.image || '',
                                    focal_x: sec.focal_x || 50,
                                    focal_y: sec.focal_y || 50
                                }];
                            }
                            renderSections();
                            editor.scheduleSave(true);
                        });
                        vGrid.appendChild(vBtn);
                    });
                    body.appendChild(makeField('Layout variant', vGrid));
                }

                if (key !== 'header' && key !== 'footer' && key !== 'announcement') {
                    var hInp = document.createElement('input');
                    hInp.type = 'text';
                    hInp.className = 'form-control form-control-sm';
                    hInp.maxLength = 160;
                    hInp.value = sec.headline || '';
                    hInp.addEventListener('input', function () {
                        sec.headline = hInp.value;
                        preview.pushField(key, 'headline', hInp.value);
                        editor.scheduleSave(false);
                    });
                    body.appendChild(makeField('Headline', hInp));
                }

                if (key !== 'header' && key !== 'footer') {
                    var tArea = document.createElement('textarea');
                    tArea.className = 'form-control form-control-sm';
                    tArea.rows = 3;
                    tArea.maxLength = 1200;
                    tArea.value = sec.text || '';
                    tArea.addEventListener('input', function () {
                        sec.text = tArea.value;
                        preview.pushField(key, 'text', tArea.value);
                        editor.scheduleSave(false);
                    });
                    body.appendChild(makeField('Text', tArea));
                }

                if (key === 'hero' || key === 'about' || key === 'enquiry') {
                    var bLbl = document.createElement('input');
                    bLbl.type = 'text'; bLbl.className = 'form-control form-control-sm'; bLbl.maxLength = 60;
                    bLbl.value = sec.button_label || '';
                    bLbl.addEventListener('input', function () {
                        sec.button_label = bLbl.value;
                        preview.pushField(key, 'button_label', bLbl.value);
                        editor.scheduleSave(false);
                    });
                    body.appendChild(makeField('Button label', bLbl));

                    var bLink = document.createElement('input');
                    bLink.type = 'text'; bLink.className = 'form-control form-control-sm'; bLink.maxLength = 300;
                    bLink.placeholder = 'https://, wa.me/..., or /path';
                    bLink.value = sec.button_link || '';
                    bLink.addEventListener('input', function () { sec.button_link = bLink.value; editor.scheduleSave(false); });
                    body.appendChild(makeField('Button link', bLink));
                }

                if (key === 'hero' || key === 'about') {
                    var imgRow = document.createElement('div');
                    imgRow.className = 'd-flex gap-2';
                    var upBtn2 = document.createElement('button');
                    upBtn2.type = 'button';
                    upBtn2.className = 'btn mp-btn-outline btn-sm flex-grow-1 js-pe-upload-trigger';
                    upBtn2.setAttribute('data-target-type', 'section');
                    upBtn2.setAttribute('data-target-key', key);
                    upBtn2.textContent = sec.image ? 'Replace & crop image' : 'Upload & crop image';
                    imgRow.appendChild(upBtn2);
                    body.appendChild(imgRow);

                    if (sec.image) {
                        var fBox = document.createElement('div');
                        fBox.className = 'mp-pe-focal-box';
                        var fImg = document.createElement('img');
                        fImg.src = sec.image;
                        fImg.alt = 'Focal point preview';
                        var dot = document.createElement('span');
                        dot.className = 'mp-pe-focal-dot';
                        dot.style.left = (sec.focal_x || 50) + '%';
                        dot.style.top = (sec.focal_y || 50) + '%';
                        fBox.appendChild(fImg);
                        fBox.appendChild(dot);
                        fBox.addEventListener('click', function (e) {
                            var rect = fBox.getBoundingClientRect();
                            var fx = Math.max(0, Math.min(100, Math.round(((e.clientX - rect.left) / rect.width) * 100)));
                            var fy = Math.max(0, Math.min(100, Math.round(((e.clientY - rect.top) / rect.height) * 100)));
                            sec.focal_x = fx; sec.focal_y = fy;
                            dot.style.left = fx + '%'; dot.style.top = fy + '%';
                            preview.pushField(key, 'image', sec.image, fx, fy);
                            editor.scheduleSave(false);
                        });
                        body.appendChild(makeField('Image focal point (click)', fBox));
                    }
                }

                if (key === 'hero' && window.ZyvoraSlides) {
                    window.ZyvoraSlides.render(sec, makeField, body);
                }

                var resetBtn = document.createElement('button');
                resetBtn.type = 'button';
                resetBtn.className = 'btn btn-sm btn-link text-danger p-0 text-start';
                resetBtn.textContent = 'Reset section to default';
                resetBtn.addEventListener('click', function () {
                    fetch('/dashboard/page/reset-section', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': editor.state.csrfToken },
                        body: JSON.stringify({ csrf_token: editor.state.csrfToken, section_key: key })
                    }).then(function (r) { return r.json(); }).then(function (data) {
                        if (!data || !data.ok) { editor.showError((data && data.error) || 'Reset failed.'); return; }
                        editor.pushUndo();
                        editor.state.draft = data.draft;
                        editor.state.revision = data.revision;
                        renderSections();
                        preview.reload();
                    });
                });
                body.appendChild(resetBtn);
                card.appendChild(body);
            }

            sectionsEl.appendChild(card);
        });
    }

    function renderVersionsModal() {
        if (!versionsList) return;
        while (versionsList.firstChild) versionsList.removeChild(versionsList.firstChild);
        var list = editor.state.versions || [];
        if (list.length === 0) {
            var p = document.createElement('p');
            p.className = 'text-muted small mb-0';
            p.textContent = 'No published snapshots yet. Click Publish to save your first version.';
            versionsList.appendChild(p);
            return;
        }
        list.forEach(function (ver) {
            var row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between gap-2 p-2 border rounded-3';
            var info = document.createElement('div');
            var name = document.createElement('div');
            name.className = 'fw-semibold small';
            name.textContent = 'Version ' + ver.version_number;
            var ts = document.createElement('div');
            ts.className = 'text-muted';
            ts.style.fontSize = '0.75rem';
            ts.textContent = ver.created_at;
            info.appendChild(name);
            info.appendChild(ts);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn mp-btn-outline btn-sm';
            btn.textContent = 'Restore';
            btn.addEventListener('click', function () {
                fetch('/dashboard/page/restore', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': editor.state.csrfToken },
                    body: JSON.stringify({ csrf_token: editor.state.csrfToken, version_id: ver.id })
                }).then(function (r) { return r.json(); }).then(function (data) {
                    if (!data || !data.ok) { editor.showError((data && data.error) || 'Could not restore version.'); return; }
                    editor.pushUndo();
                    editor.state.draft = data.draft;
                    editor.state.revision = data.revision;
                    syncStyleInputs();
                    renderSections();
                    preview.reload();
                    if (window.ZyvoraModal) window.ZyvoraModal.close('mp-pe-modal-versions');
                    editor.setStatus('Restored v' + data.version_number, false);
                });
            });
            row.appendChild(info);
            row.appendChild(btn);
            versionsList.appendChild(row);
        });
    }

    document.querySelectorAll('.js-pe-open-versions').forEach(function (btn) {
        btn.addEventListener('click', function () {
            renderVersionsModal();
            if (window.ZyvoraModal) window.ZyvoraModal.open('mp-pe-modal-versions');
        });
    });

    document.querySelectorAll('.js-pe-preset-pick').forEach(function (btn) {
        btn.addEventListener('click', function () {
            pendingPresetKey = btn.getAttribute('data-preset-key') || '';
            var lbl = document.getElementById('mp-pe-preset-name');
            if (lbl) lbl.textContent = btn.getAttribute('data-preset-label') || 'this preset';
            if (window.ZyvoraModal) window.ZyvoraModal.open('mp-pe-modal-preset');
        });
    });

    var confirmPreset = document.getElementById('mp-pe-preset-confirm');
    if (confirmPreset) {
        confirmPreset.addEventListener('click', function () {
            if (!pendingPresetKey || confirmPreset.disabled) return;
            var origLabel = confirmPreset.textContent;
            confirmPreset.disabled = true;
            confirmPreset.textContent = 'Applying...';
            fetch('/dashboard/page/preset', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': editor.state.csrfToken },
                body: JSON.stringify({ csrf_token: editor.state.csrfToken, preset_key: pendingPresetKey })
            }).then(function (r) {
                return r.json().catch(function () { return { ok: false, error: 'Server returned an unexpected response (' + r.status + ').' }; });
            }).then(function (data) {
                if (!data || !data.ok) {
                    if (window.ZyvoraModal) window.ZyvoraModal.close('mp-pe-modal-preset');
                    editor.showError((data && data.error) || 'Could not apply preset.');
                    return;
                }
                editor.pushUndo();
                editor.state.draft = data.draft;
                editor.state.revision = data.revision;
                syncStyleInputs();
                renderSections();
                preview.pushStyleTokens();
                preview.reload();
                if (window.ZyvoraModal) window.ZyvoraModal.close('mp-pe-modal-preset');
                editor.setStatus('Applied ' + data.preset_label, false);
            }).catch(function () {
                if (window.ZyvoraModal) window.ZyvoraModal.close('mp-pe-modal-preset');
                editor.showError('Network error while applying preset. Please try again.');
            }).finally(function () {
                confirmPreset.disabled = false;
                confirmPreset.textContent = origLabel;
            });
        });
    }

    document.addEventListener('mp:draft-replaced', function () { syncStyleInputs(); renderSections(); });
    document.addEventListener('mp:section-selected', renderSections);
    document.addEventListener('mp:versions-updated', renderVersionsModal);

    syncStyleInputs();
    renderSections();
})();
