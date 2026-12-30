/**
 * Purpose: Poll AI jobs, run queued jobs, show floating status indicator under top bar, and wire 'Use AI' buttons.
 * Uses: data-csrf-token on body, window.ZyvoraModal.
 */
(function () {
    'use strict';

    var csrf = document.body.getAttribute('data-csrf-token') || '';
    var bar = document.getElementById('mp-ai-status-bar');
    var pollTimer = null;
    var isRunning = false;

    function postForm(url, body) {
        if (body instanceof FormData) {
            body.append('csrf_token', csrf);
            return fetch(url, { method: 'POST', body: body }).then(function (r) { return r.json(); });
        }
        var params = new URLSearchParams(body || {});
        params.set('csrf_token', csrf);
        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: params.toString()
        }).then(function (r) { return r.json(); });
    }

    function renderIndicator(jobs) {
        if (!bar) { return; }
        bar.innerHTML = '';
        if (!jobs || !jobs.length) {
            bar.classList.add('d-none');
            return;
        }
        bar.classList.remove('d-none');
        var latest = jobs[0];
        var wrap = document.createElement('div');
        wrap.className = 'd-flex flex-wrap align-items-center justify-content-between gap-2 small';

        var label = document.createElement('span');
        if (latest.status === 'queued' || latest.status === 'running') {
            label.textContent = 'AI working: ' + latest.summary + ' (' + latest.status + ')...';
        } else if (latest.status === 'completed') {
            label.textContent = 'AI ready: ' + latest.summary;
        } else {
            label.textContent = 'AI could not finish: ' + (latest.error || latest.summary);
        }
        wrap.appendChild(label);

        if (latest.status === 'completed' && latest.url) {
            var link = document.createElement('a');
            link.href = latest.url;
            link.className = 'fw-semibold text-decoration-none';
            link.textContent = 'Review results →';
            wrap.appendChild(link);
        }
        bar.appendChild(wrap);
    }

    function runNextIfNeeded() {
        if (isRunning) { return; }
        isRunning = true;
        postForm('/dashboard/ai/jobs/run-next', {})
            .catch(function () { return null; })
            .finally(function () {
                isRunning = false;
                checkStatus();
            });
    }

    function checkStatus() {
        if (!bar) { return; }
        fetch('/dashboard/ai/jobs/status')
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || !data.ok) { return; }
                renderIndicator(data.jobs || []);
                if (data.has_queued) {
                    runNextIfNeeded();
                    schedulePoll(2000);
                } else {
                    var active = (data.jobs || []).some(function (j) { return j.status === 'running'; });
                    if (active) { schedulePoll(2500); }
                }
            })
            .catch(function () { /* keep UI quiet */ });
    }

    function schedulePoll(ms) {
        if (pollTimer) { clearTimeout(pollTimer); }
        pollTimer = setTimeout(checkStatus, ms);
    }

    // Wire 'Use AI' draft modal form
    var aiForm = document.getElementById('mp-ai-draft-form');
    if (aiForm) {
        aiForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var statusEl = document.getElementById('mp-ai-draft-feedback');
            var submitBtn = aiForm.querySelector('button[type="submit"]');
            if (submitBtn) { submitBtn.disabled = true; }
            if (statusEl) { statusEl.textContent = 'Queuing AI job...'; }

            postForm('/dashboard/ai/drafts/start', new FormData(aiForm))
                .then(function (data) {
                    if (!data.ok) {
                        if (statusEl) { statusEl.textContent = data.error || 'Could not start AI job.'; }
                        return;
                    }
                    aiForm.reset();
                    if (statusEl) { statusEl.textContent = ''; }
                    if (window.ZyvoraModal) { window.ZyvoraModal.close('mp-modal-ai-draft'); }
                    checkStatus();
                })
                .catch(function () {
                    if (statusEl) { statusEl.textContent = 'Network error. Please retry.'; }
                })
                .finally(function () {
                    if (submitBtn) { submitBtn.disabled = false; }
                });
        });
    }

    // Wire AI auto-categories trigger
    document.addEventListener('click', function (event) {
        var catBtn = event.target.closest('.js-mp-ai-categories');
        if (catBtn) {
            catBtn.disabled = true;
            postForm('/dashboard/ai/categories/suggest', {})
                .then(function (data) {
                    if (!data.ok && bar) {
                        bar.classList.remove('d-none');
                        bar.textContent = data.error || 'Could not queue auto-categories.';
                        return;
                    }
                    checkStatus();
                })
                .finally(function () { catBtn.disabled = false; });
            return;
        }

        // Wire 'Write with AI' description button inside product/service edit modal
        var descBtn = event.target.closest('.js-mp-ai-describe');
        if (descBtn) {
            var nameId = descBtn.getAttribute('data-name-input');
            var targetId = descBtn.getAttribute('data-target-textarea');
            var nameEl = nameId ? document.getElementById(nameId) : null;
            var targetEl = targetId ? document.getElementById(targetId) : null;
            if (!nameEl || !targetEl || !nameEl.value.trim()) {
                return;
            }
            descBtn.disabled = true;
            var oldText = descBtn.textContent;
            descBtn.textContent = 'Writing...';
            postForm('/dashboard/ai/describe', { name: nameEl.value.trim(), notes: targetEl.value.trim() })
                .then(function (data) {
                    if (data.ok && data.description) {
                        targetEl.value = data.description;
                    }
                })
                .finally(function () {
                    descBtn.disabled = false;
                    descBtn.textContent = oldText;
                });
        }
    });

    checkStatus();
})();
