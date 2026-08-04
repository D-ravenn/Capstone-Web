(function () {
    'use strict';

    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const collapseBtn = document.getElementById('sidebar-collapse');
    const menuBtn = document.getElementById('menu-toggle');

    const STORAGE_KEY = 'riamel_sidebar_collapsed';
    const NARROW_DESKTOP_MQ = '(max-width: 1439px)';

    function isMobile() {
        return window.matchMedia('(max-width: 768px)').matches;
    }

    function isNarrowDesktop() {
        return window.matchMedia(NARROW_DESKTOP_MQ).matches && !isMobile();
    }

    function syncCollapseButton(collapsed) {
        if (!collapseBtn) return;
        const label = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
        collapseBtn.setAttribute('aria-label', label);
        collapseBtn.setAttribute('title', label);
        collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    }

    function setCollapsed(collapsed, options) {
        if (!sidebar) return;
        const persist = !options || options.persist !== false;
        const next = collapsed && !isMobile();
        sidebar.classList.toggle('is-collapsed', next);
        if (persist) {
            localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        }
        syncCollapseButton(next);
    }

    function openMobile() {
        if (!sidebar || !overlay) return;
        sidebar.classList.add('is-mobile-open');
        overlay.classList.add('is-visible');
        document.body.style.overflow = 'hidden';
    }

    function closeMobile() {
        if (!sidebar || !overlay) return;
        sidebar.classList.remove('is-mobile-open');
        overlay.classList.remove('is-visible');
        document.body.style.overflow = '';
    }

    let lastNarrowDesktop = null;

    function applyResponsiveSidebar(force) {
        if (!sidebar) return;

        if (isMobile()) {
            closeMobile();
            sidebar.classList.remove('is-collapsed');
            syncCollapseButton(false);
            lastNarrowDesktop = null;
            return;
        }

        const narrow = isNarrowDesktop();
        if (!force && lastNarrowDesktop !== null && lastNarrowDesktop === narrow) {
            return;
        }

        if (narrow) {
            // Auto-collapse on laptop/medium widths without overwriting the wide-screen preference.
            sidebar.classList.add('is-collapsed');
            syncCollapseButton(true);
        } else {
            setCollapsed(localStorage.getItem(STORAGE_KEY) === '1');
        }

        lastNarrowDesktop = narrow;
    }

    applyResponsiveSidebar(true);

    collapseBtn?.addEventListener('click', function () {
        setCollapsed(!sidebar.classList.contains('is-collapsed'));
    });

    menuBtn?.addEventListener('click', function () {
        if (sidebar.classList.contains('is-mobile-open')) {
            closeMobile();
        } else {
            openMobile();
        }
    });

    overlay?.addEventListener('click', closeMobile);

    window.addEventListener('resize', function () {
        applyResponsiveSidebar(false);
    });

    document.querySelectorAll('form[data-loading]').forEach(function (form) {
        form.addEventListener('submit', function () {
            const btn = form.querySelector('[type="submit"]');
            if (btn && !btn.disabled) {
                btn.classList.add('is-loading');
                btn.dataset.originalText = btn.innerHTML;
                btn.innerHTML = '<span>Saving…</span>';
                btn.disabled = true;
            }
        });
    });

    document.querySelectorAll('.per-page-select select').forEach(function (select) {
        select.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', select.value);
            url.searchParams.delete('page');
            window.location.href = url.toString();
        });
    });

    /* —— Compact nav: expandable hubs + collapsed flyouts —— */
    const HUB_KEY = 'riamel_nav_hubs_v1';

    function readMap(key) {
        try {
            return JSON.parse(localStorage.getItem(key) || '{}') || {};
        } catch (e) {
            return {};
        }
    }

    function writeMap(key, map) {
        try {
            localStorage.setItem(key, JSON.stringify(map));
        } catch (e) {}
    }

    function setHubOpen(hub, open) {
        hub.classList.toggle('is-open', open);
        const btn = hub.querySelector('[data-nav-hub-toggle]');
        if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function persistHub(key, open) {
        const map = readMap(HUB_KEY);
        map[key] = open;
        writeMap(HUB_KEY, map);
    }

    const hubPrefs = readMap(HUB_KEY);
    document.querySelectorAll('[data-nav-hub]').forEach(function (hub) {
        const key = hub.getAttribute('data-nav-hub');
        const defaultOpen = hub.getAttribute('data-default-open') === '1';
        const saved = Object.prototype.hasOwnProperty.call(hubPrefs, key) ? !!hubPrefs[key] : null;
        // Active route keeps the hub open and remembers that preference across navigation.
        const open = defaultOpen ? true : (saved === null ? false : saved);
        setHubOpen(hub, open);
        if (defaultOpen && saved !== true) {
            persistHub(key, true);
        }

        hub.querySelector('[data-nav-hub-toggle]')?.addEventListener('click', function (event) {
            if (sidebar && sidebar.classList.contains('is-collapsed') && !isMobile()) {
                event.preventDefault();
                toggleHubFlyout(hub);
                return;
            }

            const next = !hub.classList.contains('is-open');
            setHubOpen(hub, next);
            persistHub(key, next);
        });
    });

    let flyoutEl = null;
    let flyoutHub = null;
    let flyoutTimer = null;

    function ensureFlyout() {
        if (flyoutEl) return flyoutEl;
        flyoutEl = document.createElement('div');
        flyoutEl.className = 'nav-hub-flyout';
        flyoutEl.setAttribute('role', 'menu');
        document.body.appendChild(flyoutEl);

        flyoutEl.addEventListener('mouseenter', function () {
            clearTimeout(flyoutTimer);
        });
        flyoutEl.addEventListener('mouseleave', function () {
            scheduleCloseFlyout();
        });
        return flyoutEl;
    }

    function closeHubFlyout() {
        clearTimeout(flyoutTimer);
        if (flyoutEl) flyoutEl.classList.remove('is-visible');
        flyoutHub = null;
    }

    function scheduleCloseFlyout() {
        clearTimeout(flyoutTimer);
        flyoutTimer = setTimeout(closeHubFlyout, 180);
    }

    function positionFlyout(hub) {
        const btn = hub.querySelector('[data-nav-hub-toggle]');
        const panel = ensureFlyout();
        if (!btn) return;
        const rect = btn.getBoundingClientRect();
        const top = Math.min(rect.top, window.innerHeight - panel.offsetHeight - 12);
        panel.style.top = Math.max(12, top) + 'px';
        panel.style.left = (rect.right + 10) + 'px';
    }

    function toggleHubFlyout(hub) {
        if (flyoutHub === hub && flyoutEl && flyoutEl.classList.contains('is-visible')) {
            closeHubFlyout();
            return;
        }
        openHubFlyout(hub);
    }

    function openHubFlyout(hub) {
        const body = hub.querySelector('[data-nav-hub-body]');
        const title = hub.querySelector('.nav-label')?.textContent?.trim() || 'Menu';
        const panel = ensureFlyout();
        if (!body) return;

        panel.innerHTML = '<span class="nav-hub-flyout__title"></span>';
        panel.querySelector('.nav-hub-flyout__title').textContent = title;

        body.querySelectorAll('.nav-link--child').forEach(function (link) {
            const clone = link.cloneNode(true);
            clone.classList.remove('nav-link--child');
            panel.appendChild(clone);
        });

        panel.classList.add('is-visible');
        flyoutHub = hub;
        positionFlyout(hub);
    }

    document.querySelectorAll('[data-nav-hub]').forEach(function (hub) {
        const btn = hub.querySelector('[data-nav-hub-toggle]');
        if (!btn) return;

        btn.addEventListener('mouseenter', function () {
            if (!(sidebar && sidebar.classList.contains('is-collapsed')) || isMobile()) return;
            clearTimeout(flyoutTimer);
            openHubFlyout(hub);
        });
        btn.addEventListener('mouseleave', function () {
            if (!(sidebar && sidebar.classList.contains('is-collapsed')) || isMobile()) return;
            scheduleCloseFlyout();
        });
    });

    document.addEventListener('click', function (event) {
        if (!flyoutEl || !flyoutEl.classList.contains('is-visible')) return;
        if (flyoutEl.contains(event.target)) return;
        if (flyoutHub && flyoutHub.contains(event.target)) return;
        closeHubFlyout();
    });

    window.addEventListener('resize', closeHubFlyout);
    collapseBtn?.addEventListener('click', closeHubFlyout);
})();
