import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const MOROCCO_DEFAULT_CENTER = [31.7917, -7.0926];
const MOROCCO_DEFAULT_ZOOM = 6;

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
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        referrerPolicy: 'origin',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributeurs',
    });
    const warning = document.createElement('div');
    warning.className = 'map-tile-warning';
    warning.hidden = true;
    warning.innerHTML = '<span role="status">Le fond de carte est temporairement indisponible.</span> <button class="btn btn-outline btn-sm" type="button">Recharger le fond</button>';
    map.getContainer().after(warning);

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
    photo.className = 'uc-map-preview-photo';
    const fallback = document.createElement('span');
    fallback.textContent = 'Photo indisponible';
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
        category.textContent = report.category_name;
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
        status.textContent = [report.status_label, report.reference, report.is_demo ? 'Démo' : ''].filter(Boolean).join(' · ');
        body.append(status);
        if (report.detail_url) {
            const link = document.createElement('a');
            link.className = 'uc-map-preview-link';
            link.href = report.detail_url;
            link.textContent = 'Consulter le dossier';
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

function initExplorerMap(container) {
    const scope = container.dataset.mapScope || 'public';
    const endpoint = container.dataset.mapEndpoint || '/api/map/reports';
    const initialLat = parseFloat(container.dataset.defaultLat);
    const initialLng = parseFloat(container.dataset.defaultLng);
    const initialZoom = parseInt(container.dataset.defaultZoom, 10);
    const validCenter = Number.isFinite(initialLat) && Math.abs(initialLat) <= 90
        && Number.isFinite(initialLng) && Math.abs(initialLng) <= 180;
    const center = validCenter ? [initialLat, initialLng] : MOROCCO_DEFAULT_CENTER;
    const zoom = Number.isFinite(initialZoom) ? initialZoom : MOROCCO_DEFAULT_ZOOM;

    const map = L.map(container, { minZoom: 2, maxZoom: 19 }).setView(center, zoom);
    addOsmTiles(map);

    const markers = L.layerGroup().addTo(map);
    const explorer = container.closest('[data-map-explorer]');
    const form = explorer.querySelector('[data-map-filters]');
    const count = explorer.querySelector('[data-map-count]');
    const status = explorer.querySelector('[data-map-status]');
    const retry = explorer.querySelector('[data-map-retry]');

    let filterTimer;
    let moveTimer;
    let activeRequest;
    let fitting = false;
    let popupAutoPan = false;
    let centerBeforePopup;
    let lastFit = true;

    async function loadReports(fit = true) {
        clearTimeout(moveTimer);
        clearTimeout(filterTimer);
        lastFit = fit;
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;
        const params = new URLSearchParams({ scope });
        if (form) {
            for (const [name, value] of new FormData(form)) {
                if (value.trim()) params.set(name, value.trim());
            }
        }
        if (!fit) {
            const bounds = map.getBounds();
            const clamp = (value, limit) => Math.max(-limit, Math.min(limit, value));
            params.set('south', clamp(bounds.getSouth(), 90));
            params.set('west', clamp(bounds.getWest(), 180));
            params.set('north', clamp(bounds.getNorth(), 90));
            params.set('east', clamp(bounds.getEast(), 180));
        }

        retry.hidden = true;
        status.textContent = 'Chargement des signalements…';
        try {
            const response = await fetch(endpoint + '?' + params, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });
            if (!response.ok) throw new Error(String(response.status));
            const { reports } = await response.json();
            if (activeRequest !== request) return;

            const positions = [];
            markers.clearLayers();
            for (const report of reports) {
                if (!Number.isFinite(report.latitude) || !Number.isFinite(report.longitude)) continue;
                const position = [report.latitude, report.longitude];
                const marker = L.marker(position, {
                    icon: createPinIcon(report.status_color || '#236457'),
                    autoPanOnFocus: false,
                }).addTo(markers);
                attachReportPreview(map, marker, report);
                positions.push(position);
            }

            count.textContent = positions.length + (positions.length === 1 ? ' signalement' : ' signalements');
            status.textContent = positions.length
                ? 'Sélectionnez un repère pour consulter le dossier.'
                : 'Aucun signalement dans cette vue.';
            if (fit && positions.length) {
                fitting = true;
                map.fitBounds(L.latLngBounds(positions), { padding: [44, 44], maxZoom: 12, animate: false });
                fitting = false;
            }
        } catch (error) {
            if (error.name === 'AbortError' || activeRequest !== request) return;
            status.textContent = 'Impossible d’actualiser les signalements.';
            retry.hidden = false;
        }
    }

    retry.addEventListener('click', () => loadReports(lastFit));
    map.on('autopanstart', () => {
        centerBeforePopup ??= map.getCenter();
        popupAutoPan = true;
    });
    map.on('popupclose', () => {
        if (!centerBeforePopup) return;
        const center = centerBeforePopup;
        centerBeforePopup = null;
        fitting = true;
        map.panTo(center, { animate: false });
        fitting = false;
    });
    map.on('moveend', () => {
        if (popupAutoPan) {
            // Refreshing the marker layer here would remove the popup just opened.
            popupAutoPan = false;
            return;
        }
        if (fitting) return;
        centerBeforePopup = null;
        clearTimeout(moveTimer);
        moveTimer = setTimeout(() => loadReports(false), 220);
    });

    if (form) {
        const scheduleFilter = () => {
            clearTimeout(filterTimer);
            filterTimer = setTimeout(() => loadReports(), 320);
        };
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            loadReports();
        });
        form.addEventListener('change', scheduleFilter);
        form.querySelector('input[name="search"]')?.addEventListener('input', scheduleFilter);
        form.querySelector('[data-map-reset]')?.addEventListener('click', () => {
            form.reset();
            form.querySelector('[data-city-select]')?.dispatchEvent(new Event('change'));
            map.setView(center, zoom);
            loadReports();
        });
    }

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
            feedbackEl.textContent = 'Recherche de l’adresse approximative...';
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
                    ? 'Adresse récupérée via OpenStreetMap / Nominatim.'
                    : 'Coordonnées enregistrées. Vous pouvez préciser l’adresse manuellement.';
            }
        } catch {
            if (feedbackEl) {
                feedbackEl.textContent = 'Position sélectionnée. Précisez l’adresse ci-dessous si besoin.';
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
                feedbackEl.textContent = 'La géolocalisation n’est pas prise en charge par ce navigateur.';
            }
            return;
        }

        if (feedbackEl) {
            feedbackEl.textContent = 'Demande de votre position GPS en cours...';
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                if (lat < 20.0 || lat > 36.5 || lng < -17.5 || lng > -0.5) {
                    if (feedbackEl) {
                        feedbackEl.textContent = 'La position détectée semble hors du Maroc. Cliquez manuellement sur la carte.';
                    }
                    return;
                }
                setMarkerPosition(lat, lng, true, 16);
            },
            (err) => {
                const messages = {
                    1: 'Autorisation de géolocalisation refusée. Vous pouvez cliquer directement sur la carte.',
                    2: 'Position GPS indisponible actuellement. Utilisez la recherche ou cliquez sur la carte.',
                    3: 'Délai de localisation dépassé. Cliquez sur la carte pour positionner le marqueur.',
                };
                if (feedbackEl) {
                    feedbackEl.textContent = messages[err.code] || 'Impossible d’obtenir votre position actuelle.';
                }
            },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
        );
    });

    // Address/City search
    async function runAddressSearch() {
        const q = (searchInput?.value || '').trim();
        if (q.length < 2) {
            if (feedbackEl) feedbackEl.textContent = 'Saisissez au moins 2 caractères pour rechercher une ville ou rue.';
            return;
        }

        if (feedbackEl) feedbackEl.textContent = 'Recherche en cours...';
        if (searchResultsBox) searchResultsBox.innerHTML = '';

        try {
            const res = await fetch(`/api/geocode/search?q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            const results = data.results || [];

            if (!searchResultsBox) return;

            if (results.length === 0) {
                if (feedbackEl) feedbackEl.textContent = 'Aucun résultat trouvé au Maroc pour cette recherche.';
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
                    if (feedbackEl) feedbackEl.textContent = 'Emplacement sélectionné depuis la recherche.';
                });
                searchResultsBox.appendChild(btn);
            });

            if (feedbackEl) feedbackEl.textContent = `${results.length} suggestion(s) trouvée(s).`;
        } catch {
            if (feedbackEl) feedbackEl.textContent = 'Erreur lors de la recherche d’adresse.';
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
        container.textContent = 'L’emplacement de ce signalement est indisponible.';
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
