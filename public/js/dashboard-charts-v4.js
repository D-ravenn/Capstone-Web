/**
 * Riamel Dashboard charts — operational focus
 */
(function () {
    const data = window.RiamelDashboard;
    if (!data || typeof Chart === 'undefined') {
        return;
    }

    const tooltipDefaults = {
        backgroundColor: '#006837',
        padding: 14,
        cornerRadius: 10,
        titleFont: { size: 15, weight: '700', family: 'system-ui, sans-serif' },
        bodyFont: { size: 14, weight: '600', family: 'system-ui, sans-serif' },
        footerFont: { size: 13, family: 'system-ui, sans-serif' },
        titleSpacing: 8,
        bodySpacing: 6,
        boxWidth: 14,
        boxHeight: 14,
        boxPadding: 6,
        caretSize: 8,
        displayColors: true,
    };

    const chartDefaults = {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 450, easing: 'easeOutQuart' },
        plugins: {
            legend: { display: false },
            tooltip: tooltipDefaults,
        },
    };

    const formatShortDate = (value) => {
        const date = new Date(value);
        return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
    };

    const mortalityCtx = document.getElementById('mortality-trend-chart');
    if (mortalityCtx && data.mortalityTrend?.length) {
        new Chart(mortalityCtx, {
            type: 'line',
            data: {
                labels: data.mortalityTrend.map((row) => formatShortDate(row.date)),
                datasets: [{
                    label: 'Deaths',
                    data: data.mortalityTrend.map((row) => row.deaths),
                    borderColor: '#c62828',
                    backgroundColor: 'rgba(198, 40, 40, 0.12)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                }],
            },
            options: {
                ...chartDefaults,
                plugins: {
                    ...chartDefaults.plugins,
                    tooltip: {
                        ...tooltipDefaults,
                        callbacks: {
                            label(ctx) {
                                return ` Deaths: ${ctx.parsed.y}`;
                            },
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    }

    const feedCtx = document.getElementById('feed-trend-chart');
    if (feedCtx && data.feedTrend?.length) {
        new Chart(feedCtx, {
            type: 'line',
            data: {
                labels: data.feedTrend.map((row) => formatShortDate(row.date)),
                datasets: [{
                    label: 'Feed quantity',
                    data: data.feedTrend.map((row) => row.quantity),
                    borderColor: '#2e7d32',
                    backgroundColor: 'rgba(46, 125, 50, 0.12)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                }],
            },
            options: {
                ...chartDefaults,
                plugins: {
                    ...chartDefaults.plugins,
                    tooltip: {
                        ...tooltipDefaults,
                        callbacks: {
                            label(ctx) {
                                return ` Feed quantity: ${Number(ctx.parsed.y).toLocaleString()}`;
                            },
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true },
                },
            },
        });
    }

    const batchCtx = document.getElementById('batch-population-chart');
    if (batchCtx && data.batchPopulation?.labels?.length) {
        new Chart(batchCtx, {
            type: 'bar',
            data: {
                labels: data.batchPopulation.labels,
                datasets: [{
                    label: 'Birds alive',
                    data: data.batchPopulation.populations,
                    backgroundColor: '#1565c0',
                    borderRadius: 6,
                    maxBarThickness: 42,
                }],
            },
            options: {
                ...chartDefaults,
                plugins: {
                    ...chartDefaults.plugins,
                    tooltip: {
                        ...tooltipDefaults,
                        callbacks: {
                            label(ctx) {
                                return ` Birds alive: ${Number(ctx.parsed.y).toLocaleString()}`;
                            },
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    }

    const houseCtx = document.getElementById('house-status-chart');
    if (houseCtx && data.houseStatus) {
        const hs = data.houseStatus;
        const counts = (hs.counts || []).map((n) => Number(n) || 0);
        const total = counts.reduce((sum, n) => sum + n, 0);
        const hasData = total > 0;

        if (hasData) {
            const piePercentLabels = {
                id: 'piePercentLabels',
                afterDatasetsDraw(chart) {
                    const { ctx } = chart;
                    const meta = chart.getDatasetMeta(0);
                    if (!meta || meta.hidden) return;

                    ctx.save();
                    ctx.font = '700 12px Plus Jakarta Sans, system-ui, sans-serif';
                    ctx.fillStyle = '#ffffff';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';

                    meta.data.forEach((arc, index) => {
                        const value = counts[index] || 0;
                        if (value <= 0) return;

                        const percent = Math.round((value / total) * 100);
                        if (percent < 6) return;

                        const { x, y } = arc.tooltipPosition();
                        ctx.fillText(`${percent}%`, x, y);
                    });

                    ctx.restore();
                },
            };

            new Chart(houseCtx, {
                type: 'pie',
                data: {
                    labels: hs.labels,
                    datasets: [{
                        data: counts,
                        backgroundColor: hs.colors || ['#006837', '#ffee31', '#dc2626'],
                        borderWidth: 3,
                        borderColor: '#fff',
                        hoverOffset: 6,
                    }],
                },
                options: {
                    ...chartDefaults,
                    plugins: {
                        ...chartDefaults.plugins,
                        tooltip: {
                            ...tooltipDefaults,
                            callbacks: {
                                label(ctx) {
                                    const value = Number(ctx.parsed || 0);
                                    const percent = total ? ((value / total) * 100).toFixed(1) : 0;
                                    return ` ${ctx.label}: ${value} (${percent}%)`;
                                },
                                afterBody(items) {
                                    const label = items?.[0]?.label;
                                    const details = (hs.details || []).filter((row) => {
                                        const status = (row.status_label || row.status || '').toLowerCase();
                                        return label && status === String(label).toLowerCase();
                                    });
                                    if (!details.length) return [];
                                    return details.slice(0, 4).map((row) => `• ${row.summary}`);
                                },
                            },
                        },
                    },
                },
                plugins: [piePercentLabels],
            });
        }
    }

    const monthlyCtx = document.getElementById('monthly-analytics-chart');
    const tabs = document.querySelectorAll('[data-metric-tab]');

    if (monthlyCtx && data.monthly?.length) {
    const metrics = {
        feed: { label: 'Feed consumption', unit: 'kg', color: '#2e7d32' },
        mortality: { label: 'Mortality', unit: 'birds', color: '#c62828' },
        visitors: { label: 'Visitors', unit: 'visits', color: '#1565c0' },
        medicine: { label: 'Medicine records', unit: 'records', color: '#ef6c00' },
        avg_weight: { label: 'Average weight', unit: 'kg', color: '#6a1b9a' },
    };

    let activeMetric = 'feed';
    let monthlyChart = null;

    const renderMonthly = (metricKey) => {
        const metric = metrics[metricKey];
        const labels = data.monthly.map((row) => row.month);
        const values = data.monthly.map((row) => row[metricKey] ?? 0);

        if (monthlyChart) {
            monthlyChart.destroy();
        }

        monthlyChart = new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: metric.label,
                    data: values,
                    backgroundColor: metric.color,
                    borderRadius: 6,
                    maxBarThickness: 36,
                }],
            },
            options: {
                ...chartDefaults,
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#5f6b5f', font: { size: 11 } },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(22, 61, 26, 0.08)' },
                        ticks: { color: '#5f6b5f', font: { size: 11 } },
                    },
                },
                plugins: {
                    ...chartDefaults.plugins,
                    tooltip: {
                        ...tooltipDefaults,
                        callbacks: {
                            label(ctx) {
                                return ` ${ctx.parsed.y} ${metric.unit}`;
                            },
                        },
                    },
                },
            },
        });

        const title = document.getElementById('monthly-chart-title');
        if (title) {
            title.textContent = `Monthly ${metric.label.toLowerCase()}`;
        }
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            activeMetric = tab.dataset.metricTab;
            renderMonthly(activeMetric);
        });
    });

    renderMonthly(activeMetric);
    }

    if (data.financial?.length) {
        const finLabels = data.financial.map((r) => r.month);
        const finCtx = document.getElementById('dashboard-finance-chart');
        if (finCtx) {
            new Chart(finCtx, {
                type: 'bar',
                data: {
                    labels: finLabels,
                    datasets: [
                        {
                            label: 'Vitarich revenue',
                            data: data.financial.map((r) => r.vitarich_revenue ?? 0),
                            backgroundColor: '#2e7d32',
                            borderRadius: 6,
                            borderSkipped: false,
                            maxBarThickness: 28,
                        },
                        {
                            label: 'Manure revenue',
                            data: data.financial.map((r) => r.manure_revenue ?? 0),
                            backgroundColor: '#6a1b9a',
                            borderRadius: 6,
                            borderSkipped: false,
                            maxBarThickness: 28,
                        },
                        {
                            label: 'Expenses',
                            data: data.financial.map((r) => r.expenses ?? 0),
                            backgroundColor: '#ef6c00',
                            borderRadius: 6,
                            borderSkipped: false,
                            maxBarThickness: 28,
                        },
                    ],
                },
                options: {
                    ...chartDefaults,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                boxHeight: 12,
                                usePointStyle: true,
                                pointStyle: 'rectRounded',
                                padding: 18,
                                font: { size: 13, weight: '600' },
                                color: '#334155',
                            },
                        },
                        tooltip: {
                            ...tooltipDefaults,
                            callbacks: {
                                label(ctx) {
                                    const value = Number(ctx.parsed.y || 0);
                                    return ` ${ctx.dataset.label}: ₱${value.toLocaleString(undefined, { maximumFractionDigits: 0 })}`;
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: '#64748b', font: { size: 12, weight: '600' } },
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(15, 23, 42, 0.08)' },
                            ticks: {
                                color: '#64748b',
                                font: { size: 11 },
                                callback(value) {
                                    return Number(value).toLocaleString();
                                },
                            },
                        },
                    },
                    categoryPercentage: 0.72,
                    barPercentage: 0.92,
                },
            });
        }
        const profitCtx = document.getElementById('dashboard-profit-chart');
        if (profitCtx) {
            new Chart(profitCtx, {
                type: 'line',
                data: {
                    labels: finLabels,
                    datasets: [{
                        label: 'Profit',
                        data: data.financial.map((r) => r.profit),
                        borderColor: '#1565c0',
                        backgroundColor: 'rgba(21,101,192,0.1)',
                        fill: true,
                        tension: 0.35,
                    }],
                },
                options: { ...chartDefaults, scales: { y: { beginAtZero: true } } },
            });
        }
    }

    const weightCtx = document.getElementById('dashboard-weight-trend-chart');
    if (weightCtx && data.weightTrend?.length) {
        new Chart(weightCtx, {
            type: 'line',
            data: {
                labels: data.weightTrend.map((r) => r.label),
                datasets: [{
                    label: 'Avg weight (kg)',
                    data: data.weightTrend.map((r) => r.avg_weight_kg),
                    borderColor: '#2e7d32',
                    backgroundColor: 'rgba(46,125,50,0.08)',
                    tension: 0.35,
                    fill: true,
                }],
            },
            options: { ...chartDefaults, scales: { y: { beginAtZero: false } } },
        });
    }
})();
