/**
 * Riamel UI Safety — Version 3
 * Confirmation dialogs, unsaved changes guard, session inactivity, password helpers.
 */
(function () {
    'use strict';

    const dialog = document.getElementById('riamel-confirm-dialog');
    const sessionBanner = document.getElementById('session-expiry-banner');

    let confirmCallback = null;
    let idleTimer = null;
    let warnTimer = null;
    let confirmExtraHost = null;

    function clearConfirmExtra() {
        const extraEl = dialog?.querySelector('[data-confirm-extra]');
        if (!extraEl) return;

        while (extraEl.firstChild) {
            const child = extraEl.firstChild;
            if (confirmExtraHost) {
                confirmExtraHost.appendChild(child);
            } else {
                extraEl.removeChild(child);
            }
        }

        extraEl.hidden = true;
        confirmExtraHost = null;
    }

    function openConfirm(options) {
        return new Promise(function (resolve) {
            if (!dialog) {
                resolve(window.confirm((options.title || 'Confirm') + '\n' + (options.message || '')));
                return;
            }

            const titleEl = dialog.querySelector('[data-confirm-title]');
            const messageEl = dialog.querySelector('[data-confirm-message]');
            const okBtn = dialog.querySelector('[data-confirm-ok]');
            const cancelBtn = dialog.querySelector('[data-confirm-cancel]');
            const extraEl = dialog.querySelector('[data-confirm-extra]');

            clearConfirmExtra();

            titleEl.textContent = options.title || 'Are you sure?';
            messageEl.textContent = options.message || '';
            messageEl.hidden = !options.message;
            okBtn.textContent = options.okLabel || 'Confirm';
            cancelBtn.textContent = options.cancelLabel || 'Cancel';

            okBtn.className = 'btn ' + (options.danger ? 'btn-danger' : 'btn-primary');

            if (extraEl && options.extra) {
                confirmExtraHost = options.extraHost || null;
                if (typeof options.extra === 'string') {
                    extraEl.innerHTML = options.extra;
                } else if (options.extra instanceof Node) {
                    extraEl.appendChild(options.extra);
                }
                extraEl.hidden = false;
            }

            confirmCallback = resolve;
            dialog.hidden = false;
            dialog.classList.add('is-open');
            document.body.classList.add('modal-open');
            okBtn.focus();
        });
    }

    function closeConfirm(result) {
        if (!dialog) return;
        clearConfirmExtra();
        dialog.classList.remove('is-open');
        dialog.hidden = true;
        document.body.classList.remove('modal-open');
        const messageEl = dialog.querySelector('[data-confirm-message]');
        if (messageEl) messageEl.hidden = false;
        if (confirmCallback) {
            confirmCallback(result);
            confirmCallback = null;
        }
    }

    if (dialog) {
        dialog.querySelector('[data-confirm-cancel]')?.addEventListener('click', function () {
            closeConfirm(false);
        });
        dialog.querySelector('[data-confirm-ok]')?.addEventListener('click', function () {
            closeConfirm(true);
        });
        dialog.querySelector('[data-confirm-backdrop]')?.addEventListener('click', function () {
            closeConfirm(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && dialog.classList.contains('is-open')) {
                closeConfirm(false);
            }
        });
    }

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.confirmed === '1') {
            form.dataset.confirmed = '0';
            return;
        }

        const title = form.getAttribute('data-confirm-title');
        if (!title) return;

        e.preventDefault();
        openConfirm({
            title: title,
            message: form.getAttribute('data-confirm-message') || 'This action cannot be undone.',
            okLabel: form.getAttribute('data-confirm-ok') || 'Confirm',
            cancelLabel: form.getAttribute('data-confirm-cancel') || 'Cancel',
            danger: form.hasAttribute('data-confirm-danger'),
        }).then(function (ok) {
            if (ok) {
                form.dataset.confirmed = '1';
                const btn = form.querySelector('[type="submit"]');
                if (btn && form.hasAttribute('data-loading')) {
                    btn.classList.add('is-loading');
                    btn.disabled = true;
                    const label = form.getAttribute('data-loading-label');
                    if (label) btn.innerHTML = '<span>' + label + '</span>';
                }
                form.submit();
            }
        });
    }, true);

    /* Unsaved changes guard */
    const guardedForms = document.querySelectorAll('form[data-guard-unsaved]');
    const dirtyForms = new WeakSet();

    function serializeForm(form) {
        const params = new URLSearchParams();
        Array.from(new FormData(form).entries()).forEach(function (entry) {
            const key = entry[0];
            const value = entry[1];
            if (value instanceof File) {
                params.append(key, value.name + ':' + value.size + ':' + value.lastModified);
                return;
            }
            params.append(key, value);
        });
        return params.toString();
    }

    guardedForms.forEach(function (form) {
        let initial = serializeForm(form);

        function syncDirty() {
            if (serializeForm(form) !== initial) {
                dirtyForms.add(form);
            } else {
                dirtyForms.delete(form);
            }
        }

        form.addEventListener('input', syncDirty);
        form.addEventListener('change', syncDirty);
        form.addEventListener('submit', function () {
            dirtyForms.delete(form);
            initial = serializeForm(form);
        });

        form._riamelResetGuard = function () {
            initial = serializeForm(form);
            dirtyForms.delete(form);
        };
    });

    function hasDirtyForms() {
        let dirty = false;
        guardedForms.forEach(function (form) {
            if (dirtyForms.has(form)) dirty = true;
        });
        return dirty;
    }

    window.addEventListener('beforeunload', function (e) {
        if (!hasDirtyForms()) return;
        e.preventDefault();
        e.returnValue = '';
    });

    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('data-ignore-unsaved')) return;
        if (!hasDirtyForms()) return;

        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.toLowerCase().startsWith('javascript:')) return;

        let destination;
        try {
            destination = new URL(link.href, window.location.href);
        } catch (err) {
            return;
        }
        if (destination.origin !== window.location.origin) return;
        if (destination.pathname === window.location.pathname
            && destination.search === window.location.search
            && destination.hash !== '') {
            return;
        }

        e.preventDefault();
        openConfirm({
            title: 'Leave page?',
            message: 'Are you sure you want to leave? Your entered data is not saved yet.',
            okLabel: 'Leave',
            cancelLabel: 'Cancel',
            danger: true,
        }).then(function (ok) {
            if (ok) {
                guardedForms.forEach(function (form) {
                    dirtyForms.delete(form);
                });
                window.location.href = destination.href;
            }
        });
    });

    /* Password show / hide */
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            btn.textContent = isPassword ? 'Hide' : 'Show';
        });
    });

    /* Password strength */
    document.querySelectorAll('[data-password-strength]').forEach(function (input) {
        const meter = document.querySelector('[data-password-meter="' + input.getAttribute('data-password-strength') + '"]');
        if (!meter) return;

        input.addEventListener('input', function () {
            const value = input.value;
            let score = 0;
            if (value.length >= 8) score++;
            if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
            if (/\d/.test(value)) score++;
            if (/[^A-Za-z0-9]/.test(value)) score++;

            const labels = ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'];
            const classes = ['weak', 'weak', 'fair', 'good', 'strong'];
            meter.textContent = value ? labels[score] : '';
            meter.className = 'password-meter ' + (classes[score] || 'weak');
        });
    });

    /* Session inactivity */
    const cfg = window.RiamelSession || {};
    const warningMs = (cfg.warningSeconds || 1500) * 1000;
    const logoutMs = (cfg.inactivitySeconds || 1800) * 1000;
    const keepAliveUrl = cfg.keepAliveUrl;
    const logoutUrl = cfg.logoutUrl;

    function resetIdleTimers() {
        clearTimeout(idleTimer);
        clearTimeout(warnTimer);
        if (sessionBanner) sessionBanner.hidden = true;

        if (!keepAliveUrl) return;

        warnTimer = setTimeout(function () {
            if (sessionBanner) {
                sessionBanner.hidden = false;
            }
        }, warningMs);

        idleTimer = setTimeout(function () {
            if (logoutUrl) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = logoutUrl;
                const token = document.querySelector('meta[name="csrf-token"]');
                if (token) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = '_token';
                    input.value = token.content;
                    form.appendChild(input);
                }
                document.body.appendChild(form);
                form.submit();
            }
        }, logoutMs);
    }

    function pingSession() {
        if (!keepAliveUrl) return;
        fetch(keepAliveUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        }).catch(function () {});
    }

    if (keepAliveUrl) {
        ['click', 'keydown', 'mousemove', 'scroll', 'touchstart'].forEach(function (evt) {
            document.addEventListener(evt, function () {
                resetIdleTimers();
            }, { passive: true });
        });
        resetIdleTimers();
        setInterval(pingSession, 5 * 60 * 1000);
    }

    sessionBanner?.querySelector('[data-session-stay]')?.addEventListener('click', function () {
        pingSession();
        resetIdleTimers();
    });

    /* Extend existing form loading from v2 */
    document.querySelectorAll('form[data-loading]').forEach(function (form) {
        if (form.hasAttribute('data-confirm-title')) return;
        form.addEventListener('submit', function () {
            const btn = form.querySelector('[type="submit"]')
                || (form.id
                    ? document.querySelector('button[type="submit"][form="' + form.id + '"]')
                    : null);
            if (btn && !btn.disabled) {
                btn.classList.add('is-loading');
                btn.disabled = true;
                const label = form.getAttribute('data-loading-label');
                if (label) btn.innerHTML = '<span>' + label + '</span>';
            }
        });
    });

    window.RiamelConfirm = {
        open: openConfirm,
        close: closeConfirm,
    };
})();
