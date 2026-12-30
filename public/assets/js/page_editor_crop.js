/* Lightweight browser image crop & upload tool (aspect presets + zoom + canvas resize) posting to /dashboard/page/upload. */
(function () {
    'use strict';

    var editor = window.ZyvoraEditor;
    if (!editor) return;

    var fileInput = document.getElementById('mp-pe-crop-file');
    var aspectSelect = document.getElementById('mp-pe-crop-aspect');
    var zoomInput = document.getElementById('mp-pe-crop-zoom');
    var canvas = document.getElementById('mp-pe-crop-canvas');
    var uploadBtn = document.getElementById('mp-pe-crop-upload');
    var ctx = canvas ? canvas.getContext('2d') : null;

    var loadedImg = null;
    var activeTarget = null;

    function getAspect() {
        var val = (aspectSelect && aspectSelect.value) || '16/9';
        var parts = val.split('/');
        return (parseFloat(parts[0]) || 16) / (parseFloat(parts[1]) || 9);
    }

    function drawPreview() {
        if (!loadedImg || !canvas || !ctx) return;
        var ratio = getAspect();
        var outW = 1200;
        var outH = Math.round(outW / ratio);
        canvas.width = outW;
        canvas.height = outH;

        var zoom = parseFloat((zoomInput && zoomInput.value) || '1') || 1;
        var imgRatio = loadedImg.width / loadedImg.height;
        var srcW, srcH;
        if (imgRatio > ratio) {
            srcH = loadedImg.height / zoom;
            srcW = srcH * ratio;
        } else {
            srcW = loadedImg.width / zoom;
            srcH = srcW / ratio;
        }
        var sx = (loadedImg.width - srcW) / 2;
        var sy = (loadedImg.height - srcH) / 2;
        ctx.clearRect(0, 0, outW, outH);
        ctx.drawImage(loadedImg, sx, sy, srcW, srcH, 0, 0, outW, outH);
    }

    function openCropper(targetType, targetKey, targetIdx) {
        activeTarget = { type: targetType, key: targetKey, idx: targetIdx };
        loadedImg = null;
        if (fileInput) fileInput.value = '';
        if (zoomInput) zoomInput.value = '1';
        if (uploadBtn) uploadBtn.disabled = true;
        if (canvas && ctx) { canvas.width = 320; canvas.height = 180; ctx.clearRect(0, 0, 320, 180); }
        if (window.ZyvoraModal) window.ZyvoraModal.open('mp-pe-modal-crop');
    }

    document.addEventListener('click', function (evt) {
        var btn = evt.target && evt.target.closest ? evt.target.closest('.js-pe-upload-trigger') : null;
        if (!btn) return;
        var idxAttr = btn.getAttribute('data-target-idx');
        var targetIdx = idxAttr !== null && idxAttr !== '' ? parseInt(idxAttr, 10) : -1;
        openCropper(btn.getAttribute('data-target-type') || 'section', btn.getAttribute('data-target-key') || '', targetIdx);
    });

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            var file = fileInput.files && fileInput.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function (e) {
                var img = new Image();
                img.onload = function () {
                    loadedImg = img;
                    drawPreview();
                    if (uploadBtn) uploadBtn.disabled = false;
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    }
    if (aspectSelect) aspectSelect.addEventListener('change', drawPreview);
    if (zoomInput) zoomInput.addEventListener('input', drawPreview);

    if (uploadBtn) {
        uploadBtn.addEventListener('click', function () {
            if (!loadedImg || !canvas || !activeTarget) return;
            uploadBtn.disabled = true;
            canvas.toBlob(function (blob) {
                if (!blob) { uploadBtn.disabled = false; return; }
                var fd = new FormData();
                fd.append('csrf_token', editor.state.csrfToken);
                fd.append('image', blob, 'page-image.jpg');

                fetch('/dashboard/page/upload', { method: 'POST', body: fd })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        uploadBtn.disabled = false;
                        if (!data || !data.ok || !data.path) {
                            editor.showError((data && data.error) || 'Could not upload image.');
                            return;
                        }
                        editor.pushUndo();
                        if (activeTarget.type === 'setting') {
                            editor.state.draft.settings[activeTarget.key] = data.path;
                            var inp = document.querySelector('[data-setting-key="' + activeTarget.key + '"]');
                            if (inp) inp.value = data.path;
                            editor.scheduleSave(false);
                        } else if (activeTarget.type === 'slide') {
                            var sections = editor.state.draft.sections || [];
                            for (var j = 0; j < sections.length; j++) {
                                if (sections[j].key === activeTarget.key && Array.isArray(sections[j].slides) && sections[j].slides[activeTarget.idx]) {
                                    sections[j].slides[activeTarget.idx].image = data.path;
                                    break;
                                }
                            }
                            editor.scheduleSave(true);
                            document.dispatchEvent(new CustomEvent('mp:draft-replaced'));
                        } else {
                            var sectionsList = editor.state.draft.sections || [];
                            for (var i = 0; i < sectionsList.length; i++) {
                                if (sectionsList[i].key === activeTarget.key) {
                                    sectionsList[i].image = data.path;
                                    break;
                                }
                            }
                            editor.scheduleSave(true);
                            document.dispatchEvent(new CustomEvent('mp:draft-replaced'));
                        }
                        if (window.ZyvoraModal) window.ZyvoraModal.close('mp-pe-modal-crop');
                    })
                    .catch(function () {
                        uploadBtn.disabled = false;
                        editor.showError('Upload failed. Please try again.');
                    });
            }, 'image/jpeg', 0.85);
        });
    }

    window.ZyvoraCrop = { openCropper: openCropper };
})();
