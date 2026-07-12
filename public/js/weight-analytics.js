/**
 * Riamel Weight Analytics charts
 */
(function () {
    const data = window.RiamelWeightAnalytics;
    if (!data || typeof Chart === 'undefined') {
        return;
    }

    const defaults = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: false },
        },
    };

    const lineChart = (id, series, label) => {
        const ctx = document.getElementById(id);
        if (!ctx || !series?.length) {
            return;
        }

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: series.map((r) => r.label),
                datasets: [{
                    label,
                    data: series.map((r) => r.avg_weight_kg),
                    borderColor: '#2e7d32',
                    backgroundColor: 'rgba(46,125,50,0.08)',
                    tension: 0.35,
                    fill: true,
                }],
            },
            options: defaults,
        });
    };

    lineChart('weight-daily-chart', data.daily, 'Avg weight (kg)');
    lineChart('weight-weekly-chart', data.weekly, 'Avg weight (kg)');
    lineChart('weight-monthly-chart', data.monthly, 'Avg weight (kg)');
})();
