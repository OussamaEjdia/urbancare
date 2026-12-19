import { tr } from './i18n';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import maplibreWorkerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

const MOROCCO_DEFAULT_CENTER = [31.7917, -7.0926];
const MOROCCO_DEFAULT_ZOOM = 6;
const MAP_REPORT_REQUESTS = new Map();

function fetchMapReports(url, signal) {
    let entry = MAP_REPORT_REQUESTS.get(url);
    if (!entry) {
        const controller = new AbortController();
        entry = { controller, consumers: 0, settled: false, promise: null };
        const request = fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal })
            .then((response) => {
                if (!response.ok) throw new Error(String(response.status));
                return response.json();
            });
        entry.promise = request.finally(() => {
            entry.settled = true;
            if (MAP_REPORT_REQUESTS.get(url) === entry) MAP_REPORT_REQUESTS.delete(url);
        });
        MAP_REPORT_REQUESTS.set(url, entry);
    }

    return new Promise((resolve, reject) => {
        if (signal.aborted) {
            reject(new DOMException('The operation was aborted.', 'AbortError'));
            return;
        }
        entry.consumers++;
        let active = true;
        const release = () => {
            if (!active) return;
            active = false;
            signal.removeEventListener('abort', onAbort);
            entry.consumers--;
            if (entry.consumers === 0 && !entry.settled) {
                if (MAP_REPORT_REQUESTS.get(url) === entry) MAP_REPORT_REQUESTS.delete(url);
                entry.controller.abort();
            }
        };
        const onAbort = () => {
            release();
            reject(new DOMException('The operation was aborted.', 'AbortError'));
        };
        signal.addEventListener('abort', onAbort, { once: true });
        entry.promise.then((data) => {
            if (active) { release(); resolve(data); }
        }, (error) => {
            if (active) { release(); reject(error); }
        });
    });
}

function hasValidCoordinates(item) {
    if (item.latitude === null || item.latitude === undefined || item.latitude === ''
        || item.longitude === null || item.longitude === undefined || item.longitude === '') return false;
    const latitude = Number(item.latitude);
    const longitude = Number(item.longitude);
    return Number.isFinite(latitude) && Math.abs(latitude) <= 90
        && Number.isFinite(longitude) && Math.abs(longitude) <= 180;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function createPinIcon(color = '#087F8C', size = 28) {
    const svg = `
        <svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${Math.round(size * 1.28)}" viewBox="0 0 28 36">
            <path d="M14 1C6.82 1 1 6.82 1 14c0 9.75 13 21 13 21s13-11.25 13-21C27 6.82 21.18 1 14 1z" fill="${escapeHtml(color)}" stroke="#FFFFFF" stroke-width="2"/>
            <circle cx="14" cy="14" r="5" fill="#FFFFFF"/>
        </svg>
    `;

    return L.divIcon({
        html: svg,
        className: 'uc-pin-icon',
        iconSize: [size, Math.round(size * 1.28)],
        iconAnchor: [Math.round(size / 2), Math.round(size * 1.28)],
        popupAnchor: [0, -Math.round(size * 1.1)],
    });
}

function addOsmTiles(map) {
    const zoom = map.zoomControl?.getContainer();
    for (const [selector, label] of [['.leaflet-control-zoom-in', 'Zoom avant'], ['.leaflet-control-zoom-out', 'Zoom arrière']]) {
        const button = zoom?.querySelector(selector);
        if (button) { button.title = tr(label); button.setAttribute('aria-label', tr(label)); }
    }
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        referrerPolicy: 'origin',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> ' + tr('contributeurs'),
    });
    const warning = document.createElement('div');
    warning.className = 'map-tile-warning';
    warning.hidden = true;
    warning.innerHTML = '<span role="status"></span> <button class="btn btn-outline btn-sm" type="button"></button>';
    warning.querySelector('span').textContent = tr('Le fond de carte est temporairement indisponible.');
    warning.querySelector('button').textContent = tr('Recharger le fond');
    map.getContainer().append(warning);

    let failedTiles = 0;
    let loadedTiles = 0;
    tiles.on('loading', () => { failedTiles = loadedTiles = 0; });
    tiles.on('tileerror', () => { failedTiles++; });
    tiles.on('tileload', () => { loadedTiles++; });
    tiles.on('load', () => { warning.hidden = failedTiles === 0 || loadedTiles > 0; });
    warning.querySelector('button').addEventListener('click', () => tiles.redraw());
    tiles.addTo(map);
}

function reportPreview(report, interactive) {
    const preview = document.createElement('article');
    preview.className = 'uc-map-preview';

    const photo = document.createElement('div');
    photo.className = "uc-map-preview-photo";
    const fallback = document.createElement('span');
    fallback.textContent = tr("Photo indisponible");
    photo.append(fallback);
    if (report.photo_url) {
        const image = document.createElement('img');
        image.alt = 'Photo du problème — ' + report.title;
        image.decoding = 'async';
        image.addEventListener('load', () => { fallback.hidden = true; }, { once: true });
        image.addEventListener('error', () => image.remove(), { once: true });
        image.src = report.photo_url;
        photo.append(image);
    }

    const body = document.createElement('div');
    body.className = 'uc-map-preview-body';
    const title = document.createElement('h3');
    title.textContent = report.title;
    body.append(title);

    if (report.category_name) {
        const category = document.createElement('p');
        category.className = 'uc-map-preview-category';
        category.textContent = tr(report.category_name);
        body.append(category);
    }
    if (report.description) {
        const description = document.createElement('p');
        description.textContent = report.description;
        body.append(description);
    }
    if (interactive) {
        const status = document.createElement('p');
        status.className = 'uc-map-preview-category';
        status.textContent = [report.status_label, report.reference, report.is_demo ? tr("Démo") : ''].filter(Boolean).join(' · ');
        body.append(status);
        if (report.detail_url) {
            const link = document.createElement('a');
            link.className = 'uc-map-preview-link';
            link.href = report.detail_url;
            link.textContent = tr('Consulter le dossier');
            body.append(link);
        }
        if (report.address) {
            const location = document.createElement('p');
            location.textContent = report.address;
            body.append(location);
        }
    }
    preview.append(photo, body);
    return preview;
}

function attachReportPreview(map, marker, report) {
    const pin = marker.getElement();
    pin.setAttribute('aria-label', report.title + ' — ' + report.status_label);
    marker.bindPopup(() => reportPreview(report, true), {
        className: 'uc-report-popup',
        maxWidth: 250,
        maxHeight: report.detail_url ? 310 : 240,
        autoPanPadding: [16, 16],
    });

    let tooltip = null;
    let hideTimer;
    const closePreview = () => {
        clearTimeout(hideTimer);
        tooltip?.remove();
        tooltip = null;
    };
    const scheduleClose = () => {
        clearTimeout(hideTimer);
        hideTimer = setTimeout(closePreview, 140);
    };
    const showPreview = () => {
        clearTimeout(hideTimer);
        if (tooltip || marker.isPopupOpen()) return;
        const point = map.latLngToContainerPoint(marker.getLatLng());
        const size = map.getSize();
        const direction = point.x < 135 ? 'right'
            : point.x > size.x - 135 ? 'left'
            : point.y < 245 ? 'bottom' : 'top';
        const offset = { right: [14, -14], left: [-14, -14], bottom: [0, 5], top: [0, -36] }[direction];
        tooltip = L.tooltip({ direction, offset, opacity: 1, interactive: true, className: 'uc-report-tooltip' })
            .setContent(reportPreview(report, false))
            .setLatLng(marker.getLatLng())
            .addTo(map);
        tooltip.getElement().addEventListener('pointerenter', () => clearTimeout(hideTimer));
        tooltip.getElement().addEventListener('pointerleave', scheduleClose);
    };

    pin.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'mouse' || event.pointerType === 'pen') showPreview();
    });
    pin.addEventListener('pointerleave', scheduleClose);
    pin.addEventListener('focus', () => {
        if (pin.matches(':focus-visible')) showPreview();
    });
    pin.addEventListener('blur', closePreview);
    pin.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closePreview();
        if (event.key === ' ') {
            event.preventDefault();
            marker.openPopup();
        }
    });
    marker.on('popupopen remove', closePreview);
}

const CATEGORY_GLYPHS = {
    road: '<path d="M8 3 4 21M16 3l4 18"/><path d="M12 4v3m0 4v3m0 4v2" stroke-dasharray="2 2"/>',
    light: '<path d="M8 20h8m-7-3h6"/><path d="M9 17a6 6 0 1 1 6 0"/><path d="M12 3v2m7 1.5-1.4 1.4M5.4 6.5 7 8"/>',
    trash: '<path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
    water: '<path d="M12 3s6 6.7 6 11a6 6 0 1 1-12 0c0-4.3 6-11 6-11Z"/><path d="M9 15a3 3 0 0 0 3 3"/>',
    tree: '<path d="M12 21v-7m0 0c-3 0-5-2-5-4a4 4 0 0 1 5-4 4 4 0 0 1 7 2c2 2 0 6-4 6"/><path d="M12 10c-2-4-6-3-7-1-2 3 0 6 4 6"/>',
    wrench: '<path d="M14.5 6.5a4 4 0 0 0-5.3 5.3L4 17l3 3 5.2-5.2a4 4 0 0 0 5.3-5.3l-2.4 2.4-3-3z"/>',
    sign: '<path d="M12 21V9m0 0H5l2.5-3L5 3h14l-2.5 3L19 9h-7Z"/>',
    pin: '<circle cx="12" cy="12" r="5"/>',
};

function incidentIcon(report) {
    const glyph = CATEGORY_GLYPHS[report.category_icon] || CATEGORY_GLYPHS.pin;
    const color = /^#[0-9a-f]{6}$/i.test(report.status_color || '') ? report.status_color : '#34795f';
    const priority = report.priority === 'urgent' ? 'is-urgent' : report.priority === 'high' ? 'is-high' : '';
    const html = `<span class="uc-incident-marker ${priority}" style="--marker-color:${color}" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${glyph}</svg></span>`;
    return L.divIcon({ html, className: 'uc-incident-icon', iconSize: [38, 38], iconAnchor: [17, 28], tooltipAnchor: [0, -22] });
}

function neighborhoodIcon() {
    return L.divIcon({
        html: '<span class="uc-neighborhood-marker" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15m6-12v15"/></svg></span>',
        className: 'uc-neighborhood-icon', iconSize: [31, 31], iconAnchor: [15, 15],
    });
}

function initExplorerMap(container) {
    const explorer = container.closest('[data-map-explorer]');
    if (!explorer) return;
    const baseScope = explorer.dataset.mapScope || 'public';
    const endpoint = explorer.dataset.mapEndpoint || '/api/map/reports';
    const detailTemplate = explorer.dataset.mapDetailTemplate || '/api/map/reports/__REPORT__';
    const neighborhoodsEndpoint = explorer.dataset.mapNeighborhoodsEndpoint || '/api/locations/neighborhoods';
    const analyticsTemplate = explorer.dataset.mapAnalyticsTemplate || '/api/map/neighborhoods/__NEIGHBORHOOD__/analytics';
    const predictionsEndpoint = explorer.dataset.mapPredictionsEndpoint || '';
    const agentRouteEndpoint = explorer.dataset.mapAgentRouteEndpoint || '';
    const initialLat = parseFloat(container.dataset.defaultLat);
    const initialLng = parseFloat(container.dataset.defaultLng);
    const initialZoom = parseInt(container.dataset.defaultZoom, 10);
    const validCenter = Number.isFinite(initialLat) && Math.abs(initialLat) <= 90
        && Number.isFinite(initialLng) && Math.abs(initialLng) <= 180;
    const center = validCenter ? [initialLat, initialLng] : MOROCCO_DEFAULT_CENTER;
    const zoom = Number.isFinite(initialZoom) ? initialZoom : MOROCCO_DEFAULT_ZOOM;

    const map = L.map(container, { minZoom: 2, maxZoom: 19, zoomControl: false }).setView(center, zoom);
    addOsmTiles(map);
    const stage = explorer.querySelector('[data-map-stage]');
    const map3dBox = explorer.querySelector('[data-map-3d-box]');
    const map3dToggle = explorer.querySelector('[data-map-3d-toggle]');
    const map3dStatus = explorer.querySelector('[data-map-3d-status]');

    const markers = L.layerGroup().addTo(map);
    const neighborhoods = L.layerGroup();
    map.createPane('uc-prediction-pane');
    map.getPane('uc-prediction-pane').style.zIndex = '475';
    const predictionsLayer = L.layerGroup();
    const routeMarkers = L.layerGroup();
    const form = explorer.querySelector('[data-map-filters]');
    const count = explorer.querySelector('[data-map-count]');
    const status = explorer.querySelector('[data-map-status]');
    const retry = explorer.querySelector('[data-map-retry]');
    const search = explorer.querySelector('[data-map-search]');
    const searchValue = explorer.querySelector('[data-map-search-value]');
    const inspector = explorer.querySelector('[data-map-inspector]');
    const inspectorContent = explorer.querySelector('[data-map-inspector-content]');
    const modeButtons = [...explorer.querySelectorAll('[data-map-mode]')];
    const timelineTrack = explorer.querySelector('[data-map-timeline-track]');
    const compareToggle = explorer.querySelector('[data-map-compare-toggle]');
    const comparePanel = explorer.querySelector('[data-map-compare-panel]');
    const compareHint = explorer.querySelector('[data-map-compare-hint]');
    const compareSummary = explorer.querySelector('[data-map-compare-summary]');
    const compareSlotButtons = [...explorer.querySelectorAll('[data-map-period-slot]')];
    const liveLabel = explorer.querySelector('[data-map-updated]');
    const liveIndicator = liveLabel?.closest('.map-atlas-live');
    const filterCount = explorer.querySelector('[data-map-filter-count]');
    const searchHint = explorer.querySelector('[data-map-search-hint]');
    const ownToggle = explorer.querySelector('[data-map-own-toggle]');
    const reportsToggle = explorer.querySelector('[data-map-reports-toggle]');
    const predictionToggle = explorer.querySelector('[data-map-prediction-toggle]');
    const predictionPanel = explorer.querySelector('[data-map-prediction-panel]');
    const predictionStatus = explorer.querySelector('[data-map-prediction-status]');
    const routeToggle = explorer.querySelector('[data-map-route-toggle]');
    const routePanel = explorer.querySelector('[data-map-route-panel]');
    const routeStatus = explorer.querySelector('[data-map-route-status]');
    const routeList = explorer.querySelector('[data-map-route-stops]');
    const detailCache = new Map();
    const neighborhoodCache = new Map();
    let reports = [];
    let timelineReports = [];
    let neighborhoodItems = [];
    let mode = 'clusters';
    explorer.dataset.mapMode = mode;
    let reportsVisible = true;
    let compareEnabled = false;
    let activeCompareSlot = 'a';
    const comparePeriods = { a: null, b: null };
    let selectedReportId = null;
    let activeAnalyticsRequest;
    let activeDetailRequest;
    let activeNeighborhoodRequest;
    let activePredictionRequest;
    let activeRouteRequest;
    let filterTimer;
    let moveTimer;
    let pollTimer;
    let activeRequest;
    let fitting = false;
    let lastFit = true;
    let ownMode = false;
    let predictionVisible = false;
    let routeVisible = false;
    let predictionTimer;
    let assignedTasks = [];
    let map3d = null;
    let map3dReady = false;
    let map3dLoadTimer;
    let map3dInteractionsBound = false;
    let predictionItems = [];
    let MapLibreMapClass;
    let MapLibrePopupClass;
    let map3dLoading = false;
    let map3dGeneration = 0;

    const is3dActive = () => Boolean(map3d && map3dBox && !map3dBox.hidden);
    const activeZoom = () => is3dActive() ? map3d.getZoom() : map.getZoom();
    const activeBounds = () => {
        if (!is3dActive()) return map.getBounds();
        const bounds = map3d.getBounds();
        return {
            getSouth: () => bounds.getSouth(), getWest: () => bounds.getWest(),
            getNorth: () => bounds.getNorth(), getEast: () => bounds.getEast(),
        };
    };
    const activeFlyTo = (latitude, longitude, targetZoom = 14) => {
        if (is3dActive()) map3d.flyTo({ center: [longitude, latitude], zoom: targetZoom, pitch: 54, bearing: map3d.getBearing(), duration: 650 });
        else map.flyTo([latitude, longitude], targetZoom, { duration: .6 });
    };
    const activeSetView = (latitude, longitude, targetZoom) => {
        if (is3dActive()) map3d.flyTo({ center: [longitude, latitude], zoom: targetZoom, pitch: 54, bearing: -12, duration: 500 });
        else map.setView([latitude, longitude], targetZoom, { animate: false });
    };
    const activeFitReportBounds = (items) => {
        if (!is3dActive()) {
            map.fitBounds(reportBounds(items), { padding: [44, 44], maxZoom: 12, animate: false });
            // Keep an agent's first view anchored on Morocco when assigned work spans distant cities.
            if (baseScope === 'agent' && map.getZoom() < 5) map.setZoom(5, { animate: false });
            return;
        }
        const bounds = reportBounds(items);
        const southWest = bounds.getSouthWest();
        const northEast = bounds.getNorthEast();
        map3d.fitBounds([[southWest.lng, southWest.lat], [northEast.lng, northEast.lat]], { padding: 54, maxZoom: 12, duration: 0 });
    };

    function set3dStatus(message, visible = true) {
        if (!map3dStatus) return;
        map3dStatus.textContent = message;
        map3dStatus.classList.toggle('sr-only', !visible);
        map3dStatus.hidden = !visible;
    }
    function reportFeatureCollection() {
        return {
            type: 'FeatureCollection',
            features: reports.map((report) => ({
                type: 'Feature',
                id: String(report.id),
                geometry: { type: 'Point', coordinates: [report.longitude, report.latitude] },
                properties: {
                    report_id: String(report.id),
                    color: /^#[0-9a-f]{6}$/i.test(report.status_color || '') ? report.status_color : '#34795f',
                    priority: report.priority || 'normal',
                    category: report.category_icon || 'pin',
                },
            })),
        };
    }
    function set3dSourceData(sourceId, data) {
        if (!map3dReady || !map3d?.getSource(sourceId)) return;
        map3d.getSource(sourceId).setData(data);
    }
    function pointCollection(items, properties) {
        return {
            type: 'FeatureCollection',
            features: items.filter(hasValidCoordinates).map((item) => ({
                type: 'Feature',
                geometry: { type: 'Point', coordinates: [Number(item.longitude), Number(item.latitude)] },
                properties: properties(item),
            })),
        };
    }
    function update3dLayerVisibility() {
        if (!map3dReady || !map3d) return;
        const layout = (id, visible) => {
            if (map3d.getLayer(id)) map3d.setLayoutProperty(id, 'visibility', visible ? 'visible' : 'none');
        };
        const activeReports = reportsVisible && reports.length > 0;
        layout('uc-report-clusters', activeReports && mode === 'clusters');
        layout('uc-report-cluster-count', activeReports && mode === 'clusters');
        layout('uc-report-points', activeReports && (mode === 'markers' || map3d.getZoom() >= 16));
        layout('uc-neighborhood-points', neighborhoodToggle?.getAttribute('aria-pressed') === 'true');
        layout('uc-neighborhood-labels', neighborhoodToggle?.getAttribute('aria-pressed') === 'true');
        layout('uc-prediction-points', predictionVisible);
        layout('uc-route-points', routeVisible);
        layout('uc-route-labels', routeVisible);
    }
    function update3dReportData() {
        const data = reportFeatureCollection();
        set3dSourceData('uc-reports-clustered', data);
        set3dSourceData("uc-reports-points-source", data);
        update3dLayerVisibility();
    }
    function update3dNeighborhoodData() {
        const data = pointCollection(neighborhoodItems, (item) => ({ id: String(item.id), name: item.name || tr('Quartier') }));
        set3dSourceData("uc-neighborhood-source", data);
        update3dLayerVisibility();
    }
    function update3dPredictionData(items) {
        const data = pointCollection(items, (item) => ({
            category: item.category_name ? tr(item.category_name) : tr("Récurrence observée"),
            history: Number(item.historical_reports) || 0,
            months: Number(item.active_months) || 0,
            recent: Number(item.reports_last_90_days) || 0,
            level: item.level || 'moderate',
        }));
        set3dSourceData("uc-prediction-source", data);
        update3dLayerVisibility();
    }
    function update3dRouteData(items) {
        const ordered = planStopOrder(items);
        const data = pointCollection(ordered, (item) => ({ id: String(item.id), step: ordered.indexOf(item) + 1 }));
        set3dSourceData("uc-route-source", data);
        update3dLayerVisibility();
    }
    function add3dLayers() {
        if (!map3d || !map3d.isStyleLoaded()) return;
        const styleLayers = map3d.getStyle().layers || [];
        const beforeLabels = styleLayers.find((layer) => layer.type === 'symbol')?.id;
        const addSource = (id, data, options = {}) => {
            if (!map3d.getSource(id)) map3d.addSource(id, { type: 'geojson', data, ...options });
        };
        addSource('uc-reports-clustered', reportFeatureCollection(), { cluster: true, clusterRadius: 48, clusterMaxZoom: 15 });
        addSource("uc-reports-points-source", reportFeatureCollection());
        addSource("uc-neighborhood-source", pointCollection(neighborhoodItems, (item) => ({ id: String(item.id), name: item.name || tr('Quartier') })));
        addSource("uc-prediction-source", pointCollection([], () => ({})));
        addSource("uc-route-source", pointCollection([], () => ({})));

        const paintPoint = {
            'circle-color': ['get', 'color'], 'circle-radius': ['match', ['get', 'priority'], 'urgent', 10, 'high', 8, 6],
            'circle-stroke-color': '#fffdf7', 'circle-stroke-width': 2, 'circle-opacity': .96,
        };
        if (!map3d.getLayer('uc-report-clusters')) map3d.addLayer({ id: 'uc-report-clusters', type: 'circle', source: 'uc-reports-clustered', filter: ['has', 'point_count'], paint: {
            'circle-color': ['step', ['get', 'point_count'], '#34795f', 10, '#d28a3f', 35, '#bc503d'],
            'circle-radius': ['step', ['get', 'point_count'], 18, 10, 23, 35, 29], 'circle-stroke-color': '#fffdf7', 'circle-stroke-width': 2,
        } }, beforeLabels);
        if (!map3d.getLayer('uc-report-cluster-count')) map3d.addLayer({ id: 'uc-report-cluster-count', type: 'symbol', source: 'uc-reports-clustered', filter: ['has', 'point_count'], layout: { 'text-field': ['get', 'point_count_abbreviated'], 'text-size': 12, 'text-font': ['Open Sans Bold'] }, paint: { 'text-color': '#ffffff' } }, beforeLabels);
        if (!map3d.getLayer('uc-report-points')) map3d.addLayer({ id: 'uc-report-points', type: 'circle', source: "uc-reports-points-source", paint: paintPoint }, beforeLabels);
        if (!map3d.getLayer('uc-neighborhood-points')) map3d.addLayer({ id: 'uc-neighborhood-points', type: 'circle', source: "uc-neighborhood-source", paint: { 'circle-radius': 7, 'circle-color': '#327b62', 'circle-stroke-color': '#f7f5eb', 'circle-stroke-width': 2 } }, beforeLabels);
        if (!map3d.getLayer('uc-neighborhood-labels')) map3d.addLayer({ id: 'uc-neighborhood-labels', type: 'symbol', source: "uc-neighborhood-source", layout: { 'text-field': ['get', 'name'], 'text-size': 11, 'text-offset': [0, 1.3], 'text-font': ['Open Sans Semibold'], 'text-optional': true }, paint: { 'text-color': '#174b39', 'text-halo-color': '#fffdf7', 'text-halo-width': 1.5 } }, beforeLabels);
        if (!map3d.getLayer('uc-prediction-points')) map3d.addLayer({ id: 'uc-prediction-points', type: 'circle', source: "uc-prediction-source", paint: {
            'circle-radius': ['match', ['get', 'level'], 'elevated', 17, 'moderate', 13, 10],
            'circle-color': ['match', ['get', 'level'], 'elevated', '#c24735', 'moderate', '#d98b37', '#e4bd58'],
            'circle-opacity': .34, 'circle-stroke-color': ['match', ['get', 'level'], 'elevated', '#a53025', 'moderate', '#b46b21', '#9a7b27'], 'circle-stroke-width': 2,
        } }, beforeLabels);
        if (!map3d.getLayer('uc-route-points')) map3d.addLayer({ id: 'uc-route-points', type: 'circle', source: "uc-route-source", paint: { 'circle-radius': 15, 'circle-color': '#173f34', 'circle-stroke-color': '#f1b66c', 'circle-stroke-width': 3 } }, beforeLabels);
        if (!map3d.getLayer('uc-route-labels')) map3d.addLayer({ id: 'uc-route-labels', type: 'symbol', source: "uc-route-source", layout: { 'text-field': ['get', 'step'], 'text-size': 12, 'text-font': ['Open Sans Bold'] }, paint: { 'text-color': '#fffdf7' } }, beforeLabels);

        if (!map3dInteractionsBound) {
        map3d.on('click', 'uc-report-points', (event) => {
            const id = event.features?.[0]?.properties?.report_id;
            const report = reports.find((item) => String(item.id) === String(id));
            if (report) selectReport(report);
        });
        map3d.on('click', 'uc-report-clusters', (event) => {
            const feature = event.features?.[0];
            if (!feature) return;
            map3d.getSource('uc-reports-clustered').getClusterExpansionZoom(Number(feature.properties.cluster_id))
                .then((targetZoom) => map3d?.easeTo({ center: feature.geometry.coordinates, zoom: targetZoom }))
                .catch(() => { status.textContent = tr('Impossible d’agrandir ce groupe de signalements.'); });
        });
        map3d.on('click', 'uc-neighborhood-points', (event) => {
            const item = neighborhoodItems.find((neighborhood) => String(neighborhood.id) === String(event.features?.[0]?.properties?.id));
            if (item) selectNeighborhood(item);
        });
        map3d.on('click', 'uc-prediction-points', (event) => {
            const properties = event.features?.[0]?.properties;
            if (!properties) return;
            const popup = document.createElement('div'); popup.className = 'map-prediction-popup';
            const title = document.createElement('strong'); title.textContent = properties.category;
            const details = document.createElement('span'); details.textContent = tr(':history historiques sur :months mois actifs; :recent sur les 90 derniers jours.', properties);
            const disclaimer = document.createElement('small'); disclaimer.textContent = tr("Récurrence agrégée observée, pas un incident confirmé.");
            popup.append(title, details, disclaimer);
            new MapLibrePopupClass({ closeButton: true, maxWidth: '280px' }).setLngLat(event.lngLat).setDOMContent(popup).addTo(map3d);
        });
        map3d.on('click', 'uc-route-points', (event) => {
            const id = event.features?.[0]?.properties?.id;
            const report = reports.find((item) => String(item.id) === String(id));
            if (report) selectReport(report);
        });
        for (const layerId of ['uc-report-points', 'uc-report-clusters', 'uc-neighborhood-points', 'uc-prediction-points', 'uc-route-points']) {
            map3d.on('mouseenter', layerId, () => { map3d.getCanvas().style.cursor = 'pointer'; });
            map3d.on('mouseleave', layerId, () => { map3d.getCanvas().style.cursor = ''; });
        }
        map3dInteractionsBound = true;
        }
        map3dReady = true;
        map3dLoading = false;
        update3dReportData();
        update3dNeighborhoodData();
        update3dPredictionData(predictionItems);
        update3dRouteData(assignedTasks);
        update3dLayerVisibility();
        set3dStatus(tr("Bâtiments 3D selon les géométries et hauteurs cartographiées disponibles. Inclinez ou faites pivoter la carte pour explorer."), false);
        clearTimeout(map3dLoadTimer);
        status.textContent = tr("Vue 3D active · bâtiments et hauteurs présents dans les données cartographiques.");
    }
    const current3dStyle = () => 'https://tiles.openfreemap.org/styles/liberty';
    function leave3d(message = '') {
        map3dGeneration++;
        map3dLoading = false;
        if (map3d) {
            const center3d = map3d.getCenter();
            const zoom3d = map3d.getZoom();
            clearTimeout(map3dLoadTimer);
            map3d.remove();
            map3d = null;
            map3dReady = false;
            map3dInteractionsBound = false;
            if (center3d) map.setView([center3d.lat, center3d.lng], Math.min(19, Math.max(2, zoom3d)), { animate: false });
        }
        if (stage) delete stage.dataset.mapRenderer;
        if (map3dBox) map3dBox.hidden = true;
        map3dToggle?.setAttribute('aria-pressed', 'false');
        if (map3dToggle) map3dToggle.querySelector('span:last-child').textContent = tr('Vue 3D');
        set3dStatus(message, Boolean(message));
        map.invalidateSize({ pan: false });
        if (message) status.textContent = message;
        if (lastFit) loadReports(false, { poll: true, silent: true });
    }
    async function enter3d() {
        if (!map3dBox || !stage || map3d || map3dLoading) return;
        map3dLoading = true;
        const generation = ++map3dGeneration;
        let initialCenter = map.getCenter();
        let initialZoom = map.getZoom();
        if (initialZoom < 12) {
            const citySelect = form?.elements.city_id;
            const selectedCity = citySelect?.selectedOptions?.[0];
            const cityOption = selectedCity?.dataset.lat && selectedCity?.dataset.lng
                ? selectedCity
                : [...(citySelect?.options || [])].find((option) => option.value && option.dataset.lat && option.dataset.lng);
            if (cityOption) initialCenter = L.latLng(Number(cityOption.dataset.lat), Number(cityOption.dataset.lng));
            else if (reports.length) initialCenter = reportBounds(reports).getCenter();
            initialZoom = 14.5;
        }
        map3dBox.hidden = false;
        stage.dataset.mapRenderer = '3d';
        map3dToggle?.setAttribute('aria-pressed', 'true');
        if (map3dToggle) map3dToggle.querySelector('span:last-child').textContent = tr('Vue 2D');
        map3dInteractionsBound = false;
        try {
            set3dStatus(tr("Chargement du moteur 3D et des bâtiments cartographiés…"), true);
            const [mapModule] = await Promise.all([
                import('maplibre-gl'),
                import('maplibre-gl/dist/maplibre-gl.css'),
            ]);
            if (generation !== map3dGeneration) return;
            MapLibreMapClass = mapModule.Map;
            MapLibrePopupClass = mapModule.Popup;
            mapModule.setWorkerUrl(maplibreWorkerUrl);
            set3dStatus(tr("Chargement du fond vectoriel et des bâtiments cartographiés…"), true);
            map3d = new MapLibreMapClass({
                container: map3dBox,
                style: current3dStyle(),
                center: [initialCenter.lng, initialCenter.lat],
                zoom: Math.min(19, Math.max(2, initialZoom)),
                pitch: 54,
                bearing: -12,
                maxPitch: 60,
                minZoom: 2,
                maxZoom: 19,
                attributionControl: true,
                antialias: false,
                cooperativeGestures: true,
            });
            map3d.on('style.load', add3dLayers);
            map3d.on('moveend', () => {
                if (!is3dActive()) return;
                clearTimeout(moveTimer);
                moveTimer = setTimeout(() => loadReports(false), 240);
                if (predictionVisible) schedulePredictionRefresh();
            });
            map3d.on('error', (event) => {
                if (!map3dReady && event.error) {
                    console.error('UrbanCare 3D map style error:', event.error);
                    set3dStatus(tr("Le fond 3D ne répond pas. Vérifiez la connexion puis revenez en 2D."), true);
                }
            });
            map3dLoadTimer = setTimeout(() => {
                if (map3d && !map3dReady) leave3d(tr("Le fond 3D a mis trop de temps à répondre. La carte 2D reste disponible."));
            }, 20000);
        } catch (error) {
            console.error('UrbanCare 3D map initialization failed:', error);
            leave3d(tr("Impossible d’initialiser la vue 3D dans ce navigateur. La carte 2D reste disponible."));
        }
    }
    map3dToggle?.addEventListener('click', () => map3d || map3dLoading ? leave3d() : enter3d());

    const effectiveScope = () => ownMode ? 'citizen' : baseScope;
    const reportBounds = (items) => L.latLngBounds(items.map((report) => [report.latitude, report.longitude]));

    function showInspector() {
        if (inspector) inspector.hidden = false;
    }
    function closeInspector() {
        if (inspector) inspector.hidden = true;
        selectedReportId = null;
        activeDetailRequest?.abort();
        activeAnalyticsRequest?.abort();
    }
    function setRoutePanel(open) {
        routeVisible = open;
        if (routePanel) routePanel.hidden = !open;
        routeToggle?.setAttribute('aria-pressed', String(open));
        if (open) {
            if (!map.hasLayer(routeMarkers)) routeMarkers.addTo(map);
            loadAssignedRoute();
        } else {
            activeRouteRequest?.abort();
            routeMarkers.clearLayers();
            map.removeLayer(routeMarkers);
        }
        update3dLayerVisibility();
    }
    function closeRoutePanel() { setRoutePanel(false); }
    function directDistanceKm(a, b) {
        const radians = (degrees) => degrees * Math.PI / 180;
        const dLat = radians(b.latitude - a.latitude);
        const dLng = radians(b.longitude - a.longitude);
        const lat1 = radians(a.latitude);
        const lat2 = radians(b.latitude);
        const chord = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) ** 2;
        return 6371 * 2 * Math.atan2(Math.sqrt(chord), Math.sqrt(1 - chord));
    }
    function planStopOrder(items) {
        const priorityRank = { urgent: 0, high: 1, normal: 2, low: 3 };
        const pending = items.slice();
        pending.sort((a, b) => (priorityRank[a.priority] ?? 2) - (priorityRank[b.priority] ?? 2)
            || String(a.created_at || '').localeCompare(String(b.created_at || '')));
        const ordered = pending.length ? [pending.shift()] : [];
        while (pending.length) {
            const current = ordered[ordered.length - 1];
            pending.sort((a, b) => {
                const cost = (item) => directDistanceKm(current, item) / (1 + Math.max(0, 3 - (priorityRank[item.priority] ?? 2)) * .28);
                return cost(a) - cost(b) || (priorityRank[a.priority] ?? 2) - (priorityRank[b.priority] ?? 2);
            });
            ordered.push(pending.shift());
        }
        return ordered;
    }
    function renderAssignedRoute(items) {
        if (!routeList || !routeStatus) return;
        routeMarkers.clearLayers();
        routeList.replaceChildren();
        update3dRouteData(planStopOrder(items));
        if (!items.length) {
            routeStatus.textContent = tr("Aucun dossier actif géolocalisé ne vous est actuellement affecté.");
            return;
        }
        const ordered = items;
        let totalKm = 0;
        ordered.forEach((stop, index) => {
            if (index > 0) totalKm += directDistanceKm(ordered[index - 1], stop);
            const icon = L.divIcon({
                html: `<span class="uc-route-stop" aria-hidden="true"><i>${index + 1}</i></span>`,
                className: 'uc-route-stop-wrap', iconSize: [32, 32], iconAnchor: [16, 16],
            });
            L.marker([stop.latitude, stop.longitude], { icon, keyboard: true, title: tr('Étape :number · :title', {number: index + 1, title: stop.title}) })
                .bindTooltip(tr('Étape :number · :priority', {number: index + 1, priority: stop.priority_label}))
                .addTo(routeMarkers);

            const item = document.createElement('li');
            const focus = document.createElement('button');
            focus.type = 'button'; focus.className = 'map-route-focus';
            focus.textContent = `${index + 1}. ${stop.title} · ${stop.priority_label}`;
            focus.addEventListener('click', () => activeFlyTo(stop.latitude, stop.longitude, Math.max(activeZoom(), 15)));
            const meta = document.createElement('span');
            const legKm = index ? directDistanceKm(ordered[index - 1], stop) : null;
            meta.textContent = `${(stop.category_name ? tr(stop.category_name) : tr("Signalement"))}${legKm === null ? tr(" · première étape") : tr(" · :v0 km à vol d’oiseau", {v0: (legKm.toFixed(1))})}`;
            const link = document.createElement('a'); link.href = stop.detail_url; link.textContent = stop.reference || tr('Ouvrir le dossier');
            item.append(focus, meta, link); routeList.append(item);
        });
        routeStatus.textContent = tr('Arrêts affectés : :count · :distance km cumulés à vol d’oiseau · recalculé à :time.', {
            count: ordered.length,
            distance: totalKm.toFixed(1),
            time: new Intl.DateTimeFormat(document.documentElement.lang + '-MA', { hour: '2-digit', minute: '2-digit' }).format(new Date()),
        });
    }
    async function loadAssignedRoute() {
        if (!routeVisible || !agentRouteEndpoint || !routeStatus) return;
        activeRouteRequest?.abort();
        const request = new AbortController(); activeRouteRequest = request;
        routeStatus.textContent = tr("Actualisation des dossiers affectés…");
        try {
            const response = await fetch(agentRouteEndpoint, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error(String(response.status));
            const data = await response.json();
            if (activeRouteRequest !== request || !routeVisible) return;
            assignedTasks = (data.stops || []).filter(hasValidCoordinates)
                .map((stop) => ({ ...stop, latitude: Number(stop.latitude), longitude: Number(stop.longitude) }));
            renderAssignedRoute(assignedTasks);
        } catch (error) {
            if (error.name !== 'AbortError' && activeRouteRequest === request) routeStatus.textContent = tr("La liste des tâches affectées est temporairement indisponible.");
        }
    }
    function renderPredictionFeatures(items) {
        predictionItems = items;
        predictionsLayer.clearLayers();
        for (const item of items) {
            const color = item.level === 'elevated' ? '#c24735' : item.level === 'moderate' ? '#d98b37' : '#e4bd58';
            const radius = item.level === 'elevated' ? 15 : item.level === 'moderate' ? 12 : 9;
            const marker = L.circleMarker([item.latitude, item.longitude], {
                pane: 'uc-prediction-pane', radius, color, weight: 2, opacity: .92,
                fillColor: color, fillOpacity: .27,
            }).addTo(predictionsLayer);
            const popup = document.createElement('div'); popup.className = 'map-prediction-popup';
            const heading = document.createElement('strong'); heading.textContent = item.category_name ? tr(item.category_name) : tr("Catégorie inconnue");
            const detail = document.createElement('span'); detail.textContent = tr(':history signalements observés sur :months mois actifs; :recent sur les 90 derniers jours.', {
                history: item.historical_reports, months: item.active_months, recent: item.reports_last_90_days,
            });
            const note = document.createElement('small'); note.textContent = tr("Indicateur agrégé de récurrence, pas un incident confirmé.");
            popup.append(heading, detail, note); marker.bindPopup(popup);
        }
        update3dPredictionData(items);
    }
    async function loadPredictions() {
        if (!predictionVisible || !predictionsEndpoint || !predictionStatus) return;
        activePredictionRequest?.abort();
        const request = new AbortController(); activePredictionRequest = request;
        const bounds = activeBounds();
        const params = new URLSearchParams({
            south: String(bounds.getSouth()), west: String(bounds.getWest()),
            north: String(bounds.getNorth()), east: String(bounds.getEast()),
        });
        const categoryId = form?.elements.category_id?.value;
        if (categoryId) params.set('category_id', categoryId);
        predictionStatus.textContent = tr("Analyse de l’historique agrégé…");
        try {
            const response = await fetch(`${predictionsEndpoint}?${params}`, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error(String(response.status));
            const data = await response.json();
            if (activePredictionRequest !== request || !predictionVisible) return;
            renderPredictionFeatures(data.predictions || []);
            const filterNote = categoryId ? tr(" pour la catégorie sélectionnée") : '';
            predictionStatus.textContent = data.status === 'ready'
                ? tr('Zones avec une récurrence observée : :count:filter. Période : :from – :to; horizon indicatif : 90 jours. :method', {
                    count: data.predictions.length, filter: filterNote, from: data.history_from, to: data.history_to, method: data.method,
                })
                : data.status === 'no_recent_signal'
                    ? tr("Historique suffisant, sans récurrence récente répondant aux critères:v0. Période : :v1 – :v2.", {v0: (filterNote), v1: (data.history_from), v2: (data.history_to)})
                    : tr("Historique insuffisant : au moins 4 dossiers sur 3 mois distincts et une activité dans les 90 derniers jours sont requis par zone et catégorie:v0. Période analysée : :v1 – :v2.", {v0: (filterNote), v1: (data.history_from), v2: (data.history_to)});
        } catch (error) {
            if (error.name !== 'AbortError' && activePredictionRequest === request) predictionStatus.textContent = tr('L’analyse historique est temporairement indisponible.');
        }
    }
    function schedulePredictionRefresh() {
        if (!predictionVisible) return;
        clearTimeout(predictionTimer);
        predictionTimer = setTimeout(loadPredictions, 360);
    }
    function renderReportDetail(report) {
        if (!inspectorContent) return;
        inspectorContent.replaceChildren();
        const photo = document.createElement('div');
        photo.className = "map-inspector-photo";
        photo.textContent = tr("Aucune photo publique");
        if (report.photo_url) {
            const image = document.createElement('img');
            image.alt = tr('Photo : :title', {title: report.title || tr('signalement')});
            image.loading = 'lazy';
            photo.textContent = tr("Chargement de la photo…");
            image.addEventListener('load', () => photo.replaceChildren(image), { once: true });
            image.addEventListener('error', () => { photo.textContent = tr("Photo indisponible"); }, { once: true });
            image.src = report.photo_url;
        }
        const reference = document.createElement('div');
        reference.className = 'map-inspector-reference';
        reference.textContent = report.reference ? tr('DOSSIER :reference', {reference: report.reference}) : tr('DOSSIER URBANCARE');
        const title = document.createElement('h3');
        title.textContent = report.title || tr("Signalement urbain");
        const chips = document.createElement('div');
        chips.className = 'map-chip-row';
        const chip = (label, color, className = '') => {
            const item = document.createElement('span');
            item.className = `map-chip ${className}`;
            if (/^#[0-9a-f]{6}$/i.test(color || '')) {
                item.style.setProperty('--chip-bg', `${color}1c`);
                item.style.setProperty('--chip-text', color);
            }
            item.textContent = label;
            chips.append(item);
        };
        chip(report.status_label || tr("Statut inconnu"), report.status_color);
        chip(report.priority_label || tr("Priorité normale"), '', `map-priority-${report.priority || 'normal'}`);
        if (report.category_name) chip(tr(report.category_name), report.category_color);

        const description = document.createElement('p');
        description.className = 'map-inspector-description';
        description.textContent = report.description || tr('Aucune description fournie.');
        const facts = document.createElement('dl');
        facts.className = 'map-inspector-facts';
        const addFact = (label, value) => {
            if (!value) return;
            const row = document.createElement('div'); row.className = 'map-inspector-fact';
            const term = document.createElement('dt'); term.textContent = label;
            const definition = document.createElement('dd'); definition.textContent = value;
            facts.append(row); row.append(term, definition);
        };
        addFact('Emplacement', [report.address, report.neighborhood_name, report.city_name].filter(Boolean).join(', '));
        addFact(tr("Signalé le"), report.created_at);
        addFact(tr("Agent affecté"), report.assigned_agent_name);
        addFact(tr("Coordonnées"), `${Number(report.latitude).toFixed(5)}, ${Number(report.longitude).toFixed(5)}`);
        const link = document.createElement('a');
        link.className = 'map-detail-link'; link.href = report.detail_url || '#'; link.textContent = tr('Ouvrir le dossier complet →');
        inspectorContent.append(photo, reference, title, chips, description, facts, link);
        showInspector();
    }
    function renderAnalytics(data) {
        if (!inspectorContent) return;
        inspectorContent.replaceChildren();
        const headingLabel = document.createElement('div'); headingLabel.className = 'map-inspector-reference'; headingLabel.textContent = tr('ANALYSE DU QUARTIER');
        const title = document.createElement('h3'); title.textContent = data.neighborhood?.name || tr('Quartier');
        const city = document.createElement('p'); city.className = 'map-inspector-description'; city.textContent = data.neighborhood?.city_name || tr("Maroc");
        const metrics = document.createElement('div'); metrics.className = 'map-analytics-metrics';
        const metric = (value, label) => { const item = document.createElement('div'); item.className = 'map-analytics-metric'; const n = document.createElement('strong'); n.textContent = value; const t = document.createElement('span'); t.textContent = label; item.append(n, t); metrics.append(item); };
        metric(data.total, tr('signalements visibles')); metric(data.resolved, tr("résolus")); metric(data.pending, tr('en attente')); metric(`${data.resolution_rate}%`, tr("taux de résolution"));
        const average = document.createElement('p'); average.className = 'map-inspector-description'; average.textContent = data.average_resolution_hours === null ? tr("Le délai moyen apparaîtra lorsque des dossiers seront résolus.") : tr("Délai moyen de résolution : :v0 h", {v0: (data.average_resolution_hours)});
        const list = document.createElement('div'); list.className = 'map-analytics-categories';
        if (data.by_category?.length) {
            for (const item of data.by_category) { const row = document.createElement('div'); row.className = 'map-analytics-category'; const label = document.createElement('span'); label.textContent = tr(item.name); const value = document.createElement('b'); value.textContent = item.count; row.append(label, value); list.append(row); }
        } else { const empty = document.createElement('p'); empty.className = 'map-analytics-empty'; empty.textContent = tr("Aucun signalement correspondant dans ce quartier."); list.append(empty); }
        inspectorContent.append(headingLabel, title, city, metrics, average, list);
        showInspector();
    }
    async function selectReport(report) {
        if (predictionVisible) predictionToggle?.click();
        selectedReportId = report.id;
        showInspector();
        if (detailCache.has(report.id)) { renderReportDetail(detailCache.get(report.id)); return; }
        inspectorContent.replaceChildren();
        const loading = document.createElement('p'); loading.className = 'map-inspector-description'; loading.textContent = tr('Ouverture du dossier…'); inspectorContent.append(loading);
        activeDetailRequest?.abort();
        const request = new AbortController(); activeDetailRequest = request;
        try {
            const url = detailTemplate.replace('__REPORT__', encodeURIComponent(report.id));
            const response = await fetch(`${url}?scope=${encodeURIComponent(effectiveScope())}`, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error(String(response.status));
            const data = await response.json();
            if (activeDetailRequest !== request || selectedReportId !== report.id) return;
            detailCache.set(report.id, data.report);
            renderReportDetail(data.report);
        } catch (error) {
            if (error.name === 'AbortError') return;
            if (selectedReportId === report.id) { loading.textContent = tr("Impossible de charger les détails du dossier."); }
        }
    }
    async function loadNeighborhoodAnalytics(neighborhoodId) {
        activeAnalyticsRequest?.abort();
        const request = new AbortController(); activeAnalyticsRequest = request;
        showInspector();
        inspectorContent.replaceChildren();
        const loading = document.createElement('p'); loading.className = 'map-inspector-description'; loading.textContent = tr('Calcul des indicateurs du quartier…'); inspectorContent.append(loading);
        try {
            const url = analyticsTemplate.replace('__NEIGHBORHOOD__', encodeURIComponent(neighborhoodId));
            const params = new URLSearchParams({ scope: effectiveScope() });
            if (form) {
                for (const [name, value] of new FormData(form)) {
                    if (value.trim()) params.set(name, value.trim());
                }
            }
            if (searchValue?.value) params.set('search', searchValue.value.trim());
            const response = await fetch(`${url}?${params}`, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error(String(response.status));
            const data = await response.json();
            if (activeAnalyticsRequest === request) renderAnalytics(data);
        } catch (error) {
            if (error.name !== 'AbortError' && activeAnalyticsRequest === request) loading.textContent = tr('Les indicateurs de ce quartier sont indisponibles.');
        }
    }
    function selectNeighborhood(neighborhood) {
        if (predictionVisible) predictionToggle?.click();
        const neighborhoodSelect = form?.querySelector('[data-map-neighborhood-select]');
        if (!neighborhoodSelect) return;
        neighborhoodSelect.value = String(neighborhood.id);
        neighborhoodSelect.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function syncReportLayers() {
        explorer.dataset.mapMode = mode;
        update3dLayerVisibility();
        if (reportsVisible) {
            if (!map.hasLayer(markers)) markers.addTo(map);
            renderMarkers();
        } else {
            markers.clearLayers();
            map.removeLayer(markers);
        }
    }
    function renderMarkers() {
        markers.clearLayers();
        update3dReportData();
        if (!reportsVisible) return;
        if (mode === 'markers' || map.getZoom() >= 17) {
            for (const report of reports) addReportMarker(report);
            return;
        }
        const cellSize = 54;
        const buckets = new Map();
        for (const report of reports) {
            const point = map.project([report.latitude, report.longitude], map.getZoom());
            const key = `${Math.floor(point.x / cellSize)}:${Math.floor(point.y / cellSize)}`;
            if (!buckets.has(key)) buckets.set(key, []);
            buckets.get(key).push(report);
        }
        for (const group of buckets.values()) {
            if (group.length === 1) { addReportMarker(group[0]); continue; }
            const bounds = reportBounds(group);
            const cluster = L.marker(bounds.getCenter(), {
                icon: L.divIcon({ html: `<span class="uc-map-cluster">${group.length}</span>`, className: 'uc-map-cluster-wrap', iconSize: [44, 44], iconAnchor: [22, 22] }),
                keyboard: true,
                title: tr(":v0 signalements — zoomer pour les séparer", {v0: (group.length)}),
            }).addTo(markers);
            cluster.on('click', () => map.fitBounds(bounds, { padding: [48, 48], maxZoom: Math.min(17, map.getZoom() + 4) }));
        }
    }
    function addReportMarker(report) {
        const marker = L.marker([report.latitude, report.longitude], {
            icon: incidentIcon(report), autoPanOnFocus: false, keyboard: true,
            title: `${report.title} — ${report.status_label}`,
        }).addTo(markers);
        marker.on('click', () => { if (routeVisible) closeRoutePanel(); selectReport(report); });
        const element = marker.getElement();
        element?.setAttribute('aria-label', `${report.title} — ${report.status_label}`);
        element?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); selectReport(report); }
        });
    }
    function renderTimeline() {
        if (!timelineTrack) return;
        const focusedMonth = timelineTrack.contains(document.activeElement)
            ? document.activeElement.dataset.mapMonth
            : null;
        const months = new Map();
        for (const report of timelineReports) {
            const key = report.created_at_iso?.slice(0, 7);
            if (key && /^\d{4}-\d{2}$/.test(key)) months.set(key, (months.get(key) || 0) + 1);
        }
        const ordered = [...months.keys()].sort().slice(-12);
        timelineTrack.replaceChildren();
        if (!ordered.length) {
            const empty = document.createElement('span'); empty.className = 'map-timeline-empty'; empty.textContent = tr("Aucune activité datée dans cette vue pour les filtres choisis."); timelineTrack.append(empty); renderComparison(); return;
        }
        const max = Math.max(...ordered.map((key) => months.get(key)));
        const fromValue = form?.elements.date_from?.value || '';
        const toValue = form?.elements.date_to?.value || '';
        for (const key of ordered) {
            const [year, month] = key.split('-').map(Number);
            const start = `${key}-01`;
            const lastDay = new Date(year, month, 0).getDate();
            const end = `${year}-${String(month).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
            const button = document.createElement('button');
            button.type = 'button'; button.className = 'map-timeline-month';
            const compareSlot = compareEnabled && comparePeriods.a === key ? 'a'
                : compareEnabled && comparePeriods.b === key ? 'b' : '';
            button.dataset.mapMonth = key;
            if (compareSlot) button.dataset.comparePeriod = compareSlot;
            button.setAttribute('aria-pressed', String(compareSlot !== '' || (fromValue === start && toValue === end)));
            button.setAttribute('aria-label', `${new Intl.DateTimeFormat(document.documentElement.lang + '-MA', { month: 'long', year: 'numeric' }).format(new Date(year, month - 1, 1))} : ${months.get(key)} signalements`);
            const bar = document.createElement('i'); bar.className = 'map-timeline-bar'; bar.style.height = `${Math.max(4, 28 * months.get(key) / max)}px`;
            const label = document.createElement('span'); label.className = 'map-timeline-label'; label.textContent = new Intl.DateTimeFormat(document.documentElement.lang + '-MA', { month: 'short' }).format(new Date(year, month - 1, 1));
            button.append(bar, label);
            button.addEventListener('click', () => {
                if (compareEnabled) comparePeriods[activeCompareSlot] = key;
                form.elements.date_from.value = start;
                form.elements.date_to.value = end;
                updateFilterCount();
                renderComparison();
                renderTimeline();
                loadReports(true);
            });
            timelineTrack.append(button);
        }
        if (focusedMonth) timelineTrack.querySelector(`[data-map-month="${focusedMonth}"]`)?.focus({ preventScroll: true });
        renderComparison();
    }
    function renderComparison() {
        if (!comparePanel || !compareHint || !compareSummary) return;
        const periodA = comparePeriods.a;
        const periodB = comparePeriods.b;
        compareHint.hidden = !compareEnabled || Boolean(periodA && periodB);
        compareSummary.hidden = !compareEnabled || !periodA || !periodB;
        if (!compareEnabled || !periodA || !periodB) {
            if (compareEnabled) compareHint.textContent = periodA
                ? tr("Période A choisie. Sélectionnez Période B et choisissez un autre mois.")
                : tr("Choisissez un mois pour A, puis sélectionnez B pour comparer.");
            return;
        }
        if (periodA === periodB) {
            compareHint.hidden = false;
            compareHint.textContent = tr("Choisissez deux mois différents pour comparer l’activité.");
            compareSummary.hidden = true;
            return;
        }
        const countFor = (key) => timelineReports.filter((report) => report.created_at_iso?.slice(0, 7) === key).length;
        const totalA = countFor(periodA);
        const totalB = countFor(periodB);
        const difference = totalB - totalA;
        const periodLabel = (key) => {
            const [year, month] = key.split('-').map(Number);
            return new Intl.DateTimeFormat(document.documentElement.lang + '-MA', { month: 'short', year: 'numeric' }).format(new Date(year, month - 1, 1));
        };
        compareSummary.replaceChildren();
        const metric = (label, value, detail, className = '') => {
            const item = document.createElement('div'); item.className = `map-compare-metric ${className}`;
            const name = document.createElement('span'); name.textContent = label;
            const number = document.createElement('strong'); number.textContent = value;
            const note = document.createElement('small'); note.textContent = detail;
            item.append(name, number, note); compareSummary.append(item);
        };
        metric(`A · ${periodLabel(periodA)}`, String(totalA), tr('signalements'));
        metric(`B · ${periodLabel(periodB)}`, String(totalB), tr('signalements'));
        metric(tr("Écart B − A"), `${difference > 0 ? '+' : ''}${difference}`, difference > 0 ? tr("hausse") : difference < 0 ? tr("baisse") : tr("activité identique"), 'is-delta');
    }
    function updateFilterCount() {
        if (!form || !filterCount) return;
        const active = [...new FormData(form)].filter(([name, value]) => name !== 'search' && String(value).trim()).length + (searchValue?.value ? 1 : 0);
        filterCount.textContent = String(active);
    }
    async function loadNeighborhoodCenters() {
        if (!explorer.querySelector('[data-map-neighborhood-toggle]')?.getAttribute('aria-pressed') || explorer.querySelector('[data-map-neighborhood-toggle]')?.getAttribute('aria-pressed') !== 'true') return;
        const cityId = form?.elements.city_id?.value || '';
        if (neighborhoodCache.has(cityId)) { renderNeighborhoodCenters(neighborhoodCache.get(cityId)); return; }
        activeNeighborhoodRequest?.abort();
        const request = new AbortController(); activeNeighborhoodRequest = request;
        const params = new URLSearchParams(); if (cityId) params.set('city_id', cityId);
        try {
            const response = await fetch(`${neighborhoodsEndpoint}?${params}`, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error(String(response.status));
            const data = await response.json();
            const valid = (data.neighborhoods || []).filter(hasValidCoordinates);
            neighborhoodCache.set(cityId, valid);
            if (activeNeighborhoodRequest === request && neighborhoodToggle?.getAttribute('aria-pressed') === 'true') {
                renderNeighborhoodCenters(valid);
            }
        } catch (error) {
            if (error.name !== 'AbortError') { status.textContent = tr('Les centres de quartier ne sont pas disponibles.'); }
        }
    }
    function addNeighborhoodMarker(item) {
        const marker = L.marker([Number(item.latitude), Number(item.longitude)], { icon: neighborhoodIcon(), keyboard: true, title: `${item.name} — centre indicatif du quartier` }).addTo(neighborhoods);
        marker.bindTooltip(tr(':name · centre indicatif', {name: item.name}), { direction: 'top' });
        marker.on('click', () => selectNeighborhood(item));
    }
    function drawNeighborhoodMarkers() {
        neighborhoods.clearLayers();
        if (map.getZoom() >= 10) {
            for (const item of neighborhoodItems) addNeighborhoodMarker(item);
        } else {
            const groups = new Map();
            for (const item of neighborhoodItems) {
                const point = map.project([Number(item.latitude), Number(item.longitude)], map.getZoom());
                const key = `${Math.floor(point.x / 42)}:${Math.floor(point.y / 42)}`;
                if (!groups.has(key)) groups.set(key, []);
                groups.get(key).push(item);
            }
            for (const group of groups.values()) {
                if (group.length === 1) { addNeighborhoodMarker(group[0]); continue; }
                const bounds = L.latLngBounds(group.map((item) => [Number(item.latitude), Number(item.longitude)]));
                const cluster = L.marker(bounds.getCenter(), {
                    icon: L.divIcon({ html: `<span class="uc-map-cluster uc-map-neighborhood-cluster">${group.length}</span>`, className: 'uc-map-cluster-wrap', iconSize: [44, 44], iconAnchor: [22, 22] }),
                    keyboard: true,
                    title: `${group.length} centres de quartier — zoomer pour choisir`,
                }).addTo(neighborhoods);
                cluster.on('click', () => map.fitBounds(bounds, { padding: [52, 52], maxZoom: Math.min(13, map.getZoom() + 5) }));
            }
        }
        if (!map.hasLayer(neighborhoods)) neighborhoods.addTo(map);
        update3dNeighborhoodData();
    }
    function renderNeighborhoodCenters(items) {
        neighborhoodItems = items;
        drawNeighborhoodMarkers();
        update3dNeighborhoodData();
    }

    async function loadReports(fit = true, options = {}) {
        if (activeRequest && !options.force) activeRequest.abort();
        clearTimeout(moveTimer);
        clearTimeout(filterTimer);
        lastFit = fit;
        const request = new AbortController();
        activeRequest = request;
        const params = new URLSearchParams({ scope: effectiveScope() });
        if (form) {
            for (const [name, value] of new FormData(form)) {
                if (value.trim()) params.set(name, value.trim());
            }
        }
        if (searchValue?.value) params.set('search', searchValue.value.trim());
        if (!fit || options.poll) {
            const bounds = activeBounds();
            const clamp = (value, limit) => Math.max(-limit, Math.min(limit, value));
            params.set('south', clamp(bounds.getSouth(), 90));
            params.set('west', clamp(bounds.getWest(), 180));
            params.set('north', clamp(bounds.getNorth(), 90));
            params.set('east', clamp(bounds.getEast(), 180));
        }

        if (retry) retry.hidden = true;
        if (!options.silent) status.textContent = tr("Chargement des signalements…");
        try {
            const data = await fetchMapReports(endpoint + '?' + params, request.signal);
            if (activeRequest !== request) return;
            const previousSelected = selectedReportId ? reports.find((report) => report.id === selectedReportId) : null;
            reports = (data.reports || []).filter(hasValidCoordinates)
                .map((report) => ({ ...report, latitude: Number(report.latitude), longitude: Number(report.longitude) }));
            if (!form?.elements.date_from?.value && !form?.elements.date_to?.value) timelineReports = reports.slice();
            else if (!timelineReports.length) timelineReports = reports.slice();
            renderMarkers();
            renderTimeline();
            count.textContent = `${reports.length} ${reports.length === 1 ? tr("signalement") : tr('signalements')}`;
            status.textContent = reports.length
                ? (baseScope === 'agent'
                    ? tr("Sélectionnez un repère ou un quartier.")
                    : tr("Sélectionnez un repère ou un quartier pour explorer les données."))
                : tr("Aucun signalement dans cette vue avec les filtres choisis.");
            liveLabel.textContent = tr("Données actualisées à :v0", {v0: (new Intl.DateTimeFormat(document.documentElement.lang + '-MA', { hour: '2-digit', minute: '2-digit' }).format(new Date()))});
            liveIndicator?.classList.remove('is-error', 'is-stale');
            if (fit && reports.length && !options.poll) {
                fitting = true;
                suppressNextMoveFetch = true;
                activeFitReportBounds(reports);
                fitting = false;
                clearTimeout(fitGuard);
                fitGuard = setTimeout(() => { suppressNextMoveFetch = false; }, 120);
            }
            if (selectedReportId) {
                const latestSelected = reports.find((report) => report.id === selectedReportId);
                if (!latestSelected) {
                    closeInspector();
                } else if (options.poll && previousSelected && [
                    'updated_at_iso', 'status', 'priority', 'assigned_agent_name',
                ].some((field) => previousSelected[field] !== latestSelected[field])) {
                    detailCache.delete(latestSelected.id);
                    selectReport(latestSelected);
                }
            }
            if (predictionVisible) schedulePredictionRefresh();
        } catch (error) {
            if (error.name === 'AbortError' || activeRequest !== request) return;
            status.textContent = tr('Impossible d’actualiser les signalements.');
            liveLabel.textContent = tr("Connexion aux données interrompue");
            liveIndicator?.classList.add('is-error');
            if (retry) retry.hidden = false;
        } finally {
            if (activeRequest === request) activeRequest = null;
        }
    }

    let suppressNextMoveFetch = false;
    let fitGuard;
    retry?.addEventListener('click', () => loadReports(lastFit));
    map.on('moveend', () => {
        if (fitting || suppressNextMoveFetch) { suppressNextMoveFetch = false; clearTimeout(fitGuard); return; }
        clearTimeout(moveTimer);
        moveTimer = setTimeout(() => loadReports(false), 220);
        if (predictionVisible) schedulePredictionRefresh();
    });
    map.on('zoomend resize moveend', () => {
        renderMarkers();
        if (neighborhoodToggle?.getAttribute('aria-pressed') === 'true') drawNeighborhoodMarkers();
    });
    explorer.querySelector('[data-map-zoom-in]')?.addEventListener('click', () => is3dActive() ? map3d.zoomIn() : map.zoomIn());
    explorer.querySelector('[data-map-zoom-out]')?.addEventListener('click', () => is3dActive() ? map3d.zoomOut() : map.zoomOut());
    explorer.querySelector('[data-map-home]')?.addEventListener('click', () => activeSetView(center[0], center[1], zoom));
    explorer.querySelector('[data-map-locate]')?.addEventListener('click', () => {
        if (!navigator.geolocation) { status.textContent = tr("La géolocalisation n’est pas disponible dans ce navigateur."); return; }
        status.textContent = tr("Recherche de votre position…");
        navigator.geolocation.getCurrentPosition((position) => {
            const { latitude, longitude } = position.coords;
            if (latitude < 20 || latitude > 36.5 || longitude < -17.5 || longitude > -.5) { status.textContent = tr("La position actuelle semble hors du Maroc."); return; }
            activeFlyTo(latitude, longitude, 14);
        }, () => { status.textContent = tr("Position indisponible. Vérifiez l’autorisation de géolocalisation."); }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
    });
    explorer.querySelector('[data-map-inspector-close]')?.addEventListener('click', closeInspector);

    predictionToggle?.addEventListener('click', () => {
        predictionVisible = predictionToggle.getAttribute('aria-pressed') !== 'true';
        predictionToggle.setAttribute('aria-pressed', String(predictionVisible));
        predictionPanel.hidden = !predictionVisible;
        if (predictionVisible) {
            if (!map.hasLayer(predictionsLayer)) predictionsLayer.addTo(map);
            loadPredictions();
        } else {
            activePredictionRequest?.abort();
            predictionsLayer.clearLayers();
            map.removeLayer(predictionsLayer);
        }
        update3dLayerVisibility();
    });
    explorer.querySelector('[data-map-prediction-close]')?.addEventListener('click', () => predictionToggle?.click());
    routeToggle?.addEventListener('click', () => {
        const open = routeToggle.getAttribute('aria-pressed') !== 'true';
        if (open) closeInspector();
        setRoutePanel(open);
    });
    explorer.querySelector('[data-map-route-close]')?.addEventListener('click', closeRoutePanel);

    for (const button of modeButtons) {
        button.addEventListener('click', () => {
            mode = button.dataset.mapMode;
            modeButtons.forEach((item) => item.setAttribute('aria-pressed', item === button ? 'true' : 'false'));
            syncReportLayers();
            status.textContent = mode === 'clusters'
                ? tr("Les repères proches sont regroupés selon le niveau de zoom.")
                : tr("Chaque repère représente un signalement.");
        });
    }
    reportsToggle?.addEventListener('click', () => {
        reportsVisible = !reportsVisible;
        reportsToggle.setAttribute('aria-pressed', String(reportsVisible));
        reportsToggle.title = reportsVisible ? tr("Masquer les signalements") : tr("Afficher les signalements");
        syncReportLayers();
        status.textContent = reportsVisible ? tr("La couche des signalements est affichée.") : tr("La couche des signalements est masquée.");
    });

    compareToggle?.addEventListener('click', () => {
        compareEnabled = compareToggle.getAttribute('aria-pressed') !== 'true';
        compareToggle.setAttribute('aria-pressed', String(compareEnabled));
        comparePanel.hidden = !compareEnabled;
        renderComparison();
        renderTimeline();
    });
    compareSlotButtons.forEach((button) => button.addEventListener('click', () => {
        activeCompareSlot = button.dataset.mapPeriodSlot;
        compareSlotButtons.forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
        const month = comparePeriods[activeCompareSlot];
        if (month && form) {
            const [year, monthNumber] = month.split('-').map(Number);
            const lastDay = new Date(year, monthNumber, 0).getDate();
            form.elements.date_from.value = `${month}-01`;
            form.elements.date_to.value = `${month}-${String(lastDay).padStart(2, '0')}`;
            updateFilterCount();
            loadReports(true);
        }
        renderComparison();
        renderTimeline();
    }));
    const neighborhoodToggle = explorer.querySelector('[data-map-neighborhood-toggle]');
    neighborhoodToggle?.addEventListener('click', () => {
        const enabled = neighborhoodToggle.getAttribute('aria-pressed') !== 'true';
        neighborhoodToggle.setAttribute('aria-pressed', enabled ? 'true' : 'false');
        if (enabled) {
            loadNeighborhoodCenters();
        } else {
            activeNeighborhoodRequest?.abort();
            map.removeLayer(neighborhoods);
            neighborhoods.clearLayers();
        }
        update3dLayerVisibility();
    });
    ownToggle?.addEventListener('click', () => {
        ownMode = !ownMode;
        ownToggle.setAttribute('aria-pressed', ownMode ? 'true' : 'false');
        if (searchHint) { searchHint.hidden = false; searchHint.textContent = ownMode ? tr("Vue privée : seuls vos signalements sont affichés.") : tr("Vue publique : seuls les dossiers visibles par tous sont affichés."); setTimeout(() => { searchHint.hidden = true; }, 3600); }
        closeInspector();
        detailCache.clear();
        loadReports(true);
    });

    if (form) {
        const scheduleFilter = () => {
            clearTimeout(filterTimer);
            updateFilterCount();
            filterTimer = setTimeout(() => loadReports(), 320);
        };
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            loadReports();
        });
        form.addEventListener('change', (event) => {
            if (!['date_from', 'date_to'].includes(event.target.name)) {
                form.elements.date_from.value = '';
                form.elements.date_to.value = '';
            }
            scheduleFilter();
        });
        form.elements.city_id?.addEventListener('change', (event) => {
            const selected = event.target.selectedOptions[0];
            if (selected?.dataset.lat && selected?.dataset.lng) activeFlyTo(Number(selected.dataset.lat), Number(selected.dataset.lng), 12);
            if (neighborhoodToggle?.getAttribute('aria-pressed') === 'true') loadNeighborhoodCenters();
        });
        form.querySelector('[data-map-neighborhood-select]')?.addEventListener('change', (event) => {
            const selected = event.target.selectedOptions[0];
            if (selected?.dataset.lat && selected?.dataset.lng) activeFlyTo(Number(selected.dataset.lat), Number(selected.dataset.lng), 14);
            if (event.target.value) loadNeighborhoodAnalytics(Number(event.target.value));
        });
        search?.addEventListener('input', () => {
            if (searchValue) searchValue.value = search.value.trim();
            if (form.elements.date_from.value || form.elements.date_to.value) {
                form.elements.date_from.value = '';
                form.elements.date_to.value = '';
            }
            updateFilterCount();
            clearTimeout(filterTimer);
            filterTimer = setTimeout(() => loadReports(), 400);
        });
        search?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') { event.preventDefault(); clearTimeout(filterTimer); loadReports(); }
        });
        form.querySelector('[data-map-reset]')?.addEventListener('click', () => {
            form.reset();
            if (search) search.value = '';
            if (searchValue) searchValue.value = '';
            updateFilterCount();
            fitting = true;
            suppressNextMoveFetch = true;
            activeSetView(center[0], center[1], zoom);
            fitting = false;
            clearTimeout(fitGuard);
            fitGuard = setTimeout(() => { suppressNextMoveFetch = false; }, 120);
            loadReports();
        });
    }

    explorer.querySelector('[data-map-time-reset]')?.addEventListener('click', () => {
        if (!form) return;
        form.elements.date_from.value = '';
        form.elements.date_to.value = '';
        comparePeriods.a = null;
        comparePeriods.b = null;
        updateFilterCount();
        renderComparison();
        renderTimeline();
        loadReports(true);
    });

    document.addEventListener('visibilitychange', () => {
        clearInterval(pollTimer);
        if (!document.hidden) loadReports(false, { poll: true, silent: true });
    });
    pollTimer = setInterval(() => {
        if (!document.hidden && !activeRequest && !filterTimer && !moveTimer) loadReports(false, { poll: true, silent: true });
        else if (liveLabel && document.hidden) liveIndicator?.classList.add('is-stale');
        if (!document.hidden && routeVisible) loadAssignedRoute();
    }, 30000);

    updateFilterCount();
    loadReports();
}


function initPickerMap(container) {
    const latInput = document.getElementById(container.dataset.latInput || 'latitude');
    const lngInput = document.getElementById(container.dataset.lngInput || 'longitude');
    const addressInput = document.getElementById(container.dataset.addressInput || 'address');
    const coordsLabel = document.querySelector('[data-picker-coords]');
    const feedbackEl = document.querySelector('[data-picker-feedback]');
    const geolocateBtn = document.querySelector('[data-geolocate-btn]');
    const searchInput = document.querySelector('[data-map-search-input]');
    const searchBtn = document.querySelector('[data-map-search-btn]');
    const searchResultsBox = document.querySelector('[data-map-search-results]');
    const citySelect = document.querySelector('[data-city-select]');
    const neighborhoodSelect = document.getElementById('neighborhood_id');

    const savedLat = parseFloat(latInput?.value || '');
    const savedLng = parseFloat(lngInput?.value || '');
    const hasSaved = !Number.isNaN(savedLat) && !Number.isNaN(savedLng);

    const startLat = hasSaved ? savedLat : MOROCCO_DEFAULT_CENTER[0];
    const startLng = hasSaved ? savedLng : MOROCCO_DEFAULT_CENTER[1];
    const startZoom = hasSaved ? 15 : MOROCCO_DEFAULT_ZOOM;

    const map = L.map(container).setView([startLat, startLng], startZoom);
    addOsmTiles(map);

    let marker = null;

    function updateCoordsDisplay(lat, lng) {
        if (latInput) latInput.value = lat.toFixed(7);
        if (lngInput) lngInput.value = lng.toFixed(7);
        if (coordsLabel) {
            coordsLabel.textContent = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
        }
    }

    async function reverseGeocode(lat, lng) {
        if (!addressInput) return;
        if (feedbackEl) {
            feedbackEl.textContent = tr("Recherche de l’adresse approximative...");
        }

        try {
            const res = await fetch(`/api/geocode/reverse?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error('Reverse failed');
            const data = await res.json();
            if (data.address) {
                addressInput.value = data.address;
            }
            if (feedbackEl) {
                feedbackEl.textContent = data.source === 'nominatim'
                    ? tr("Adresse récupérée via OpenStreetMap / Nominatim.")
                    : tr("Coordonnées enregistrées. Vous pouvez préciser l’adresse manuellement.");
            }
        } catch {
            if (feedbackEl) {
                feedbackEl.textContent = tr("Position sélectionnée. Précisez l’adresse ci-dessous si besoin.");
            }
        }
    }

    function setMarkerPosition(lat, lng, shouldReverse = true, zoomLevel = null) {
        if (!marker) {
            marker = L.marker([lat, lng], {
                draggable: true,
                icon: createPinIcon('#087F8C', 32),
            }).addTo(map);

            marker.on('dragend', () => {
                const pos = marker.getLatLng();
                updateCoordsDisplay(pos.lat, pos.lng);
                reverseGeocode(pos.lat, pos.lng);
            });
        } else {
            marker.setLatLng([lat, lng]);
        }

        updateCoordsDisplay(lat, lng);
        if (zoomLevel) {
            map.setView([lat, lng], zoomLevel);
        }
        if (shouldReverse) {
            reverseGeocode(lat, lng);
        }
    }

    if (hasSaved) {
        setMarkerPosition(savedLat, savedLng, false, null);
    }

    map.on('click', (e) => {
        setMarkerPosition(e.latlng.lat, e.latlng.lng, true, Math.max(map.getZoom(), 14));
    });

    // Geolocation button
    geolocateBtn?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            if (feedbackEl) {
                feedbackEl.textContent = tr("La géolocalisation n’est pas prise en charge par ce navigateur.");
            }
            return;
        }

        if (feedbackEl) {
            feedbackEl.textContent = tr("Demande de votre position GPS en cours...");
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                if (lat < 20.0 || lat > 36.5 || lng < -17.5 || lng > -0.5) {
                    if (feedbackEl) {
                        feedbackEl.textContent = tr("La position détectée semble hors du Maroc. Cliquez manuellement sur la carte.");
                    }
                    return;
                }
                setMarkerPosition(lat, lng, true, 16);
            },
            (err) => {
                const messages = {
                    1: tr("Autorisation de géolocalisation refusée. Vous pouvez cliquer directement sur la carte."),
                    2: tr("Position GPS indisponible actuellement. Utilisez la recherche ou cliquez sur la carte."),
                    3: tr("Délai de localisation dépassé. Cliquez sur la carte pour positionner le marqueur."),
                };
                if (feedbackEl) {
                    feedbackEl.textContent = messages[err.code] || tr("Impossible d’obtenir votre position actuelle.");
                }
            },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
        );
    });

    // Address/City search
    async function runAddressSearch() {
        const q = (searchInput?.value || '').trim();
        if (q.length < 2) {
            if (feedbackEl) feedbackEl.textContent = tr("Saisissez au moins 2 caractères pour rechercher une ville ou rue.");
            return;
        }

        if (feedbackEl) feedbackEl.textContent = tr("Recherche en cours...");
        if (searchResultsBox) searchResultsBox.innerHTML = '';

        try {
            const res = await fetch(`/api/geocode/search?q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            const results = data.results || [];

            if (!searchResultsBox) return;

            if (results.length === 0) {
                if (feedbackEl) feedbackEl.textContent = tr("Aucun résultat trouvé au Maroc pour cette recherche.");
                return;
            }

            results.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'search-result-btn';
                btn.textContent = item.label;
                btn.addEventListener('click', () => {
                    setMarkerPosition(item.latitude, item.longitude, false, 15);
                    if (addressInput && !addressInput.value.trim()) {
                        addressInput.value = item.label;
                    } else if (addressInput) {
                        addressInput.value = item.label;
                    }
                    searchResultsBox.innerHTML = '';
                    if (feedbackEl) feedbackEl.textContent = tr("Emplacement sélectionné depuis la recherche.");
                });
                searchResultsBox.appendChild(btn);
            });

            if (feedbackEl) feedbackEl.textContent = tr(":v0 suggestion(s) trouvée(s).", {v0: (results.length)});
        } catch {
            if (feedbackEl) feedbackEl.textContent = tr("Erreur lors de la recherche d’adresse.");
        }
    }

    searchBtn?.addEventListener('click', runAddressSearch);
    searchInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            runAddressSearch();
        }
    });

    citySelect?.addEventListener('change', () => {
        const opt = citySelect.selectedOptions[0];
        if (opt?.dataset.lat && opt?.dataset.lng) {
            map.flyTo([parseFloat(opt.dataset.lat), parseFloat(opt.dataset.lng)], 12);
        }
    });

    neighborhoodSelect?.addEventListener('change', () => {
        const opt = neighborhoodSelect.selectedOptions[0];
        if (opt?.dataset.lat && opt?.dataset.lng) {
            map.flyTo([parseFloat(opt.dataset.lat), parseFloat(opt.dataset.lng)], 14);
        }
    });
}

function initSingleMap(container) {
    const lat = parseFloat(container.dataset.lat);
    const lng = parseFloat(container.dataset.lng);
    if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) {
        container.textContent = tr("L’emplacement de ce signalement est indisponible.");
        return;
    }
    const color = container.dataset.statusColor || '#087F8C';

    const map = L.map(container).setView([lat, lng], 15);
    addOsmTiles(map);

    const marker = L.marker([lat, lng], { icon: createPinIcon(color, 32), autoPanOnFocus: false }).addTo(map);
    attachReportPreview(map, marker, {
        title: container.dataset.title,
        status_label: container.dataset.statusLabel,
        reference: container.dataset.reference,
        category_name: container.dataset.category,
        description: container.dataset.description,
        photo_url: container.dataset.photo,
        address: container.dataset.address,
        is_demo: container.dataset.demo === '1',
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-urbancare-map]').forEach((container) => {
        const mode = container.dataset.urbancareMap;
        if (mode === 'explorer') {
            initExplorerMap(container);
        } else if (mode === 'picker') {
            initPickerMap(container);
        } else if (mode === 'single') {
            initSingleMap(container);
        }
    });
});
