import Chart from 'chart.js/auto';

document.addEventListener('DOMContentLoaded', () => {
    const themeColor = () => document.documentElement.dataset.theme === 'dark' ? '#d5e8e3' : '#344e60';
    Chart.defaults.color = themeColor();
    document.addEventListener('urbancare:themechange', () => {
        Chart.defaults.color = themeColor();
        Object.values(Chart.instances).forEach((chart) => {
            if (chart.options.plugins?.legend?.labels) chart.options.plugins.legend.labels.color = themeColor();
            chart.update('none');
        });
    });
    document.querySelectorAll('canvas[data-uc-chart]').forEach((canvas) => {
        const type = canvas.dataset.ucChart;
        const rawPayload = canvas.dataset.payload;
        if (!rawPayload) return;

        let payload;
        try {
            payload = JSON.parse(rawPayload);
        } catch {
            return;
        }

        const commonOptions = {
            responsive: true,
            maintainAspectRatio: false,
            onResize: (chart, size) => {
                if (chart.options.plugins?.legend) {
                    chart.options.plugins.legend.position = size.width < 420 ? 'bottom' : 'top';
                }
            },
            plugins: {
                legend: {
                    labels: {
                        color: themeColor(),
                        font: { size: 12, weight: '600' },
                    },
                },
            },
        };

        if (type === 'category') {
            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: payload.labels || [],
                    datasets: [{
                        label: 'Signalements',
                        data: payload.data || [],
                        backgroundColor: payload.colors || '#087F8C',
                        borderRadius: 6,
                    }],
                },
                options: {
                    ...commonOptions,
                    indexAxis: 'y',
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
                },
            });
        } else if (type === 'neighborhood') {
            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: payload.labels || [],
                    datasets: [{
                        label: 'Signalements',
                        data: payload.data || [],
                        backgroundColor: '#102A43',
                        borderRadius: 6,
                    }],
                },
                options: {
                    ...commonOptions,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                },
            });
        } else if (type === 'status') {
            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: payload.labels || [],
                    datasets: [{
                        data: payload.data || [],
                        backgroundColor: payload.colors || ['#0284C7', '#087F8C', '#D97706', '#15803D', '#DC2626'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                    }],
                },
                options: {
                    ...commonOptions,
                    cutout: '62%',
                },
            });
        } else if (type === 'monthly') {
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: payload.labels || [],
                    datasets: [
                        {
                            label: 'Créés',
                            data: payload.created || [],
                            borderColor: '#102A43',
                            backgroundColor: 'rgba(16, 42, 67, 0.12)',
                            tension: 0.3,
                            fill: true,
                        },
                        {
                            label: 'Résolus',
                            data: payload.resolved || [],
                            borderColor: '#15803D',
                            backgroundColor: 'rgba(21, 128, 61, 0.12)',
                            tension: 0.3,
                            fill: true,
                        },
                    ],
                },
                options: {
                    ...commonOptions,
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                },
            });
        } else if (type === 'resolution_time') {
            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: payload.labels || [],
                    datasets: [{
                        label: 'Délai moyen (heures)',
                        data: payload.data || [],
                        backgroundColor: '#087F8C',
                        borderRadius: 6,
                    }],
                },
                options: {
                    ...commonOptions,
                    scales: { y: { beginAtZero: true } },
                },
            });
        }
    });
});
