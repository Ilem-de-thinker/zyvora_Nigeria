/**
 * Zyvora Browser-Side Image Resizer.
 * Resizes images selected in any <input type="file" data-mp-resize> before upload
 * so merchants on slower Nigerian mobile networks upload crisp, lightweight files.
 */
(function () {
    const MAX_DIM = 1400;
    const JPEG_QUALITY = 0.84;

    function resizeFile(file) {
        return new Promise((resolve) => {
            if (!file.type || !file.type.startsWith('image/') || file.type === 'image/gif') {
                resolve(file);
                return;
            }
            const reader = new FileReader();
            reader.onload = () => {
                const img = new Image();
                img.onload = () => {
                    let { width, height } = img;
                    if (width <= MAX_DIM && height <= MAX_DIM && file.size <= 700 * 1024) {
                        resolve(file);
                        return;
                    }
                    if (width >= height && width > MAX_DIM) {
                        height = Math.round((height * MAX_DIM) / width);
                        width = MAX_DIM;
                    } else if (height > MAX_DIM) {
                        width = Math.round((width * MAX_DIM) / height);
                        height = MAX_DIM;
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) {
                        resolve(file);
                        return;
                    }
                    ctx.drawImage(img, 0, 0, width, height);
                    const outType = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
                    const ext = outType === 'image/png' ? '.png' : '.jpg';
                    canvas.toBlob(
                        (blob) => {
                            if (!blob) {
                                resolve(file);
                                return;
                            }
                            const baseName = file.name.replace(/\.[^.]+$/, '') || 'image';
                            resolve(new File([blob], baseName + ext, { type: outType }));
                        },
                        outType,
                        JPEG_QUALITY
                    );
                };
                img.onerror = () => resolve(file);
                img.src = String(reader.result);
            };
            reader.onerror = () => resolve(file);
            reader.readAsDataURL(file);
        });
    }

    document.addEventListener('change', async (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.hasAttribute('data-mp-resize')) {
            return;
        }
        if (!input.files || input.files.length === 0 || typeof DataTransfer === 'undefined') {
            return;
        }

        const statusId = input.getAttribute('data-mp-resize-status');
        const statusEl = statusId ? document.getElementById(statusId) : null;
        if (statusEl) statusEl.textContent = 'Preparing image...';

        const dt = new DataTransfer();
        const maxFiles = parseInt(input.getAttribute('data-mp-max-files') || '0', 10);
        const list = maxFiles > 0 ? Array.from(input.files).slice(0, maxFiles) : Array.from(input.files);

        for (const file of list) {
            const resized = await resizeFile(file);
            dt.items.add(resized);
        }

        input.files = dt.files;
        if (statusEl) {
            statusEl.textContent = `${dt.files.length} image${dt.files.length === 1 ? '' : 's'} ready to upload.`;
        }
    });
})();
