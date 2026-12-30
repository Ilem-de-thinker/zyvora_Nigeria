/* Zyvora Auth Interactions — Progressive enhancement only (zero dependencies).
 * Features: password show/hide toggle, live strength meter, confirm-password match hint,
 * 2FA numeric sanitation, dismissible alerts, and double-submit guard.
 */
(function () {
    'use strict';

    // Password visibility toggles
    document.querySelectorAll('[data-za-pw-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-za-pw-toggle');
            var input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            var icon = btn.querySelector('i');
            if (icon) {
                icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
            input.focus({ preventScroll: true });
        });
    });

    // Live password strength indicator
    document.querySelectorAll('[data-za-strength-for]').forEach(function (meter) {
        var inputId = meter.getAttribute('data-za-strength-for');
        var input = inputId ? document.getElementById(inputId) : null;
        var label = meter.querySelector('.za-strength-label');
        if (!input || !label) return;

        function score(val) {
            if (!val) return 0;
            var s = 0;
            if (val.length >= 8) s++;
            if (val.length >= 12) s++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) s++;
            if (/[0-9]/.test(val) || /[^A-Za-z0-9]/.test(val)) s++;
            return Math.min(4, Math.max(1, s));
        }

        var labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
        function update() {
            var lvl = score(input.value);
            meter.setAttribute('data-level', String(lvl));
            label.textContent = labels[lvl] || '';
        }
        input.addEventListener('input', update);
        update();
    });

    // Confirm password match indicator
    document.querySelectorAll('[data-za-match-a]').forEach(function (note) {
        var a = document.getElementById(note.getAttribute('data-za-match-a') || '');
        var b = document.getElementById(note.getAttribute('data-za-match-b') || '');
        if (!a || !b) return;
        function check() {
            if (!b.value) {
                note.textContent = '';
                note.className = 'za-match-note';
                return;
            }
            if (a.value === b.value) {
                note.textContent = 'Passwords match';
                note.className = 'za-match-note is-ok';
            } else {
                note.textContent = 'Passwords do not match yet';
                note.className = 'za-match-note is-err';
            }
        }
        a.addEventListener('input', check);
        b.addEventListener('input', check);
    });

    // 2FA numeric input sanitation
    document.querySelectorAll('[data-za-otp]').forEach(function (inp) {
        inp.addEventListener('input', function () {
            var clean = (inp.value || '').replace(/\D+/g, '').slice(0, 6);
            if (inp.value !== clean) inp.value = clean;
        });
    });

    // Dismissible flash alerts
    document.querySelectorAll('[data-za-dismiss]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alert = btn.closest('.za-alert');
            if (alert) alert.remove();
        });
    });

    // Graceful image fallback (zero broken-image frames)
    document.querySelectorAll('.za-media-img').forEach(function (img) {
        img.addEventListener('error', function () {
            img.classList.add('is-error');
        });
    });

    // Prevent accidental double form submission
    document.querySelectorAll('form[data-za-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type="submit"].za-submit');
            if (!btn || btn.disabled) return;
            var busyText = btn.getAttribute('data-busy-text');
            window.setTimeout(function () {
                btn.disabled = true;
                if (busyText) btn.textContent = busyText;
            }, 0);
        });
    });
})();
