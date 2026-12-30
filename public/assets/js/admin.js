/**
 * Purpose: Populate admin edit/review modals from data attributes without inline JS handlers.
 * Uses: public/assets/js/modals.js (window.ZyvoraModal.open).
 */
(function () {
    'use strict';

    function setValue(id, value) {
        var el = document.getElementById(id);
        if (el) {
            el.value = value == null ? '' : String(value);
        }
    }

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) {
            el.textContent = value == null ? '' : String(value);
        }
    }

    document.addEventListener('click', function (event) {
        // KYC review modal trigger
        var kycBtn = event.target.closest('[data-admin-kyc-edit]');
        if (kycBtn) {
            event.preventDefault();
            var d = kycBtn.dataset;
            setValue('kyc-review-id', d.id);
            setValue('kyc-review-status', d.status === 'rejected' ? 'rejected' : 'approved');
            setValue('kyc-review-note', d.note || '');
            setText('kyc-review-business', d.business || '');
            setText('kyc-review-doc-meta', (d.docType || '') + ' · ' + (d.idNumber || ''));
            var previewLink = document.getElementById('kyc-review-doc-link');
            if (previewLink) {
                previewLink.setAttribute('href', '/admin/kyc/' + encodeURIComponent(d.id || '') + '/document');
            }
            if (window.ZyvoraModal) {
                window.ZyvoraModal.open('mp-modal-kyc-review');
            }
            return;
        }

        // Plan editor modal trigger
        var planBtn = event.target.closest('[data-admin-plan-edit]');
        if (planBtn) {
            event.preventDefault();
            var p = planBtn.dataset;
            setValue('plan-edit-id', p.id);
            setValue('plan-edit-name', p.name);
            setValue('plan-edit-monthly', p.monthly);
            setValue('plan-edit-yearly', p.yearly);
            setValue('plan-edit-max-items', p.maxItems);
            setValue('plan-edit-max-images', p.maxImages);
            var activeEl = document.getElementById('plan-edit-active');
            if (activeEl) {
                activeEl.checked = p.active === '1';
            }
            setText('plan-edit-code', p.code || '');
            if (window.ZyvoraModal) {
                window.ZyvoraModal.open('mp-modal-plan-edit');
            }
            return;
        }

        // Contact message modal trigger
        var msgBtn = event.target.closest('[data-admin-msg-view]');
        if (msgBtn) {
            event.preventDefault();
            var m = msgBtn.dataset;
            setValue('msg-edit-id', m.id);
            setValue('msg-edit-status', m.status || 'read');
            setText('msg-view-sender', (m.name || '') + ' <' + (m.email || '') + '>');
            setText('msg-view-phone', m.phone || 'No phone provided');
            setText('msg-view-subject', m.subject || '');
            setText('msg-view-body', m.body || '');
            if (window.ZyvoraModal) {
                window.ZyvoraModal.open('mp-modal-msg-view');
            }
            return;
        }

        // Legal page editor modal trigger
        var legalBtn = event.target.closest('[data-admin-legal-edit]');
        if (legalBtn) {
            event.preventDefault();
            var l = legalBtn.dataset;
            setValue('legal-edit-slug', l.slug);
            setValue('legal-edit-title', l.title);
            setValue('legal-edit-content', l.content);
            setText('legal-edit-slug-label', l.slug || '');
            if (window.ZyvoraModal) {
                window.ZyvoraModal.open('mp-modal-legal-edit');
            }
            return;
        }

        // Transaction dispute/refund note modal trigger
        var txBtn = event.target.closest('[data-admin-tx-edit]');
        if (txBtn) {
            event.preventDefault();
            var t = txBtn.dataset;
            setValue('tx-note-id', t.id);
            setText('tx-note-number', t.orderNumber || '');
            setText('tx-note-status', t.status || '');
            setValue('tx-dispute-note', t.dispute || '');
            setValue('tx-refund-note', t.refund || '');
            setValue('tx-admin-note', t.adminNote || '');
            var markRef = document.getElementById('tx-mark-refunded');
            if (markRef) {
                markRef.checked = t.status === 'refunded';
            }
            if (window.ZyvoraModal) {
                window.ZyvoraModal.open('mp-modal-tx-note');
            }
        }
    });
})();
