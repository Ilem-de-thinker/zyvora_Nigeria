/* Page editor Hero Carousel Slides Manager (up to 5 slides with crop, focal point, reorder, and delete). */
(function () {
    'use strict';

    var editor = window.ZyvoraEditor;
    if (!editor) return;

    function createInput(type, val, maxLen, placeholder, onChange) {
        var el = document.createElement(type === 'textarea' ? 'textarea' : 'input');
        if (type !== 'textarea') el.type = type;
        if (type === 'textarea') el.rows = 2;
        el.className = 'form-control form-control-sm';
        el.maxLength = maxLen;
        if (placeholder) el.placeholder = placeholder;
        el.value = val || '';
        el.addEventListener('input', function () { onChange(el.value); });
        return el;
    }

    function renderSlidesManager(sec, makeField, container) {
        if (sec.variant !== 'd' && (!Array.isArray(sec.slides) || sec.slides.length === 0)) {
            return;
        }
        if (!Array.isArray(sec.slides)) sec.slides = [];

        var wrap = document.createElement('div');
        wrap.className = 'mp-pe-slides-wrap border-top pt-2 mt-1 d-grid gap-2';

        var hdr = document.createElement('div');
        hdr.className = 'd-flex align-items-center justify-content-between';
        var lbl = document.createElement('span');
        lbl.className = 'small fw-semibold';
        lbl.textContent = 'Carousel slides (' + sec.slides.length + '/5)';
        hdr.appendChild(lbl);

        var addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.className = 'btn mp-btn-outline btn-sm py-0 px-2';
        addBtn.textContent = '+ Add slide';
        addBtn.disabled = sec.slides.length >= 5;
        addBtn.addEventListener('click', function () {
            if (sec.slides.length >= 5) return;
            editor.pushUndo();
            sec.slides.push({
                eyebrow: sec.slides.length === 0 ? 'Featured edition' : 'New collection',
                headline: sec.slides.length === 0 ? (sec.headline || '') : '',
                text: sec.slides.length === 0 ? (sec.text || '') : '',
                button_label: sec.button_label || 'Explore now',
                button_link: sec.button_link || '',
                image: sec.slides.length === 0 ? (sec.image || '') : '',
                focal_x: 50,
                focal_y: 50
            });
            editor.scheduleSave(true);
            document.dispatchEvent(new CustomEvent('mp:draft-replaced'));
        });
        hdr.appendChild(addBtn);
        wrap.appendChild(hdr);

        if (sec.slides.length === 0) {
            var hint = document.createElement('p');
            hint.className = 'small text-muted mb-0';
            hint.textContent = 'No custom slides yet. We auto-build slides from your hero and top items, or add custom slides above.';
            wrap.appendChild(hint);
            container.appendChild(wrap);
            return;
        }

        sec.slides.forEach(function (slide, idx) {
            var box = document.createElement('div');
            box.className = 'mp-pe-slide-card';

            var top = document.createElement('div');
            top.className = 'mp-pe-slide-head';
            var title = document.createElement('strong');
            title.className = 'small flex-grow-1 text-truncate';
            title.textContent = 'Slide ' + (idx + 1) + (slide.headline ? ' — ' + slide.headline : '');
            top.appendChild(title);

            var up = document.createElement('button');
            up.type = 'button'; up.className = 'btn btn-sm btn-link p-0 px-1 text-muted'; up.textContent = '↑';
            up.disabled = idx === 0;
            up.addEventListener('click', function () {
                editor.pushUndo();
                var item = sec.slides.splice(idx, 1)[0];
                sec.slides.splice(idx - 1, 0, item);
                editor.scheduleSave(true);
                document.dispatchEvent(new CustomEvent('mp:draft-replaced'));
            });
            top.appendChild(up);

            var down = document.createElement('button');
            down.type = 'button'; down.className = 'btn btn-sm btn-link p-0 px-1 text-muted'; down.textContent = '↓';
            down.disabled = idx === sec.slides.length - 1;
            down.addEventListener('click', function () {
                editor.pushUndo();
                var item = sec.slides.splice(idx, 1)[0];
                sec.slides.splice(idx + 1, 0, item);
                editor.scheduleSave(true);
                document.dispatchEvent(new CustomEvent('mp:draft-replaced'));
            });
            top.appendChild(down);

            var del = document.createElement('button');
            del.type = 'button'; del.className = 'btn btn-sm btn-link p-0 px-1 text-danger'; del.textContent = '×';
            del.setAttribute('aria-label', 'Delete slide');
            del.addEventListener('click', function () {
                editor.pushUndo();
                sec.slides.splice(idx, 1);
                editor.scheduleSave(true);
                document.dispatchEvent(new CustomEvent('mp:draft-replaced'));
            });
            top.appendChild(del);
            box.appendChild(top);

            var body = document.createElement('div');
            body.className = 'd-grid gap-2 mt-2';

            var imgRow = document.createElement('div');
            imgRow.className = 'd-flex align-items-center gap-2';
            if (slide.image) {
                var thumb = document.createElement('img');
                thumb.className = 'mp-pe-slide-thumb';
                thumb.src = slide.image;
                thumb.alt = '';
                imgRow.appendChild(thumb);
            }
            var upBtn = document.createElement('button');
            upBtn.type = 'button';
            upBtn.className = 'btn mp-btn-outline btn-sm flex-grow-1 js-pe-upload-trigger';
            upBtn.setAttribute('data-target-type', 'slide');
            upBtn.setAttribute('data-target-key', 'hero');
            upBtn.setAttribute('data-target-idx', String(idx));
            upBtn.textContent = slide.image ? 'Replace slide photo' : 'Upload slide photo';
            imgRow.appendChild(upBtn);
            body.appendChild(imgRow);

            body.appendChild(makeField('Eyebrow label', createInput('text', slide.eyebrow, 40, 'New collection', function (v) {
                slide.eyebrow = v; editor.scheduleSave(true);
            })));
            body.appendChild(makeField('Slide headline', createInput('text', slide.headline, 120, 'Headline for slide ' + (idx + 1), function (v) {
                slide.headline = v; editor.scheduleSave(true);
            })));
            body.appendChild(makeField('Slide subtext', createInput('textarea', slide.text, 240, 'Short supporting line...', function (v) {
                slide.text = v; editor.scheduleSave(true);
            })));
            body.appendChild(makeField('Button label', createInput('text', slide.button_label, 40, 'Shop collection', function (v) {
                slide.button_label = v; editor.scheduleSave(true);
            })));
            body.appendChild(makeField('Button link', createInput('text', slide.button_link, 260, '/store/products or https://...', function (v) {
                slide.button_link = v; editor.scheduleSave(true);
            })));

            box.appendChild(body);
            wrap.appendChild(box);
        });

        container.appendChild(wrap);
    }

    window.ZyvoraSlides = { render: renderSlidesManager };
})();
