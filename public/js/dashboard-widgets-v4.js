(function () {
    'use strict';

    const container = document.getElementById('dashboard-widgets');
    if (!container) return;

    const saveUrl = container.dataset.saveUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

    function collectLayout() {
        const layout = [];

        Array.from(container.children).forEach((child) => {
            if (child.classList.contains('dash-widget')) {
                layout.push(widgetState(child));
                return;
            }

            if (!child.classList.contains('dashboard-widgets__columns')) {
                return;
            }

            const left = child.querySelector('[data-dashboard-column="left"]');
            const right = child.querySelector('[data-dashboard-column="right"]');
            const leftWidgets = left ? Array.from(left.querySelectorAll(':scope > .dash-widget')) : [];
            const rightWidgets = right ? Array.from(right.querySelectorAll(':scope > .dash-widget')) : [];
            const max = Math.max(leftWidgets.length, rightWidgets.length);

            for (let i = 0; i < max; i += 1) {
                if (leftWidgets[i]) {
                    layout.push(widgetState(leftWidgets[i]));
                }
                if (rightWidgets[i]) {
                    layout.push(widgetState(rightWidgets[i]));
                }
            }
        });

        return layout;
    }

    function widgetState(el) {
        return {
            id: el.dataset.widgetId,
            collapsed: el.classList.contains('is-collapsed'),
            minimized: false,
        };
    }

    function saveLayout() {
        if (!saveUrl || !csrf) return;
        fetch(saveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                Accept: 'application/json',
            },
            body: JSON.stringify({ layout: collectLayout() }),
        }).catch(() => {});
    }

    function initColumnSortables() {
        container.querySelectorAll('[data-dashboard-column]').forEach((column) => {
            Sortable.create(column, {
                animation: 200,
                handle: '.dash-widget__drag',
                draggable: '.dash-widget',
                group: 'dashboard-widgets',
                onEnd: saveLayout,
            });
        });
    }

    container.querySelectorAll('[data-widget-collapse]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const widget = btn.closest('.dash-widget');
            if (!widget) return;
            widget.classList.toggle('is-collapsed');
            const collapsed = widget.classList.contains('is-collapsed');
            const isChart = widget.dataset.widgetChart === '1';
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            btn.title = collapsed ? 'Expand' : 'Collapse';
            btn.setAttribute('aria-label', collapsed
                ? (isChart ? 'Expand chart' : 'Expand widget')
                : (isChart ? 'Collapse chart' : 'Collapse widget'));
            const label = btn.querySelector('[data-collapse-label]');
            if (label) {
                label.textContent = collapsed ? 'Expand chart' : 'Collapse chart';
            }
            saveLayout();
        });
    });

    container.querySelectorAll('[data-widget-refresh]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (btn.classList.contains('is-loading')) return;
            btn.classList.add('is-loading');
            btn.disabled = true;
            window.setTimeout(() => window.location.reload(), 180);
        });
    });

    document.getElementById('dashboard-reset-layout')?.addEventListener('click', () => {
        const resetUrl = container.dataset.resetUrl;
        if (!resetUrl || !csrf) return;
        fetch(resetUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        }).then(() => window.location.reload());
    });

    if (typeof Sortable !== 'undefined') {
        Sortable.create(container, {
            animation: 200,
            handle: '.dash-widget__drag',
            draggable: '> .dash-widget--full',
            onEnd: saveLayout,
        });

        initColumnSortables();
    }
})();
