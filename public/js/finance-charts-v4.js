(function () {
    const data = window.RiamelFinance;
    if (!data?.trends?.length || typeof Chart === 'undefined') return;

    const labels = data.trends.map((r) => r.month);
    const chartDefaults = {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 400 },
        plugins: { legend: { position: 'bottom' } },
    };

    const trendCtx = document.getElementById('finance-trend-chart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'Vitarich revenue', data: data.trends.map((r) => r.vitarich_revenue ?? r.revenue), backgroundColor: '#2e7d32', borderRadius: 6 },
                    { label: 'Manure revenue', data: data.trends.map((r) => r.manure_revenue ?? 0), backgroundColor: '#6a1b9a', borderRadius: 6 },
                    { label: 'Expenses', data: data.trends.map((r) => r.expenses), backgroundColor: '#ef6c00', borderRadius: 6 },
                ],
            },
            options: { ...chartDefaults, scales: { y: { beginAtZero: true } } },
        });
    }

    const profitCtx = document.getElementById('finance-profit-chart');
    if (profitCtx) {
        new Chart(profitCtx, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Net profit',
                    data: data.trends.map((r) => r.profit),
                    borderColor: '#1565c0',
                    backgroundColor: 'rgba(21, 101, 192, 0.12)',
                    fill: true,
                    tension: 0.35,
                }],
            },
            options: { ...chartDefaults, plugins: { ...chartDefaults.plugins, legend: { display: false } }, scales: { y: { beginAtZero: true } } },
        });
    }

    const manureCtx = document.getElementById('finance-manure-chart');
    if (manureCtx) {
        new Chart(manureCtx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Manure revenue',
                    data: data.trends.map((r) => r.manure_revenue ?? 0),
                    backgroundColor: '#6a1b9a',
                    borderRadius: 6,
                }],
            },
            options: { ...chartDefaults, plugins: { ...chartDefaults.plugins, legend: { display: false } }, scales: { y: { beginAtZero: true } } },
        });
    }
})();
