(function () {
    'use strict';

    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const collapseBtn = document.getElementById('sidebar-collapse');
    const menuBtn = document.getElementById('menu-toggle');

    const STORAGE_KEY = 'riamel_sidebar_collapsed';

    function isMobile() {
        return window.matchMedia('(max-width: 768px)').matches;
    }

    function setCollapsed(collapsed) {
        if (!sidebar) return;
        const next = collapsed && !isMobile();
        sidebar.classList.toggle('is-collapsed', next);
        localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        if (collapseBtn) {
            const label = next ? 'Expand sidebar' : 'Collapse sidebar';
            collapseBtn.setAttribute('aria-label', label);
            collapseBtn.setAttribute('title', label);
            collapseBtn.setAttribute('aria-expanded', next ? 'false' : 'true');
        }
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

    if (sidebar && localStorage.getItem(STORAGE_KEY) === '1' && !isMobile()) {
        setCollapsed(true);
    } else if (collapseBtn) {
        collapseBtn.setAttribute('aria-expanded', 'true');
    }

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
        if (!isMobile()) {
            closeMobile();
        } else {
            sidebar?.classList.remove('is-collapsed');
        }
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
})();
