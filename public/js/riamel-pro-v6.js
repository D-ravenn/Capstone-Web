/**
 * Riamel Pro v6 — UI professionalization behaviors
 */
(function () {
    'use strict';

    /* Place breadcrumbs under page title; keep action buttons on the breadcrumb row */
    (function placeBreadcrumbsBelowTitle() {
        const crumbs = document.querySelector('main.content > nav.breadcrumbs');
        const header = document.querySelector('main.content .page-header');
        if (!header) {
            if (crumbs) crumbs.classList.add('breadcrumbs--below-title');
            return;
        }

        header.classList.add('page-header--stacked');

        let meta = header.querySelector(':scope > .page-header-meta');
        if (!meta) {
            meta = document.createElement('div');
            meta.className = 'page-header-meta';
            header.appendChild(meta);
        }

        let toolbar = meta.querySelector(':scope > .page-toolbar')
            || header.querySelector(':scope > .page-toolbar');
        if (!toolbar) {
            toolbar = document.createElement('div');
            toolbar.className = 'page-toolbar';
        }
        if (toolbar.parentElement !== meta) {
            meta.appendChild(toolbar);
        }

        Array.from(header.children).forEach(function (child) {
            if (child === meta || child.classList.contains('page-header__title')) {
                return;
            }
            if (child.matches('a.btn, button.btn, .btn') || child.querySelector(':scope > .btn')) {
                toolbar.appendChild(child);
            }
        });

        if (crumbs && crumbs.parentElement !== meta) {
            meta.insertBefore(crumbs, meta.firstChild);
            crumbs.classList.add('breadcrumbs--below-title');
        }
    })();

    /* Dismissible alerts with auto-hide for success */
    document.querySelectorAll('.alert-success, .alert-error').forEach(function (alert) {
        if (alert.querySelector('.alert-dismiss')) {
            return;
        }

        const dismiss = document.createElement('button');
        dismiss.type = 'button';
        dismiss.className = 'alert-dismiss';
        dismiss.setAttribute('aria-label', 'Dismiss');
        dismiss.innerHTML = '&times;';
        dismiss.addEventListener('click', function () {
            alert.remove();
        });
        alert.appendChild(dismiss);

        if (alert.classList.contains('alert-success')) {
            setTimeout(function () {
                alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-8px)';
                setTimeout(function () {
                    alert.remove();
                }, 400);
            }, 6000);
        }
    });

    /* Confirm on button/link click via data-confirm-* attributes */
    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-confirm-title]');
        if (!trigger || trigger.tagName === 'FORM') {
            return;
        }

        if (trigger.tagName !== 'BUTTON' && trigger.tagName !== 'A') {
            return;
        }

        const form = trigger.closest('form');
        if (!form || form.getAttribute('data-confirm-title')) {
            return;
        }

        e.preventDefault();

        const title = trigger.getAttribute('data-confirm-title');
        const message = trigger.getAttribute('data-confirm-message') || 'This action cannot be undone.';
        const okLabel = trigger.getAttribute('data-confirm-ok') || 'Continue';
        const danger = trigger.hasAttribute('data-confirm-danger');

        const dialog = document.getElementById('riamel-confirm-dialog');
        if (!dialog) {
            if (window.confirm(title + '\n\n' + message)) {
                form.requestSubmit(trigger);
            }
            return;
        }

        const titleEl = dialog.querySelector('[data-confirm-title]');
        const messageEl = dialog.querySelector('[data-confirm-message]');
        const okBtn = dialog.querySelector('[data-confirm-ok]');
        const cancelBtn = dialog.querySelector('[data-confirm-cancel]');

        titleEl.textContent = title;
        messageEl.textContent = message;
        messageEl.hidden = !message;
        okBtn.textContent = okLabel;
        cancelBtn.textContent = 'Cancel';
        okBtn.className = 'btn ' + (danger ? 'btn-danger' : 'btn-primary');

        const extraEl = dialog.querySelector('[data-confirm-extra]');
        if (extraEl) {
            extraEl.innerHTML = '';
            extraEl.hidden = true;
        }

        dialog.hidden = false;
        dialog.classList.add('is-open');
        document.body.classList.add('modal-open');

        function cleanup(result) {
            dialog.classList.remove('is-open');
            dialog.hidden = true;
            document.body.classList.remove('modal-open');
            okBtn.removeEventListener('click', onOk);
            cancelBtn.removeEventListener('click', onCancel);
            dialog.querySelector('[data-confirm-backdrop]')?.removeEventListener('click', onCancel);
            if (result) {
                form.dataset.confirmed = '1';
                form.requestSubmit(trigger);
            }
        }

        function onOk() { cleanup(true); }
        function onCancel() { cleanup(false); }

        okBtn.addEventListener('click', onOk);
        cancelBtn.addEventListener('click', onCancel);
        dialog.querySelector('[data-confirm-backdrop]')?.addEventListener('click', onCancel);
        okBtn.focus();
    });

    /* Table cell truncation tooltips */
    document.querySelectorAll('table.data .cell-truncate').forEach(function (cell) {
        if (cell.scrollWidth > cell.clientWidth) {
            cell.setAttribute('title', cell.textContent.trim());
        }
    });

    /* Standardize inline table action buttons */
    document.querySelectorAll('table.data .table-actions a, table.data .table-actions button').forEach(function (btn) {
        const text = (btn.textContent || '').trim().toLowerCase();
        if (text.includes('view') || text.includes('manage') || text.includes('show')) {
            btn.classList.add('btn-action-view');
        } else if (text.includes('edit')) {
            btn.classList.add('btn-action-edit');
        } else if (text.includes('delete') || text.includes('archive') || text.includes('deactivate') || text.includes('reject') || text.includes('remove')) {
            btn.classList.add('btn-action-delete');
        }
    });

    /* Filter reset confirmation */
    document.querySelectorAll('[data-confirm-reset-filters]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const href = link.href;
            const dialog = document.getElementById('riamel-confirm-dialog');
            if (!dialog) {
                window.location.href = href;
                return;
            }
            const titleEl = dialog.querySelector('[data-confirm-title]');
            const messageEl = dialog.querySelector('[data-confirm-message]');
            const okBtn = dialog.querySelector('[data-confirm-ok]');
            const cancelBtn = dialog.querySelector('[data-confirm-cancel]');

            titleEl.textContent = 'Reset filters?';
            messageEl.textContent = 'This will clear your current filter selections.';
            okBtn.textContent = 'Reset';
            okBtn.className = 'btn btn-primary';
            cancelBtn.textContent = 'Cancel';

            dialog.hidden = false;
            dialog.classList.add('is-open');
            document.body.classList.add('modal-open');

            function done(ok) {
                dialog.classList.remove('is-open');
                dialog.hidden = true;
                document.body.classList.remove('modal-open');
                if (ok) {
                    window.location.href = href;
                }
            }

            okBtn.onclick = function () { done(true); };
            cancelBtn.onclick = function () { done(false); };
        });
    });

    /* Auto-submit filter forms on change (e.g. dashboard filters) */
    document.querySelectorAll('form[data-auto-submit]').forEach(function (form) {
        form.querySelectorAll('select, input[type="month"], input[type="date"]').forEach(function (control) {
            control.addEventListener('change', function () {
                form.submit();
            });
        });
    });

    /* Form submit loading state for all data-loading forms */
    document.querySelectorAll('form[data-loading]').forEach(function (form) {
        if (form.dataset.proV6LoadingBound) {
            return;
        }
        form.dataset.proV6LoadingBound = '1';

        form.addEventListener('submit', function () {
            if (form.dataset.confirmed === '0') {
                return;
            }
            const btn = form.querySelector('[type="submit"]')
                || (form.id
                    ? document.querySelector('button[type="submit"][form="' + form.id + '"]')
                    : null);
            if (btn && !btn.disabled) {
                btn.classList.add('is-loading');
                btn.disabled = true;
                const label = form.getAttribute('data-loading-label') || 'Saving…';
                if (!btn.dataset.originalHtml) {
                    btn.dataset.originalHtml = btn.innerHTML;
                }
                btn.innerHTML = '<span>' + label + '</span>';
            }
        });
    });
})();
