/**
 * Image dropzone: browse, drag-and-drop, and live preview.
 */
(function () {
    const ACCEPT = ['image/jpeg', 'image/png', 'image/webp'];

    document.querySelectorAll('[data-house-photo-upload]').forEach(initUpload);

    function initUpload(root) {
        const input = root.querySelector('[data-file-input]');
        const dropzone = root.querySelector('[data-dropzone]');
        const preview = root.querySelector('.house-photo-dropzone__preview');
        const empty = root.querySelector('[data-empty]');
        const browse = root.querySelector('[data-browse]');

        if (!input || !dropzone || !preview) {
            return;
        }

        const originalSrc = preview.getAttribute('src') || '';
        let objectUrl = null;

        function isDisabled() {
            return input.disabled || dropzone.classList.contains('is-disabled');
        }

        browse?.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (!isDisabled()) {
                input.click();
            }
        });

        dropzone.addEventListener('click', function (e) {
            if (e.target.closest('[data-browse]') || isDisabled()) {
                return;
            }
            e.preventDefault();
            input.click();
        });

        dropzone.addEventListener('keydown', function (e) {
            if (isDisabled()) {
                return;
            }
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                input.click();
            }
        });

        ['dragenter', 'dragover'].forEach(function (evt) {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                if (!isDisabled()) {
                    dropzone.classList.add('is-dragover');
                }
            });
        });

        ['dragleave', 'drop'].forEach(function (evt) {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', function (e) {
            if (isDisabled()) {
                return;
            }
            const file = Array.from(e.dataTransfer?.files || []).find(function (item) {
                return ACCEPT.includes(item.type);
            });
            if (!file) {
                return;
            }
            assignFile(file);
        });

        input.addEventListener('change', function () {
            applyFile(input.files && input.files[0]);
        });

        function assignFile(file) {
            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function applyFile(file) {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }

            if (!file || !ACCEPT.includes(file.type)) {
                if (originalSrc) {
                    preview.src = originalSrc;
                    preview.hidden = false;
                    empty && (empty.hidden = true);
                    dropzone.classList.add('has-preview');
                } else {
                    preview.removeAttribute('src');
                    preview.hidden = true;
                    empty && (empty.hidden = false);
                    dropzone.classList.remove('has-preview');
                }
                return;
            }

            objectUrl = URL.createObjectURL(file);
            preview.hidden = false;
            preview.src = objectUrl;
            preview.alt = file.name;
            empty && (empty.hidden = true);
            dropzone.classList.add('has-preview');
        }
    }
})();
