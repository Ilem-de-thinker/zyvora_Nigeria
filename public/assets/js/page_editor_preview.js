/* Page editor live preview postMessage controller, device toggle, tabs, and mobile bottom sheet. */
(function () {
    'use strict';

    var editor = window.ZyvoraEditor;
    if (!editor) return;

    var iframe = document.getElementById('mp-pe-iframe');
    var frameWrap = document.getElementById('mp-pe-frame-wrap');
    var panel = document.getElementById('mp-pe-panel');
    var sheetToggle = document.getElementById('mp-pe-sheet-toggle');
    var origin = window.location.origin;

    var TONES = {
        light: { bg: '#ffffff', surface: '#f8f8f7', alt: '#f2f2f0', border: '#e5e5e2' },
        soft_grey: { bg: '#f2f3f2', surface: '#ffffff', alt: '#e8eae8', border: '#d7dbd7' },
        warm: { bg: '#f7f5f0', surface: '#ffffff', alt: '#efece5', border: '#e2ddd3' }
    };
    var FONTS = {
        classic: ['"Lora", Georgia, serif', '"Plus Jakarta Sans", sans-serif'],
        modern: ['"Plus Jakarta Sans", sans-serif', '"Plus Jakarta Sans", sans-serif'],
        minimal: ['"Manrope", sans-serif', '"Manrope", sans-serif'],
        editorial: ['"Newsreader", Georgia, serif', '"Plus Jakarta Sans", sans-serif']
    };
    var RADII = { sharp: ['2px', '4px'], soft: ['8px', '14px'], round: ['14px', '22px'] };
    var PADS = {
        compact: 'clamp(2.25rem, 4vw, 3.25rem)',
        comfortable: 'clamp(3rem, 6vw, 5rem)',
        airy: 'clamp(4.25rem, 8vw, 6.5rem)'
    };

    function luminance(hex) {
        if (!/^#[0-9a-f]{6}$/i.test(hex)) return 0.5;
        var ch = [1, 3, 5].map(function (i) {
            var c = parseInt(hex.slice(i, i + 2), 16) / 255;
            return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * ch[0] + 0.7152 * ch[1] + 0.0722 * ch[2];
    }

    function contrast(a, b) {
        var l1 = luminance(a), l2 = luminance(b);
        return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
    }

    function shiftHex(hex, amount) {
        if (!/^#[0-9a-f]{6}$/i.test(hex)) return hex;
        var r = parseInt(hex.slice(1, 3), 16), g = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
        var f = Math.min(1, Math.abs(amount));
        if (amount >= 0) {
            r = Math.round(r + (255 - r) * f); g = Math.round(g + (255 - g) * f); b = Math.round(b + (255 - b) * f);
        } else {
            r = Math.round(r * (1 - f)); g = Math.round(g * (1 - f)); b = Math.round(b * (1 - f));
        }
        return '#' + [r, g, b].map(function (n) { return Math.max(0, Math.min(255, n)).toString(16).padStart(2, '0'); }).join('');
    }

    function ensureReadableAccent(accent, bg, minRatio) {
        if (!/^#[0-9a-f]{6}$/i.test(accent)) return luminance(bg) < 0.4 ? '#f4f4f2' : '#141414';
        if (contrast(accent, bg) >= minRatio) return accent;
        var dir = luminance(bg) < 0.4 ? 1 : -1;
        for (var i = 1; i <= 18; i++) {
            var cand = shiftHex(accent, dir * i * 0.055);
            if (contrast(cand, bg) >= minRatio) return cand;
        }
        return luminance(bg) < 0.4 ? '#f4f4f2' : '#141414';
    }

    function pickInk(bg) {
        return contrast(bg, '#111111') >= contrast(bg, '#ffffff') ? '#111111' : '#ffffff';
    }

    function postToPreview(msg) {
        if (!iframe || !iframe.contentWindow) return;
        iframe.contentWindow.postMessage(msg, origin);
    }

    function syncMiniPreviews(vars) {
        document.querySelectorAll('.js-pe-mini').forEach(function (el) {
            el.style.setProperty('--mini-bg', vars['--sf-bg']);
            el.style.setProperty('--mini-surface', vars['--sf-surface']);
            el.style.setProperty('--mini-alt', vars['--sf-bg-alt']);
            el.style.setProperty('--mini-ink', vars['--sf-ink']);
            el.style.setProperty('--mini-border', vars['--sf-border']);
            el.style.setProperty('--mini-accent', vars['--sf-accent']);
            el.style.setProperty('--mini-on-accent', vars['--sf-on-accent']);
            el.style.setProperty('--mini-accent-text', vars['--sf-accent-text']);
        });
    }

    function pushStyleTokens() {
        var st = editor.state.draft.style || {};
        var allowedThemes = [
            'store_editorial', 'store_luxe', 'store_bold_street', 'store_minimal', 'store_artisan', 'store_tech',
            'biz_consultancy', 'biz_creative', 'biz_wellness', 'biz_local_pro',
            'store_swiss', 'store_motion', 'store_botanical',
            'biz_executive', 'biz_atelier', 'biz_kinetic', 'biz_modern',
            'editorial', 'noir', 'swiss', 'horizon'
        ];
        var themeVariant = String(st.theme_variant || 'store_editorial');
        if (allowedThemes.indexOf(themeVariant) === -1) themeVariant = 'editorial';

        // Exact merchant accent — NEVER mutated!
        var accent = /^#[0-9a-f]{6}$/i.test(st.brand_color || '') ? st.brand_color.toLowerCase() : '#1f2933';
        var onAccent = pickInk(accent);

        var legacyDark = ['noir', 'store_motion', 'biz_kinetic'];
        var colorMode = (st.color_mode === 'dark' || st.color_mode === 'light')
            ? st.color_mode
            : (legacyDark.indexOf(themeVariant) !== -1 ? 'dark' : 'light');

        var DARK_PALETTES = {
            store_editorial: ['#11100e', '#1a1815', '#161411', '#312c26', '#f4f0e8', '#b7afa3'],
            store_luxe:      ['#0c0b0a', '#141210', '#1a1815', '#2f2b26', '#f5f1ea', '#b2aaa0'],
            store_bold_street: ['#0a0a0a', '#141414', '#1b1b1b', '#383838', '#f8f8f5', '#b5b5ae'],
            store_minimal:   ['#101113', '#17191c', '#1e2024', '#2c3036', '#f4f5f7', '#a2a8b2'],
            store_artisan:   ['#15120f', '#1f1b16', '#26211b', '#3c342b', '#f6efe4', '#b8ab98'],
            store_tech:      ['#0a0e14', '#121821', '#18202c', '#2b3648', '#eef3f8', '#99a8bb'],
            biz_consultancy: ['#0b1220', '#111b2e', '#16233a', '#2a3a54', '#f1f5f9', '#9fb0c7'],
            biz_executive:   ['#0b1220', '#111b2e', '#16233a', '#2a3a54', '#f1f5f9', '#9fb0c7'],
            biz_creative:    ['#0e0d11', '#17151c', '#1e1b24', '#332e3c', '#f5f2f8', '#aea6ba'],
            biz_kinetic:     ['#0e0d11', '#17151c', '#1e1b24', '#332e3c', '#f5f2f8', '#aea6ba'],
            biz_wellness:    ['#101412', '#171d19', '#1e2620', '#313d35', '#f1f4f1', '#a4b2a8'],
            biz_local_pro:   ['#101214', '#181c20', '#20252b', '#38404a', '#f5f6f7', '#a8b0ba'],
            biz_atelier:     ['#11100e', '#1a1815', '#161411', '#312c26', '#f4f0e8', '#b7afa3']
        };
        var LIGHT_PALETTES = {
            store_luxe:        ['#faf9f7', '#ffffff', '#f1eee8', '#ded9d0', '#171512', '#625c53'],
            store_bold_street: ['#f6f6f2', '#ffffff', '#ebebe4', '#141414', '#0e0e0e', '#454540'],
            store_minimal:     ['#ffffff', '#ffffff', '#f4f5f6', '#e2e5e9', '#111214', '#575c65'],
            store_swiss:       ['#ffffff', '#ffffff', '#f5f6f7', '#e2e5e9', '#111214', '#575c65'],
            store_artisan:     ['#f9f3ea', '#fffdf9', '#efe4d4', '#e0d1bb', '#231b14', '#665848'],
            store_tech:        ['#f3f5f8', '#ffffff', '#e8ecf2', '#d2dae5', '#0e141b', '#4d5b6c'],
            biz_consultancy:   ['#ffffff', '#f8fafc', '#f1f5f9', '#dce3ec', '#0f172a', '#475569'],
            biz_executive:     ['#ffffff', '#f8fafc', '#f1f5f9', '#dce3ec', '#0f172a', '#475569'],
            biz_creative:      ['#f7f5f2', '#ffffff', '#edeae4', '#d7d1c7', '#141217', '#5a5462'],
            biz_wellness:      ['#f4f6f3', '#fbfcfa', '#e8ede6', '#d4ddd1', '#1b241d', '#556358'],
            biz_local_pro:     ['#f6f7f8', '#ffffff', '#eaedf0', '#cfd5dc', '#111418', '#4e5660']
        };

        var bg, surface, bgAlt, border, textInk, textMuted;
        if (colorMode === 'dark') {
            var dp = DARK_PALETTES[themeVariant] || ['#0d0d0b', '#161613', '#121210', '#2d2a24', '#f4efe6', '#b0a89b'];
            bg = dp[0]; surface = dp[1]; bgAlt = dp[2]; border = dp[3]; textInk = dp[4]; textMuted = dp[5];
        } else {
            var lp = LIGHT_PALETTES[themeVariant];
            if (lp) {
                bg = lp[0]; surface = lp[1]; bgAlt = lp[2]; border = lp[3]; textInk = lp[4]; textMuted = lp[5];
            } else {
                var tone = TONES[st.bg_tone] || TONES.warm;
                bg = tone.bg; surface = tone.surface; bgAlt = tone.alt; border = tone.border;
                textInk = '#161513'; textMuted = '#5c5851';
            }
        }

        var accentText = ensureReadableAccent(accent, bg, 4.5);
        var btnRatio = contrast(accent, onAccent);
        var note = document.getElementById('pe-contrast-note');
        if (note) {
            note.textContent = 'Button keeps exact ' + accent.toUpperCase() + ' (' + btnRatio.toFixed(1) + ':1 text).' +
                (accentText !== accent ? ' Links use ' + accentText.toUpperCase() + ' for readability.' : '');
        }

        var THEME_FONTS = {
            store_editorial:   ['"Fraunces", "Newsreader", Georgia, serif', '"Source Sans 3", "Plus Jakarta Sans", sans-serif'],
            store_luxe:        ['"Cormorant Garamond", Georgia, serif', '"Jost", "Plus Jakarta Sans", sans-serif'],
            store_bold_street: ['"Anton", Impact, sans-serif', '"Space Grotesk", "Plus Jakarta Sans", sans-serif'],
            store_minimal:     ['"Inter Tight", "Plus Jakarta Sans", sans-serif', '"Inter Tight", "Plus Jakarta Sans", sans-serif'],
            store_artisan:     ['"Lora", Georgia, serif', '"Nunito Sans", "Plus Jakarta Sans", sans-serif'],
            store_tech:        ['"Space Grotesk", "Plus Jakarta Sans", sans-serif', '"IBM Plex Sans", "Plus Jakarta Sans", sans-serif'],
            biz_consultancy:   ['"Libre Baskerville", Georgia, serif', '"Public Sans", "Plus Jakarta Sans", sans-serif'],
            biz_creative:      ['"Syne", "Plus Jakarta Sans", sans-serif', '"Manrope", "Plus Jakarta Sans", sans-serif'],
            biz_wellness:      ['"Newsreader", Georgia, serif', '"Mulish", "Plus Jakarta Sans", sans-serif'],
            biz_local_pro:     ['"Barlow Condensed", Impact, sans-serif', '"Barlow", "Plus Jakarta Sans", sans-serif']
        };
        var font = THEME_FONTS[themeVariant] || FONTS[st.font_choice] || FONTS.editorial;
        var rad = RADII[st.corner_style] || RADII.soft;
        if (themeVariant === 'store_bold_street' || themeVariant === 'store_luxe') rad = ['0px', '0px'];
        else if (themeVariant === 'store_minimal' || themeVariant === 'store_tech') rad = ['4px', '8px'];
        else if (themeVariant === 'store_artisan' || themeVariant === 'biz_wellness') rad = ['16px', '24px'];
        else if (themeVariant === 'biz_local_pro') rad = ['4px', '6px'];

        var btnRadius = (themeVariant === 'store_bold_street' || themeVariant === 'store_luxe') ? '0px'
            : ((themeVariant === 'store_artisan' || themeVariant === 'biz_wellness' || st.button_style === 'pill') ? '999px' : rad[0]);

        var bgMotif = ['shapes', 'grain', 'lines', 'dots', 'marquee', 'none'].indexOf(String(st.bg_motif || 'shapes')) !== -1 ? String(st.bg_motif || 'shapes') : 'shapes';
        var bgIntensity = ['low', 'medium', 'high'].indexOf(String(st.bg_intensity || 'medium')) !== -1 ? String(st.bg_intensity || 'medium') : 'medium';
        var animLevel = ['off', 'subtle', 'rich'].indexOf(String(st.animation_level || 'subtle')) !== -1 ? String(st.animation_level || 'subtle') : 'subtle';
        var motifOpacity = bgIntensity === 'low' ? '0.07' : (bgIntensity === 'high' ? '0.18' : '0.12');

        var vars = {
            '--sf-accent': accent,
            '--sf-on-accent': onAccent,
            '--sf-accent-text': accentText,
            '--sf-brand': accent,
            '--sf-brand-ink': onAccent,
            '--sf-bg': bg,
            '--sf-surface': surface,
            '--sf-bg-alt': bgAlt,
            '--sf-ink': textInk,
            '--sf-muted': textMuted,
            '--sf-border': border,
            '--sf-font-display': font[0],
            '--sf-font-body': font[1],
            '--sf-radius': rad[0],
            '--sf-radius-lg': rad[1],
            '--sf-btn-radius': btnRadius,
            '--sf-section-pad': PADS[st.spacing_density] || PADS.comfortable,
            '--sf-motif-opacity': motifOpacity
        };
        syncMiniPreviews(vars);
        postToPreview({
            type: 'mp:tokens',
            themeVariant: themeVariant,
            colorMode: colorMode,
            buttonStyle: st.button_style || 'solid',
            bgMotif: bgMotif,
            bgIntensity: bgIntensity,
            animationLevel: animLevel,
            vars: vars
        });
    }

    function pushField(sectionKey, field, value, focalX, focalY) {
        postToPreview({ type: 'mp:field', section: sectionKey, field: field, value: value, focalX: focalX, focalY: focalY });
    }

    function reload() {
        if (!iframe) return;
        iframe.src = editor.state.previewUrl + '?t=' + Date.now();
    }

    function switchTab(tabName) {
        document.querySelectorAll('.js-pe-tab').forEach(function (btn) {
            var active = btn.getAttribute('data-tab') === tabName;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        document.querySelectorAll('.js-pe-pane').forEach(function (pane) {
            pane.classList.toggle('d-none', pane.id !== 'mp-pe-pane-' + tabName);
        });
    }

    document.querySelectorAll('.js-pe-tab').forEach(function (btn) {
        btn.addEventListener('click', function () {
            switchTab(btn.getAttribute('data-tab'));
            if (panel && window.innerWidth <= 900) panel.classList.add('is-sheet-open');
        });
    });

    document.querySelectorAll('.js-pe-device').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.js-pe-device').forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            if (frameWrap) frameWrap.setAttribute('data-device', btn.getAttribute('data-device') || 'desktop');
        });
    });

    var sidebarToggle = document.getElementById('mp-pe-sidebar-toggle');
    var workspace = document.getElementById('mp-pe-workspace');
    if (sidebarToggle && workspace) {
        sidebarToggle.addEventListener('click', function () {
            var collapsed = workspace.classList.toggle('is-panel-collapsed');
            sidebarToggle.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
        });
    }

    if (sheetToggle && panel) {
        sheetToggle.addEventListener('click', function () {
            var open = panel.classList.toggle('is-sheet-open');
            sheetToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    window.addEventListener('message', function (evt) {
        if (evt.origin !== origin) return;
        var msg = evt.data || {};
        if (msg.type === 'mp:select-section' && msg.section) {
            editor.state.selectedKey = String(msg.section);
            switchTab('sections');
            if (panel && window.innerWidth <= 900) panel.classList.add('is-sheet-open');
            document.dispatchEvent(new CustomEvent('mp:section-selected', { detail: { key: editor.state.selectedKey } }));
        }
    });

    if (iframe) {
        iframe.addEventListener('load', function () {
            pushStyleTokens();
            postToPreview({ type: 'mp:highlight', section: editor.state.selectedKey });
        });
    }

    window.ZyvoraPreview = {
        pushStyleTokens: pushStyleTokens,
        pushField: pushField,
        highlight: function (key) { postToPreview({ type: 'mp:highlight', section: key }); },
        reload: reload,
        switchTab: switchTab,
        pickInk: pickInk,
        contrast: contrast
    };
})();
