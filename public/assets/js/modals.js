/**
 * Zyvora Reusable Stackable Modal System.
 * Centred dialog on desktop, slide-up sheet on mobile.
 * Opening pushes a layer onto the stack; closing (button, backdrop, Escape) pops only the top layer with exit animation.
 */
(function () {
    const stack = [];
    const baseZ = 1050;
    const exitMs = 220;

    function getModal(id) {
        return id ? document.getElementById(id) : null;
    }

    function openModal(id, triggerEl) {
        const layer = getModal(id);
        if (!layer || stack.includes(layer)) return;

        layer._mpTrigger = triggerEl || document.activeElement;
        const z = baseZ + stack.length * 20;
        layer.style.zIndex = String(z);
        layer.hidden = false;
        layer.setAttribute('aria-hidden', 'false');
        stack.push(layer);
        document.body.classList.add('overflow-hidden');

        // Trigger transition on the next frame so the enter animation runs cleanly.
        requestAnimationFrame(() => {
            layer.classList.add('is-open');
            const focusTarget = layer.querySelector('[data-mp-autofocus], input:not([type="hidden"]), select, textarea, button:not([data-mp-modal-close])');
            if (focusTarget) focusTarget.focus();
        });
    }

    function closeTopModal(specificLayer) {
        if (stack.length === 0) return;
        const top = stack[stack.length - 1];
        if (specificLayer && specificLayer !== top) return;

        stack.pop();
        top.classList.remove('is-open');
        top.setAttribute('aria-hidden', 'true');

        window.setTimeout(() => {
            top.hidden = true;
            top.style.zIndex = '';
            if (top._mpTrigger && typeof top._mpTrigger.focus === 'function') {
                top._mpTrigger.focus();
            }
            if (stack.length === 0) {
                document.body.classList.remove('overflow-hidden');
            }
        }, exitMs);
    }

    function closeModal(id) {
        if (!id) {
            closeTopModal();
            return;
        }
        const layer = getModal(id);
        if (!layer) return;
        const idx = stack.indexOf(layer);
        if (idx === -1) return;
        if (idx === stack.length - 1) {
            closeTopModal(layer);
            return;
        }
        stack.splice(idx, 1);
        layer.classList.remove('is-open');
        layer.setAttribute('aria-hidden', 'true');
        window.setTimeout(() => {
            layer.hidden = true;
            layer.style.zIndex = '';
            if (layer._mpTrigger && typeof layer._mpTrigger.focus === 'function') {
                layer._mpTrigger.focus();
            }
            if (stack.length === 0) {
                document.body.classList.remove('overflow-hidden');
            }
        }, exitMs);
    }

    document.addEventListener('click', (event) => {
        const openTrigger = event.target.closest('[data-mp-modal-open]');
        if (openTrigger) {
            event.preventDefault();
            openModal(openTrigger.getAttribute('data-mp-modal-open'), openTrigger);
            return;
        }

        const closeTrigger = event.target.closest('[data-mp-modal-close]');
        if (closeTrigger) {
            event.preventDefault();
            closeTopModal(closeTrigger.closest('.mp-modal-layer'));
            return;
        }

        if (event.target.classList && event.target.classList.contains('mp-modal-layer')) {
            closeTopModal(event.target);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && stack.length > 0) {
            event.preventDefault();
            closeTopModal();
        }
    });

    const api = {
        open: openModal,
        close: closeModal,
        closeTop: () => closeTopModal(),
        depth: () => stack.length,
    };
    window.ZyvoraModals = api;
    window.ZyvoraModal = api;
})();
