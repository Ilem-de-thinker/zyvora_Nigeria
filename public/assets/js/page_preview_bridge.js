/* Preview iframe bridge loaded ONLY on /dashboard/page/preview to apply safe same-origin live updates and click-to-select. */
(function () {
    'use strict';

    var origin = window.location.origin;

    function clearHighlight() {
        document.querySelectorAll('[data-mp-section].is-mp-selected').forEach(function (el) {
            el.classList.remove('is-mp-selected');
        });
    }

    function selectSection(key, scroll) {
        clearHighlight();
        var el = document.querySelector('[data-mp-section="' + key + '"]');
        if (!el) return;
        el.classList.add('is-mp-selected');
        if (scroll) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    document.addEventListener('click', function (evt) {
        var sec = evt.target && evt.target.closest ? evt.target.closest('[data-mp-section]') : null;
        if (!sec) return;
        evt.preventDefault();
        var key = sec.getAttribute('data-mp-section') || '';
        if (!key) return;
        selectSection(key, false);
        if (window.parent && window.parent !== window) {
            window.parent.postMessage({ type: 'mp:select-section', section: key }, origin);
        }
    }, true);

    window.addEventListener('message', function (evt) {
        if (evt.origin !== origin) return;
        var msg = evt.data || {};
        if (msg.type === 'mp:tokens' && msg.vars) {
            var root = document.documentElement;
            Object.keys(msg.vars).forEach(function (name) {
                if (name.indexOf('--sf-') === 0) root.style.setProperty(name, String(msg.vars[name]));
            });
            if (msg.buttonStyle) document.body.setAttribute('data-btn-style', String(msg.buttonStyle));
            if (msg.colorMode) {
                var cm = msg.colorMode === 'dark' ? 'dark' : 'light';
                document.body.setAttribute('data-color-mode', cm);
                document.body.classList.toggle('sf-mode-dark', cm === 'dark');
                document.body.classList.toggle('sf-mode-light', cm === 'light');
            }
            if (msg.themeVariant) {
                var tv = String(msg.themeVariant);
                document.body.setAttribute('data-theme-variant', tv);
                ['store_editorial', 'store_luxe', 'store_bold_street', 'store_minimal', 'store_artisan', 'store_tech',
                 'biz_consultancy', 'biz_creative', 'biz_wellness', 'biz_local_pro',
                 'store_swiss', 'store_motion', 'store_botanical',
                 'biz_executive', 'biz_atelier', 'biz_kinetic', 'biz_modern',
                 'editorial', 'noir', 'swiss', 'horizon'].forEach(function (name) {
                    document.body.classList.toggle('sf-theme-' + name, name === tv);
                });
            }
            if (msg.animationLevel) {
                var al = String(msg.animationLevel);
                ['off', 'subtle', 'rich'].forEach(function (name) {
                    document.body.classList.toggle('sf-anim-' + name, name === al);
                });
            }
            if (msg.bgMotif) {
                var motif = String(msg.bgMotif);
                var layer = document.querySelector('.sf-bg-layer');
                if (motif === 'none') {
                    if (layer && layer.parentNode) layer.parentNode.removeChild(layer);
                } else {
                    if (!layer) {
                        layer = document.createElement('div');
                        layer.className = 'sf-bg-layer';
                        layer.setAttribute('aria-hidden', 'true');
                        document.body.insertBefore(layer, document.body.firstChild);
                    }
                    ['shapes', 'grain', 'lines', 'dots', 'marquee'].forEach(function (name) {
                        layer.classList.toggle('sf-motif-' + name, name === motif);
                    });
                    while (layer.firstChild) layer.removeChild(layer.firstChild);
                    if (motif === 'shapes') {
                        ['0.06', '-0.04', '0.09'].forEach(function (p, i) {
                            var sh = document.createElement('div');
                            sh.className = 'sf-shape sf-s' + (i + 1);
                            sh.setAttribute('data-parallax', p);
                            layer.appendChild(sh);
                        });
                    } else if (motif === 'marquee') {
                        var track = document.createElement('div');
                        track.className = 'sf-bg-marquee-track';
                        var brandName = (window.SF_CONFIG && window.SF_CONFIG.storeName) ? String(window.SF_CONFIG.storeName) : document.title;
                        track.textContent = (brandName + ' · ').repeat(10);
                        layer.appendChild(track);
                    }
                }
            }
        } else if (msg.type === 'mp:highlight' && msg.section) {
            selectSection(String(msg.section), false);
        } else if (msg.type === 'mp:field' && msg.section && msg.field) {
            var container = document.querySelector('[data-mp-section="' + msg.section + '"]');
            if (!container) return;
            var target = container.getAttribute('data-mp-field') === msg.field
                ? container
                : container.querySelector('[data-mp-field="' + msg.field + '"]');
            if (!target) return;
            if (msg.field === 'image' && target.tagName === 'IMG') {
                if (msg.value) target.setAttribute('src', String(msg.value));
                if (typeof msg.focalX === 'number' && typeof msg.focalY === 'number') {
                    target.style.objectPosition = msg.focalX + '% ' + msg.focalY + '%';
                }
            } else {
                // Always use textContent so merchant HTML/script input renders strictly as harmless text.
                target.textContent = String(msg.value || '');
            }
        }
    });
})();
