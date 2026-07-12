/**
 * Mortality photo upload previews and lightbox.
 */
(function () {
    const ACCEPT = ['image/jpeg', 'image/png', 'image/webp'];

    document.querySelectorAll('[data-mortality-upload]').forEach(initUploader);
    initLightbox();

    function initUploader(root) {
        const input = root.querySelector('[data-file-input]');
        const dropzone = root.querySelector('[data-dropzone]');
        const chooseBtn = root.querySelector('[data-choose-images]');
        const gallery = root.querySelector('[data-preview-gallery]');
        const maxFiles = parseInt(root.dataset.maxFiles || '5', 10);
        let selected = [];

        if (!input || !dropzone || !gallery) {
            return;
        }

        chooseBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            input.click();
        });

        dropzone.addEventListener('click', (e) => {
            if (e.target === chooseBtn) {
                return;
            }
            input.click();
        });

        dropzone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                input.click();
            }
        });

        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            addFiles(Array.from(e.dataTransfer?.files || []));
        });

        input.addEventListener('change', () => {
            addFiles(Array.from(input.files || []));
        });

        function addFiles(files) {
            const valid = files.filter((f) => ACCEPT.includes(f.type));
            const merged = selected.concat(valid).slice(0, maxFiles);
            selected = merged;
            syncInput();
            renderPreview();
        }

        function removeAt(index) {
            selected.splice(index, 1);
            syncInput();
            renderPreview();
        }

        function syncInput() {
            const dt = new DataTransfer();
            selected.forEach((file) => dt.items.add(file));
            input.files = dt.files;
        }

        function renderPreview() {
            gallery.innerHTML = '';
            if (!selected.length) {
                gallery.hidden = true;
                return;
            }

            gallery.hidden = false;
            selected.forEach((file, index) => {
                const item = document.createElement('article');
                item.className = 'mortality-gallery__item';

                const thumb = document.createElement('div');
                thumb.className = 'mortality-gallery__thumb mortality-gallery__thumb--static';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = file.name;
                thumb.appendChild(img);

                const meta = document.createElement('div');
                meta.className = 'mortality-gallery__meta';
                meta.innerHTML = `<strong>${escapeHtml(file.name)}</strong><span>Pending upload</span><span>${Math.round(file.size / 1024)} KB</span>`;

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-outline btn-sm mortality-gallery__remove';
                remove.textContent = 'Remove';
                remove.addEventListener('click', () => removeAt(index));

                item.append(thumb, meta, remove);
                gallery.appendChild(item);
            });
        }
    }

    function initLightbox() {
        const lightbox = document.querySelector('[data-lightbox]');
        if (!lightbox) {
            return;
        }

        const image = lightbox.querySelector('[data-lightbox-image]');
        const caption = lightbox.querySelector('[data-lightbox-caption]');

        document.querySelectorAll('[data-lightbox-trigger]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                image.src = trigger.dataset.src || '';
                image.alt = trigger.dataset.caption || 'Mortality photo';
                caption.textContent = trigger.dataset.caption || '';
                lightbox.hidden = false;
                document.body.style.overflow = 'hidden';
            });
        });

        lightbox.querySelectorAll('[data-lightbox-close]').forEach((el) => {
            el.addEventListener('click', close);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !lightbox.hidden) {
                close();
            }
        });

        function close() {
            lightbox.hidden = true;
            image.src = '';
            document.body.style.overflow = '';
        }
    }

    function escapeHtml(value) {
        return value
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;');
    }
})();
