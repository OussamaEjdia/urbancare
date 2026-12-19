import { tr } from './i18n';
import Chart from 'chart.js/auto';

const number = new Intl.NumberFormat(document.documentElement.lang, { maximumFractionDigits: 1 });
const chartNames = {
    evolution: tr("Évolution des signalements"),
    status: tr("Répartition par statut"),
    performance: tr("Rythme de résolution"),
    city: 'Signalements par ville',
    category: tr("Problèmes les plus signalés"),
    rate: tr("Résolution globale"),
};

const isDark = () => document.documentElement.dataset.theme === 'dark';
const palette = () => ({
    ink: isDark() ? '#e7f0e8' : '#183b32',
    muted: isDark() ? '#b5c6b9' : '#748177',
    grid: isDark() ? 'rgba(184, 207, 189, .17)' : 'rgba(69, 94, 78, .11)',
    surface: isDark() ? '#182d23' : '#fffdf8',
    tooltip: isDark() ? '#20392b' : '#173b31',
    green: isDark() ? '#70c792' : '#28725e',
    greenFill: isDark() ? 'rgba(112, 199, 146, .23)' : 'rgba(40, 114, 94, .13)',
    orange: isDark() ? '#f0a077' : '#cf704a',
    city: isDark() ? '#66c2b0' : '#278d84',
    cityBar: isDark() ? '#72b99e' : '#80b6a1',
    status: isDark() ? ['#73c8e3', '#66c4b7', '#f1bd68', '#7fd094', '#f08d86'] : null,
    track: isDark() ? '#304638' : '#e9ede5',
});

function liftChartColor(color) {
    if (!isDark() || typeof color !== 'string' || !/^#[\da-f]{6}$/i.test(color)) return color;

    const value = Number.parseInt(color.slice(1), 16);
    const channels = [value >> 16, (value >> 8) & 255, value & 255]
        .map((channel) => Math.round(channel + (255 - channel) * 0.42));

    return `#${channels.map((channel) => channel.toString(16).padStart(2, '0')).join('')}`;
}

const centerLabel = {
    id: 'urbancareAnalyticsCenter',
    afterDraw(chart, _args, options) {
        if (chart.config.type !== 'doughnut' || !chart.chartArea) return;
        const { left, right, top, bottom } = chart.chartArea;
        const centerX = (left + right) / 2;
        const centerY = (top + bottom) / 2;
        const ctx = chart.ctx;
        const opts = options || {};

        ctx.save();
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = palette().ink;
        ctx.font = `800 ${opts.large ? 26 : 21}px "DM Sans", sans-serif`;
        ctx.fillText(opts.value || '0', centerX, centerY - 7);
        ctx.fillStyle = palette().muted;
        ctx.font = '600 10px "DM Sans", sans-serif';
        ctx.fillText(opts.caption || '', centerX, centerY + 14);
        ctx.restore();
    },
};

const rateProgress = {
    id: 'urbancareAnalyticsRateProgress',
    afterDatasetsDraw(chart) {
        if (chart.canvas.dataset.analyticsChart !== 'rate') return;

        const arc = chart.getDatasetMeta(0).data[0];
        if (!arc) return;

        const { x, y, outerRadius, innerRadius, startAngle, endAngle } = arc.getProps(
            ['x', 'y', 'outerRadius', 'innerRadius', 'startAngle', 'endAngle'],
        );
        if (![x, y, outerRadius, innerRadius, startAngle, endAngle].every(Number.isFinite) || endAngle <= startAngle) return;

        const ctx = chart.ctx;
        ctx.save();
        ctx.beginPath();
        ctx.arc(x, y, (outerRadius + innerRadius) / 2, startAngle, endAngle);
        ctx.strokeStyle = palette().green;
        ctx.lineWidth = outerRadius - innerRadius;
        ctx.lineCap = 'round';
        ctx.stroke();
        ctx.restore();
    },
};

const valueLabels = {
    id: 'urbancareAnalyticsValues',
    afterDatasetsDraw(chart) {
        const colors = palette();
        const { ctx, chartArea } = chart;
        if (!chartArea) return;
        ctx.save();
        ctx.fillStyle = colors.ink;
        ctx.font = '700 10px "DM Sans", sans-serif';
        ctx.textBaseline = 'middle';

        chart.data.datasets.forEach((dataset, datasetIndex) => {
            if (!dataset.showValueLabels) return;
            const meta = chart.getDatasetMeta(datasetIndex);
            meta.data.forEach((element, index) => {
                const value = Number(dataset.data[index] || 0);
                if (!value) return;
                const point = element.tooltipPosition();
                if (chart.options.indexAxis === 'y') {
                    const x = Math.min(point.x + 7, chartArea.right - 3);
                    ctx.textAlign = x >= chartArea.right - 4 ? 'right' : 'left';
                    ctx.fillText(number.format(value), x, point.y);
                } else {
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    ctx.fillText(number.format(value), point.x, Math.max(chartArea.top + 10, point.y - 6));
                }
            });
        });
        ctx.restore();
    },
};

function commonOptions({ legend = true } = {}) {
    const colors = palette();
    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 620, easing: 'easeOutQuart' },
        interaction: { mode: 'index', intersect: false },
        layout: { padding: { top: 4, right: 10, bottom: 0, left: 2 } },
        plugins: {
            legend: {
                display: legend,
                position: 'bottom',
                labels: {
                    color: colors.muted,
                    usePointStyle: true,
                    pointStyle: 'circle',
                    boxWidth: 7,
                    boxHeight: 7,
                    padding: 17,
                    font: { family: 'DM Sans, sans-serif', size: 10, weight: '600' },
                },
            },
            tooltip: {
                backgroundColor: colors.tooltip,
                titleColor: '#fffdf8',
                bodyColor: '#f1f6ef',
                titleFont: { family: 'DM Sans, sans-serif', weight: '700' },
                bodyFont: { family: 'DM Sans, sans-serif', size: 11 },
                padding: 11,
                cornerRadius: 9,
                displayColors: true,
                callbacks: {
                    label(context) {
                        const value = context.chart.options.indexAxis === 'y'
                            ? (context.parsed?.x ?? context.raw)
                            : (context.parsed?.y ?? context.raw);
                        const unit = context.dataset.unit ? ` ${context.dataset.unit}` : '';
                        return ` ${context.dataset.label || ''} : ${number.format(Number(value || 0))}${unit}`;
                    },
                },
            },
            urbancareAnalyticsCenter: {},
        },
        scales: {},
    };
}

function axisOptions() {
    const colors = palette();
    return {
        border: { display: false },
        grid: { color: colors.grid, drawTicks: false },
        ticks: { color: colors.muted, font: { family: 'DM Sans, sans-serif', size: 10, weight: '500' }, padding: 8 },
    };
}

function createCharts(canvases, initial) {
    const colors = palette();
    const charts = {};
    const data = initial.charts;

    charts.evolution = new Chart(canvases.evolution, {
        type: 'line',
        data: { labels: data.evolution.labels, datasets: [] },
        options: {
            ...commonOptions(),
            elements: { line: { tension: .36 }, point: { radius: 2.7, hoverRadius: 6, hitRadius: 12 } },
            scales: {
                x: { ...axisOptions(), grid: { display: false }, ticks: { ...axisOptions().ticks, maxRotation: 0, autoSkip: true, maxTicksLimit: 10 } },
                y: { ...axisOptions(), beginAtZero: true, ticks: { ...axisOptions().ticks, precision: 0 }, grid: { ...axisOptions().grid, drawOnChartArea: true } },
            },
        },
    });

    charts.status = new Chart(canvases.status, {
        type: 'doughnut',
        data: { labels: [], datasets: [{ data: [], backgroundColor: [], borderWidth: 3, borderColor: colors.surface, borderRadius: 4, hoverOffset: 7, spacing: 2 }] },
        options: {
            ...commonOptions(),
            cutout: '76%',
            layout: { padding: { top: 2, right: 3, bottom: 0, left: 3 } },
            plugins: { ...commonOptions().plugins, legend: { ...commonOptions().plugins.legend, position: 'bottom', labels: { ...commonOptions().plugins.legend.labels, padding: 12, boxWidth: 7 } } },
        },
        plugins: [centerLabel],
    });

    charts.performance = new Chart(canvases.performance, {
        type: 'line',
        data: { labels: [], datasets: [] },
        options: {
            ...commonOptions(),
            elements: { line: { tension: .36 }, point: { radius: 2.5, hoverRadius: 5, hitRadius: 12 } },
            scales: {
                x: { ...axisOptions(), grid: { display: false }, ticks: { ...axisOptions().ticks, maxRotation: 0, autoSkip: true, maxTicksLimit: 10 } },
                y: { ...axisOptions(), beginAtZero: true, title: { display: true, text: tr("Dossiers"), color: colors.muted, font: { family: 'DM Sans, sans-serif', size: 9, weight: '600' } }, ticks: { ...axisOptions().ticks, precision: 0 } },
                yHours: { ...axisOptions(), position: 'right', beginAtZero: true, title: { display: true, text: 'Heures', color: colors.muted, font: { family: 'DM Sans, sans-serif', size: 9, weight: '600' } }, grid: { drawOnChartArea: false }, ticks: { ...axisOptions().ticks, precision: 0 } },
            },
        },
    });

    charts.city = new Chart(canvases.city, {
        type: 'bar',
        data: { labels: [], datasets: [{ label: 'Signalements', data: [], backgroundColor: colors.city, borderRadius: 7, maxBarThickness: 20, showValueLabels: true }] },
        options: {
            ...commonOptions({ legend: false }),
            indexAxis: 'y',
            interaction: { mode: 'nearest', intersect: true },
            scales: {
                x: { ...axisOptions(), beginAtZero: true, grace: '16%', ticks: { ...axisOptions().ticks, precision: 0 }, grid: { ...axisOptions().grid, drawOnChartArea: true } },
                y: { ...axisOptions(), grid: { ...axisOptions().grid, drawOnChartArea: false }, ticks: { ...axisOptions().ticks, maxRotation: 0, autoSkip: false } },
            },
        },
        plugins: [valueLabels],
    });

    charts.category = new Chart(canvases.category, {
        type: 'bar',
        data: { labels: [], datasets: [{ label: 'Signalements', data: [], backgroundColor: [], borderRadius: 6, maxBarThickness: 20, showValueLabels: true }] },
        options: {
            ...commonOptions({ legend: false }),
            indexAxis: 'y',
            interaction: { mode: 'nearest', intersect: true },
            scales: {
                x: { ...axisOptions(), beginAtZero: true, grace: '16%', ticks: { ...axisOptions().ticks, precision: 0 }, grid: { ...axisOptions().grid, drawOnChartArea: true } },
                y: { ...axisOptions(), grid: { ...axisOptions().grid, drawOnChartArea: false }, ticks: { ...axisOptions().ticks, autoSkip: false } },
            },
        },
        plugins: [valueLabels],
    });

    charts.rate = new Chart(canvases.rate, {
        type: 'doughnut',
        data: { labels: [tr("Résolus"), tr("À traiter")], datasets: [{ data: [0, 100], backgroundColor: colors.track, hoverBackgroundColor: colors.track, borderWidth: 0, hoverOffset: 2 }] },
        options: {
            ...commonOptions({ legend: false }),
            rotation: -90,
            circumference: 360,
            cutout: '82%',
            plugins: { ...commonOptions({ legend: false }).plugins, tooltip: { ...commonOptions({ legend: false }).plugins.tooltip, displayColors: false, callbacks: { label(context) { return ` ${context.label} : ${number.format(context.raw)}%`; } } }, urbancareAnalyticsCenter: { value: '0%', caption: tr("résolus"), large: true } },
        },
        plugins: [centerLabel, rateProgress],
    });

    updateCharts(charts, initial, { animate: false });
    return charts;
}

function updateCharts(charts, payload, { animate = true } = {}) {
    const colors = palette();
    const chartsData = payload.charts;
    const dataSets = chartsData.evolution.datasets || [];

    charts.evolution.data.labels = chartsData.evolution.labels || [];
    charts.evolution.data.datasets = dataSets.map((set, index) => ({
        label: set.label,
        data: set.data,
        borderColor: index === 0 ? colors.green : colors.orange,
        backgroundColor: index === 0 ? colors.greenFill : 'transparent',
        borderWidth: index === 0 ? 2.7 : 2,
        borderDash: index === 0 ? [] : [6, 5],
        pointBackgroundColor: index === 0 ? colors.green : colors.orange,
        pointBorderWidth: 0,
        fill: index === 0 ? 'origin' : false,
    }));

    charts.status.data.labels = chartsData.by_status.labels || [];
    charts.status.data.datasets[0].data = chartsData.by_status.data || [];
    charts.status.data.datasets[0].backgroundColor = colors.status
        ? (chartsData.by_status.colors || []).map((color, index) => colors.status[index] || liftChartColor(color))
        : chartsData.by_status.colors || [];
    charts.status.data.datasets[0].borderColor = colors.surface;
    charts.status.options.plugins.urbancareAnalyticsCenter = {
        value: number.format((chartsData.by_status.data || []).reduce((sum, value) => sum + Number(value || 0), 0)),
        caption: tr("dossiers"),
    };

    charts.performance.data.labels = chartsData.resolution_performance.labels || [];
    charts.performance.data.datasets = [
        {
            label: tr("Dossiers résolus"),
            data: chartsData.resolution_performance.resolved || [],
            unit: 'dossier(s)',
            borderColor: colors.green,
            backgroundColor: colors.greenFill,
            borderWidth: 2.5,
            pointBackgroundColor: colors.green,
            pointBorderWidth: 0,
            fill: 'origin',
            yAxisID: 'y',
        },
        {
            label: tr("Délai moyen"),
            data: chartsData.resolution_performance.average_hours || [],
            unit: 'h',
            borderColor: colors.orange,
            backgroundColor: 'transparent',
            borderWidth: 2.2,
            borderDash: [5, 4],
            pointBackgroundColor: colors.orange,
            pointBorderWidth: 0,
            fill: false,
            yAxisID: 'yHours',
            spanGaps: false,
        },
    ];

    charts.city.data.labels = chartsData.by_city.labels || [];
    charts.city.data.datasets[0].data = chartsData.by_city.data || [];
    charts.city.data.datasets[0].backgroundColor = charts.city.data.labels.map((_, index) => index === 0 ? colors.green : colors.cityBar);

    charts.category.data.labels = chartsData.by_category.labels || [];
    charts.category.data.datasets[0].data = chartsData.by_category.data || [];
    charts.category.data.datasets[0].backgroundColor = (chartsData.by_category.colors || []).map(liftChartColor);

    const rate = Number(chartsData.resolution_rate.value || 0);
    const rateDataset = charts.rate.data.datasets[0];
    rateDataset.data = [rate, Number(chartsData.resolution_rate.remaining || 0)];
    rateDataset.backgroundColor = colors.track;
    rateDataset.hoverBackgroundColor = colors.track;
    charts.rate.options.plugins.urbancareAnalyticsCenter = { value: `${number.format(rate)}%`, caption: tr("résolus"), large: true };

    Object.values(charts).forEach((chart) => chart.update(animate ? undefined : 'none'));
    updateSummary(payload.summary);
    updateEmptyStates(chartsData);
}

function updateSummary(summary) {
    const values = {
        total: number.format(summary.total || 0),
        resolved: number.format(summary.resolved || 0),
        resolution_rate: `${number.format(summary.resolution_rate || 0)}%`,
        average_resolution_hours: `${number.format(summary.average_resolution_hours || 0)} h`,
    };
    Object.entries(values).forEach(([key, value]) => {
        const target = document.querySelector(`[data-analytics-summary="${key}"]`);
        if (target) target.textContent = value;
    });
}

function updateEmptyStates(data) {
    const totals = {
        evolution: (data.evolution.datasets || []).reduce((sum, item) => sum + (item.data || []).reduce((a, b) => a + Number(b || 0), 0), 0),
        status: (data.by_status.data || []).reduce((sum, value) => sum + Number(value || 0), 0),
        performance: (data.resolution_performance.resolved || []).reduce((sum, value) => sum + Number(value || 0), 0),
        city: (data.by_city.data || []).reduce((sum, value) => sum + Number(value || 0), 0),
        category: (data.by_category.data || []).reduce((sum, value) => sum + Number(value || 0), 0),
        rate: Number(data.resolution_rate.value || 0),
    };
    Object.entries(totals).forEach(([key, total]) => {
        const hint = document.querySelector(`[data-chart-empty="${key}"]`);
        if (hint) hint.hidden = total > 0;
    });
}

function buildQuery(form) {
    const params = new URLSearchParams();
    new FormData(form).forEach((value, key) => {
        if (String(value).trim() !== '') params.set(key, value);
    });
    return params;
}

function downloadBlob(filename, blob) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1200);
}

function downloadChartPng(chart, name) {
    const link = document.createElement('a');
    link.href = chart.toBase64Image('image/png', 1);
    link.download = `urbancare-${name}-${new Date().toISOString().slice(0, 10)}.png`;
    document.body.appendChild(link);
    link.click();
    link.remove();
}

async function downloadOverviewPng(charts, payload) {
    const scale = 2;
    const cellWidth = 900;
    const cellHeight = 420;
    const canvas = document.createElement('canvas');
    canvas.width = cellWidth * scale;
    canvas.height = (cellHeight * 3 + 118) * scale;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    ctx.scale(scale, scale);
    const colors = palette();
    ctx.fillStyle = isDark() ? '#101a14' : '#f5f3eb';
    ctx.fillRect(0, 0, cellWidth * 2, cellHeight * 3 + 118);
    ctx.fillStyle = colors.ink;
    ctx.font = '600 29px "Instrument Serif", Georgia, serif';
    ctx.fillText('UrbanCare · Analyses territoriales', 38, 46);
    ctx.fillStyle = colors.muted;
    ctx.font = '13px "DM Sans", Arial, sans-serif';
    ctx.fillText(tr(":v0 — :v1   ·   :v2 dossiers", {v0: (payload.filters.date_from), v1: (payload.filters.date_to), v2: (payload.summary.total)}), 40, 73);

    for (const [index, [key, chart]] of Object.entries(charts).entries()) {
        const col = index % 2;
        const row = Math.floor(index / 2);
        const x = 24 + col * cellWidth;
        const y = 96 + row * cellHeight;
        ctx.fillStyle = colors.surface;
        ctx.strokeStyle = isDark() ? '#304638' : '#e2dfd2';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.roundRect(x, y, cellWidth - 48, cellHeight - 18, 15);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = colors.ink;
        ctx.font = '700 16px "DM Sans", Arial, sans-serif';
        ctx.fillText(chartNames[key], x + 18, y + 28);
        const image = new Image();
        image.src = chart.toBase64Image('image/png', 1);
        await new Promise((resolve) => { image.onload = resolve; image.onerror = resolve; });
        if (image.complete && image.naturalWidth) ctx.drawImage(image, x + 12, y + 42, cellWidth - 72, cellHeight - 72);
    }

    canvas.toBlob((blob) => {
        if (blob) downloadBlob(`urbancare-analyses-${new Date().toISOString().slice(0, 10)}.png`, blob);
    }, 'image/png');
}

function csvCell(value) {
    const text = String(value ?? '');
    return `"${text.replaceAll('"', '""')}"`;
}

function exportCsv(payload) {
    const rows = [['Mesure', tr("Période"), tr("Série"), tr("Valeur")]];
    const charts = payload.charts;
    charts.evolution.datasets.forEach((dataset) => dataset.data.forEach((value, index) => rows.push([chartNames.evolution, charts.evolution.labels[index], dataset.label, value])));
    charts.by_status.labels.forEach((label, index) => rows.push([chartNames.status, label, 'Signalements', charts.by_status.data[index]]));
    charts.by_city.labels.forEach((label, index) => rows.push([chartNames.city, label, 'Signalements', charts.by_city.data[index]]));
    charts.resolution_performance.labels.forEach((label, index) => {
        rows.push([chartNames.performance, label, tr("Dossiers résolus"), charts.resolution_performance.resolved[index]]);
        rows.push([chartNames.performance, label, tr("Délai moyen (h)"), charts.resolution_performance.average_hours[index] ?? '']);
    });
    charts.by_category.labels.forEach((label, index) => rows.push([chartNames.category, label, 'Signalements', charts.by_category.data[index]]));
    rows.push([chartNames.rate, tr("Période sélectionnée"), tr("Taux de résolution (%)"), payload.summary.resolution_rate]);
    rows.push([tr("Résumé"), tr("Période sélectionnée"), tr("Dossiers analysés"), payload.summary.total]);
    rows.push([tr("Résumé"), tr("Période sélectionnée"), tr("Dossiers résolus"), payload.summary.resolved]);
    rows.push([tr("Résumé"), tr("Période sélectionnée"), tr("Délai moyen (h)"), payload.summary.average_resolution_hours]);
    const csv = `\ufeff${rows.map((row) => row.map(csvCell).join(';')).join('\r\n')}`;
    downloadBlob(`urbancare-analyses-${payload.filters.date_from}-${payload.filters.date_to}.csv`, new Blob([csv], { type: 'text/csv;charset=utf-8' }));
}

async function startAnalytics() {
    const root = document.querySelector('[data-analytics-endpoint]');
    if (!root) return;
    const initialNode = root.querySelector('[data-analytics-initial]');
    const form = root.querySelector('[data-analytics-form]');
    if (!initialNode || !form) return;

    let initial;
    try { initial = JSON.parse(initialNode.textContent); } catch { return; }

    const canvases = Object.fromEntries([...root.querySelectorAll('canvas[data-analytics-chart]')].map((canvas) => [canvas.dataset.analyticsChart, canvas]));
    if (Object.keys(canvases).length !== 6) return;

    const charts = createCharts(canvases, initial);
    let currentPayload = initial;
    let requestController;
    let requestNumber = 0;
    const feedback = root.querySelector('[data-analytics-feedback]');
    const citySelect = root.querySelector('[data-analytics-city]');
    const neighborhoodSelect = root.querySelector('[data-analytics-neighborhood]');

    const setFeedback = (message = '', type = '') => {
        feedback.textContent = message;
        feedback.classList.toggle('is-error', type === 'error');
        feedback.classList.toggle('is-success', type === 'success');
    };

    const syncNeighborhoods = (options, requestedValue = neighborhoodSelect.value) => {
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Tous les quartiers';
        neighborhoodSelect.replaceChildren(defaultOption);
        (options || []).forEach((item) => {
            const option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = item.label;
            neighborhoodSelect.appendChild(option);
        });
        neighborhoodSelect.value = [...neighborhoodSelect.options].some((option) => option.value === String(requestedValue))
            ? String(requestedValue)
            : '';
    };

    const refresh = async () => {
        const from = form.elements.date_from.value;
        const to = form.elements.date_to.value;
        if (from && to && from > to) {
            setFeedback(tr("La date de début doit précéder ou égaler la date de fin."), 'error');
            form.elements.date_to.setAttribute('aria-invalid', 'true');
            return;
        }
        form.elements.date_to.removeAttribute('aria-invalid');
        requestController?.abort();
        requestController = new AbortController();
        const currentRequest = ++requestNumber;
        root.classList.add('is-loading');
        setFeedback('Actualisation des indicateurs…');

        try {
            const url = new URL(root.dataset.analyticsEndpoint, window.location.href);
            url.search = buildQuery(form).toString();
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: requestController.signal,
            });
            const payload = await response.json();
            if (!response.ok) {
                const validationMessage = Object.values(payload.errors || {}).flat()[0];
                throw new Error(validationMessage || tr("Les analyses n’ont pas pu être actualisées."));
            }
            if (currentRequest !== requestNumber) return;
            currentPayload = payload;
            updateCharts(charts, payload);
            syncNeighborhoods(payload.options.neighborhoods);
            setFeedback(tr(":v0 dossiers · données actualisées à :v1", {v0: (number.format(payload.summary.total)), v1: (new Intl.DateTimeFormat(document.documentElement.lang, { hour: '2-digit', minute: '2-digit' }).format(new Date()))}), 'success');
        } catch (error) {
            if (error.name === 'AbortError') return;
            setFeedback(error.message || tr("Une erreur est survenue lors de l’actualisation."), 'error');
        } finally {
            if (currentRequest === requestNumber) root.classList.remove('is-loading');
        }
    };

    form.addEventListener('submit', (event) => { event.preventDefault(); refresh(); });
    form.addEventListener('change', (event) => {
        if (event.target === citySelect) syncNeighborhoods(initial.options.neighborhoods, '');
        refresh();
    });

    root.querySelector('[data-analytics-reset]')?.addEventListener('click', () => {
        form.elements.date_from.value = initial.filters.date_from;
        form.elements.date_to.value = initial.filters.date_to;
        form.elements.city_id.value = '';
        form.elements.neighborhood_id.value = '';
        form.elements.category_id.value = '';
        form.elements.granularity.value = 'monthly';
        form.elements.compare.checked = false;
        syncNeighborhoods([], '');
        refresh();
    });

    root.querySelectorAll('[data-chart-export]').forEach((button) => {
        button.addEventListener('click', () => {
            const key = button.dataset.chartExport;
            if (charts[key]) downloadChartPng(charts[key], key);
        });
    });

    root.querySelectorAll('[data-analytics-export]').forEach((button) => {
        button.addEventListener('click', async () => {
            const type = button.dataset.analyticsExport;
            if (type === 'csv') exportCsv(currentPayload);
            else if (type === 'pdf') window.print();
            else if (type === 'png') {
                button.disabled = true;
                try { await downloadOverviewPng(charts, currentPayload); }
                finally { button.disabled = false; }
            }
        });
    });

    document.addEventListener('urbancare:theme-change', () => {
        const colors = palette();
        Object.values(charts).forEach((chart) => {
            Object.values(chart.options.scales || {}).forEach((scale) => {
                if (scale.ticks) scale.ticks.color = colors.muted;
                if (scale.title) scale.title.color = colors.muted;
                if (scale.grid) scale.grid.color = colors.grid;
            });
            if (chart.options.plugins?.legend?.labels) chart.options.plugins.legend.labels.color = colors.muted;
            if (chart.options.plugins?.tooltip) chart.options.plugins.tooltip.backgroundColor = colors.tooltip;
        });
        updateCharts(charts, currentPayload, { animate: false });
    });
}

document.addEventListener('DOMContentLoaded', startAnalytics);
