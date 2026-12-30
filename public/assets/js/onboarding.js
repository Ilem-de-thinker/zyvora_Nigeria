/**
 * Zyvora onboarding helpers: live slug availability check and colour swatch sync.
 * No inline scripts are used so CSP script-src 'self' remains strict.
 */
document.addEventListener('DOMContentLoaded', () => {
    const nameInput = document.getElementById('ob-name');
    const slugInput = document.getElementById('ob-slug');
    const slugStatus = document.getElementById('slug-status');
    let checkTimer = null;
    let userEditedSlug = Boolean(slugInput && slugInput.value.trim() !== '');

    const toSlug = (value) => value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 80);

    const checkSlug = (rawValue) => {
        if (!slugStatus) return;
        const candidate = rawValue.trim();
        if (candidate.length < 3) {
            slugStatus.textContent = 'Use at least 3 letters or numbers.';
            slugStatus.className = 'form-text text-muted';
            return;
        }

        fetch('/onboarding/check-slug?slug=' + encodeURIComponent(candidate), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
        })
            .then((response) => response.json())
            .then((data) => {
                slugStatus.textContent = data.message || '';
                slugStatus.className = data.available
                    ? 'form-text text-success'
                    : 'form-text text-danger';
            })
            .catch(() => {
                slugStatus.textContent = 'Could not check availability right now.';
                slugStatus.className = 'form-text text-muted';
            });
    };

    if (nameInput && slugInput) {
        nameInput.addEventListener('input', () => {
            if (userEditedSlug) return;
            slugInput.value = toSlug(nameInput.value);
            clearTimeout(checkTimer);
            checkTimer = setTimeout(() => checkSlug(slugInput.value), 300);
        });
    }

    if (slugInput) {
        slugInput.addEventListener('input', () => {
            userEditedSlug = true;
            clearTimeout(checkTimer);
            checkTimer = setTimeout(() => checkSlug(slugInput.value), 300);
        });
    }

    const colorInput = document.getElementById('ob-brand-color');
    const colorLabel = document.getElementById('brand-color-label');
    const swatches = document.querySelectorAll('.js-color-swatch');

    swatches.forEach((button) => {
        button.addEventListener('click', () => {
            const hex = button.getAttribute('data-color');
            if (!hex || !colorInput) return;
            colorInput.value = hex;
            if (colorLabel) colorLabel.textContent = hex;
        });
    });

    if (colorInput && colorLabel) {
        colorInput.addEventListener('input', () => {
            colorLabel.textContent = colorInput.value;
        });
    }
});
