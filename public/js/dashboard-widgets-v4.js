(function () {
    'use strict';

    const container = document.getElementById('dashboard-widgets');
    if (!container) return;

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
})();
