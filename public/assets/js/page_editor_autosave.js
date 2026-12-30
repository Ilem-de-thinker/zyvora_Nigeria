/* Page editor state store, 1.5s debounced autosave, undo/redo stack, revision conflict check, and second-tab warning. */
(function () {
    'use strict';

    var initEl = document.getElementById('mp-pe-initial-state');
    if (!initEl) return;

    var init = JSON.parse(initEl.textContent || '{}');
    var statusEl = document.getElementById('mp-pe-autosave');
    var errEl = document.getElementById('mp-pe-error-banner');
    var undoBtn = document.getElementById('mp-pe-undo');
    var redoBtn = document.getElementById('mp-pe-redo');
    var publishBtn = document.getElementById('mp-pe-publish');
    var tabBanner = document.getElementById('mp-pe-second-tab-banner');

    function clone(obj) { return JSON.parse(JSON.stringify(obj)); }

    var state = {
        businessId: init.businessId || 0,
        type: init.type || 'store',
        revision: init.revision || 1,
        csrfToken: init.csrfToken || '',
        previewUrl: init.previewUrl || '/dashboard/page/preview',
        draft: clone(init.draft || {}),
        allowedSections: init.allowedSections || {},
        versions: init.versions || [],
        selectedKey: 'hero',
        saveTimer: null,
        saving: false,
        dirty: false,
        undoStack: [],
        redoStack: []
    };

    function setStatus(text, isErr) {
        if (!statusEl) return;
        statusEl.textContent = text;
        statusEl.classList.toggle('is-error', !!isErr);
    }

    function showError(msg) {
        if (!errEl) return;
        if (!msg) { errEl.classList.add('d-none'); errEl.textContent = ''; return; }
        errEl.textContent = msg;
        errEl.classList.remove('d-none');
    }

    function updateUndoButtons() {
        if (undoBtn) undoBtn.disabled = state.undoStack.length === 0;
        if (redoBtn) redoBtn.disabled = state.redoStack.length === 0;
    }

    function pushUndo() {
        state.undoStack.push(clone(state.draft));
        if (state.undoStack.length > 30) state.undoStack.shift();
        state.redoStack = [];
        updateUndoButtons();
    }

    function saveDraft(forceStructuralReload) {
        if (state.saveTimer) { clearTimeout(state.saveTimer); state.saveTimer = null; }
        state.saving = true;
        setStatus('Saving…', false);

        return fetch('/dashboard/page/draft', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': state.csrfToken },
            body: JSON.stringify({ csrf_token: state.csrfToken, revision: state.revision, draft: state.draft })
        }).then(function (res) {
            return res.json().then(function (data) { return { status: res.status, data: data }; });
        }).then(function (res) {
            state.saving = false;
            if (res.status === 409) {
                setStatus('Conflict', true);
                showError(res.data.error || 'This page was edited in another tab. Please reload.');
                return false;
            }
            if (!res.data || !res.data.ok) {
                setStatus('Not saved', true);
                showError((res.data && res.data.error) || 'Could not save draft.');
                return false;
            }
            state.revision = res.data.revision;
            state.dirty = false;
            showError('');
            setStatus('Saved', false);
            if (bc) bc.postMessage({ type: 'saved', tabId: tabId, revision: state.revision });
            if (forceStructuralReload && window.ZyvoraPreview) window.ZyvoraPreview.reload();
            return true;
        }).catch(function () {
            state.saving = false;
            setStatus('Offline', true);
            showError('Could not save draft right now.');
            return false;
        });
    }

    function scheduleSave(structural) {
        state.dirty = true;
        setStatus('Unsaved…', false);
        if (state.saveTimer) clearTimeout(state.saveTimer);
        state.saveTimer = setTimeout(function () { saveDraft(!!structural); }, structural ? 350 : 1500);
    }

    function applySnapshot(snap) {
        state.draft = clone(snap);
        scheduleSave(true);
        document.dispatchEvent(new CustomEvent('mp:draft-replaced'));
    }

    function undo() {
        if (state.undoStack.length === 0) return;
        state.redoStack.push(clone(state.draft));
        applySnapshot(state.undoStack.pop());
        updateUndoButtons();
    }

    function redo() {
        if (state.redoStack.length === 0) return;
        state.undoStack.push(clone(state.draft));
        applySnapshot(state.redoStack.pop());
        updateUndoButtons();
    }

    if (undoBtn) undoBtn.addEventListener('click', undo);
    if (redoBtn) redoBtn.addEventListener('click', redo);

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
            if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA')) return;
            e.preventDefault();
            if (e.shiftKey) redo(); else undo();
        } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') {
            if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA')) return;
            e.preventDefault();
            redo();
        }
    });

    if (publishBtn) {
        publishBtn.addEventListener('click', function () {
            publishBtn.disabled = true;
            var savePromise = state.dirty ? saveDraft(false) : Promise.resolve(true);
            savePromise.then(function (ok) {
                if (!ok) { publishBtn.disabled = false; return; }
                setStatus('Publishing…', false);
                return fetch('/dashboard/page/publish', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': state.csrfToken },
                    body: JSON.stringify({ csrf_token: state.csrfToken })
                }).then(function (r) { return r.json(); }).then(function (data) {
                    publishBtn.disabled = false;
                    if (!data || !data.ok) {
                        setStatus('Publish failed', true);
                        showError((data && data.error) || 'Could not publish page.');
                        return;
                    }
                    state.versions = data.versions || state.versions;
                    showError('');
                    setStatus('Published v' + data.version_number, false);
                    document.dispatchEvent(new CustomEvent('mp:versions-updated'));
                });
            }).catch(function () {
                publishBtn.disabled = false;
                setStatus('Publish failed', true);
            });
        });
    }

    // Warn when the same merchant opens this editor in a second browser tab.
    var tabId = String(Date.now()) + '-' + Math.random().toString(16).slice(2);
    var bc = null;
    if (typeof window.BroadcastChannel === 'function') {
        bc = new window.BroadcastChannel('zyvora-editor-' + state.businessId);
        bc.postMessage({ type: 'open', tabId: tabId });
        bc.onmessage = function (evt) {
            var msg = evt.data || {};
            if (msg.tabId === tabId) return;
            if (msg.type === 'open') {
                if (tabBanner) tabBanner.classList.remove('d-none');
                bc.postMessage({ type: 'ack', tabId: tabId });
            } else if (msg.type === 'ack') {
                if (tabBanner) tabBanner.classList.remove('d-none');
            } else if (msg.type === 'saved' && tabBanner) {
                tabBanner.classList.remove('d-none');
            }
        };
    }

    window.ZyvoraEditor = {
        state: state,
        clone: clone,
        pushUndo: pushUndo,
        scheduleSave: scheduleSave,
        saveDraft: saveDraft,
        setStatus: setStatus,
        showError: showError,
        updateUndoButtons: updateUndoButtons
    };
})();
