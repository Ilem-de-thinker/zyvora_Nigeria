/**
 * Purpose: Share modal helper to copy link and render a downloadable PNG share card (SVG -> Canvas -> PNG).
 * Inputs: data attributes on #mp-share-modal (data-store-name, data-store-url, data-tagline, data-qr-url).
 * Outputs: Downloads a 1080x1080 branded PNG card containing the store name, link, and server-generated QR code.
 * Security notes: Escapes XML text entities before building SVG markup; uses same-origin QR SVG endpoint only.
 * Uses: Browser Canvas 2D API, Blob/ObjectURL.
 */
(function () {
    'use strict';

    function escXml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&apos;');
    }

    function downloadPngCard(btn) {
        var name = btn.getAttribute('data-store-name') || 'Zyvora Store';
        var url = btn.getAttribute('data-store-url') || '';
        var tagline = btn.getAttribute('data-tagline') || 'Browse products and order easily on WhatsApp.';
        var qrUrl = btn.getAttribute('data-qr-url') || '/dashboard/share/qr.svg';
        var origLabel = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Generating PNG...';

        fetch(qrUrl, { credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) {
                    throw new Error('Could not load QR code');
                }
                return r.text();
            })
            .then(function (qrSvgRaw) {
                // Strip outer xml/doctype and embed cleanly into a 1080x1080 branded SVG share card.
                var inner = qrSvgRaw.replace(/^[\s\S]*?<svg[^>]*>/i, '').replace(/<\/svg>\s*$/i, '');
                var viewMatch = qrSvgRaw.match(/viewBox="([^"]+)"/i);
                var vb = viewMatch ? viewMatch[1] : '0 0 37 37';

                var cardSvg =
                    '<svg xmlns="http://www.w3.org/2000/svg" width="1080" height="1080" viewBox="0 0 1080 1080">' +
                    '<rect width="1080" height="1080" fill="#f7f5f0"/>' +
                    '<rect x="64" y="64" width="952" height="952" rx="40" fill="#ffffff" stroke="#e3ded5" stroke-width="4"/>' +
                    '<text x="540" y="190" text-anchor="middle" font-family="Georgia, serif" font-size="60" font-weight="600" fill="#171614">' + escXml(name.slice(0, 28)) + '</text>' +
                    '<text x="540" y="252" text-anchor="middle" font-family="Arial, sans-serif" font-size="28" fill="#5b5852">' + escXml(tagline.slice(0, 56)) + '</text>' +
                    '<svg x="300" y="320" width="480" height="480" viewBox="' + escXml(vb) + '">' + inner + '</svg>' +
                    '<rect x="180" y="845" width="720" height="84" rx="42" fill="#1b3d33"/>' +
                    '<text x="540" y="897" text-anchor="middle" font-family="Arial, sans-serif" font-size="28" font-weight="600" fill="#ffffff">' + escXml(url.replace(/^https?:\/\//i, '').slice(0, 44)) + '</text>' +
                    '</svg>';

                var img = new Image();
                var dataUrl = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(cardSvg);

                img.onload = function () {
                    var canvas = document.createElement('canvas');
                    canvas.width = 1080;
                    canvas.height = 1080;
                    var ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, 1080, 1080);

                    var link = document.createElement('a');
                    link.download = 'zyvora-share-card.png';
                    link.href = canvas.toDataURL('image/png');
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    btn.disabled = false;
                    btn.textContent = origLabel;
                };
                img.onerror = function () {
                    btn.disabled = false;
                    btn.textContent = origLabel;
                };
                img.src = dataUrl;
            })
            .catch(function () {
                btn.disabled = false;
                btn.textContent = origLabel;
            });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-mp-share-png');
        if (btn) {
            e.preventDefault();
            downloadPngCard(btn);
        }
    });
})();
