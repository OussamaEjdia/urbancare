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

function addBaseLayers(map) {
    const standard = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributeurs',
    }).addTo(map);
    const satellite = L.tileLayer(
        import.meta.env.VITE_SATELLITE_TILE_URL || 'https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        {
            maxZoom: 19,
            attribution: import.meta.env.VITE_SATELLITE_ATTRIBUTION || 'Imagery &copy; <a href="https://www.esri.com/" target="_blank" rel="noopener">Esri</a>, Maxar, Earthstar Geographics, and the GIS User Community',
        },
    );
    const layerControl = L.control.layers({ 'Carte': standard, 'Satellite': satellite }, null, {
        position: 'topright',
        collapsed: true,
    }).addTo(map);
    const toggle = layerControl.getContainer().querySelector('.leaflet-control-layers-toggle');
    toggle?.setAttribute('title', 'Choisir le fond de carte');
    toggle?.setAttribute('aria-label', 'Choisir le fond de carte');
}

// Leaflet needs an explicit size update when a grid, drawer or orientation changes.
function observeMapSize(map, container) {
    let frame = 0;
    const update = () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => {
            if (container.clientWidth && container.clientHeight) {
                map.invalidateSize({ pan: false, debounceMoveend: true });
            }
        });
    };
    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(update);
        observer.observe(container);
        map.on('unload', () => observer.disconnect());
    } else {
        window.addEventListener('resize', update);
        map.on('unload', () => window.removeEventListener('resize', update));
    }
}

function initExplorerMap(container) {
    const scope = container.dataset.mapScope || 'public';
    const endpoint = container.dataset.mapEndpoint || '/api/map/reports';
    const initialLat = parseFloat(container.dataset.defaultLat || MOROCCO_DEFAULT_CENTER[0]);
    const initialLng = parseFloat(container.dataset.defaultLng || MOROCCO_DEFAULT_CENTER[1]);
    const initialZoom = parseInt(container.dataset.defaultZoom || MOROCCO_DEFAULT_ZOOM, 10);

    const map = L.map(container).setView([initialLat, initialLng], initialZoom);
    addBaseLayers(map);
    observeMapSize(map, container);

    const markersLayer = L.layerGroup().addTo(map);
    const mapSurface = container.closest('[data-map-surface]') || container.closest('.card') || document;
    const filterForm = mapSurface.querySelector('[data-map-filters]');
    const countBadge = mapSurface.querySelector('[data-map-count]');
    const statusText = mapSurface.querySelector('[data-map-status]');

    let debounceTimer = null;
    let moveTimer = null;
    let activeRequest = null;
    let suppressMoveRefresh = false;

    async function loadReports(fitMapBounds = true) {
        activeRequest?.abort();
        activeRequest = new AbortController();
        const params = new URLSearchParams();
        params.set('scope', scope);

        const bounds = map.getBounds();
        params.set('south', String(bounds.getSouth()));
        params.set('west', String(bounds.getWest()));
        params.set('north', String(bounds.getNorth()));
        params.set('east', String(bounds.getEast()));

        if (filterForm) {
            const formData = new FormData(filterForm);
            for (const [k, v] of formData.entries()) {
                if (String(v).trim() !== '') {
                    params.set(k, String(v).trim());
                }
            }
        }

        if (statusText) {
            statusText.textContent = 'Chargement des signalements sur la carte...';
        }

        try {
            const response = await fetch(`${endpoint}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                signal: activeRequest.signal,
            });
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const payload = await response.json();
            const reports = payload.reports || [];

            markersLayer.clearLayers();
            const coords = [];

            reports.forEach((report) => {
                if (typeof report.latitude !== 'number' || typeof report.longitude !== 'number') {
                    return;
                }

                const marker = L.marker([report.latitude, report.longitude], {
                    icon: createPinIcon(report.status_color || '#087F8C'),
                });

                const demoTag = report.is_demo
                    ? '<span class="badge badge-demo" style="margin-inline-start:4px;">Démo</span>'
                    : '';

                const popupHtml = `
                    <div class="uc-map-popup">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:6px;">
                            <strong style="font-size:12px;color:#486581;">#${escapeHtml(report.reference)}</strong>
                            <div>
                                <span class="badge" style="background:${escapeHtml(report.status_color)};color:#fff;">${escapeHtml(report.status_label)}</span>
                                ${demoTag}
                            </div>
                        </div>
                        <h4>${escapeHtml(report.title)}</h4>
                        <p><strong>Catégorie :</strong> ${escapeHtml(report.category_name)}</p>
                        <p><strong>Lieu :</strong> ${escapeHtml([report.neighborhood_name, report.city_name].filter(Boolean).join(', ') || report.address)}</p>
                        <p><strong>Date :</strong> ${escapeHtml(report.created_at)}</p>
                        <a href="${escapeHtml(report.detail_url)}" class="btn btn-primary btn-sm" style="margin-top:6px;width:100%;">Consulter le dossier</a>
                    </div>
                `;

                marker.bindPopup(popupHtml, { maxWidth: 280, minWidth: 140, autoPanPadding: [12, 12] });
                marker.addTo(markersLayer);
                coords.push([report.latitude, report.longitude]);
            });

            if (countBadge) {
                countBadge.textContent = payload.truncated
                    ? `${reports.length} / ${payload.count} signalement(s) dans cette zone`
                    : `${reports.length} signalement(s) affiché(s)`;
            }
            if (statusText) {
                statusText.textContent = payload.truncated
                    ? 'Plus de 300 signalements dans cette zone. Zoomez sur la carte pour afficher les autres.'
                    : reports.length > 0
                        ? 'Cliquez sur un marqueur pour consulter le détail.'
                        : 'Aucun signalement ne correspond aux filtres sélectionnés.';
            }

            if (fitMapBounds && coords.length > 0) {
                const bounds = L.latLngBounds(coords);
                suppressMoveRefresh = true;
                map.fitBounds(bounds, { padding: [36, 36], maxZoom: 13, animate: false });
                window.setTimeout(() => { suppressMoveRefresh = false; }, 100);
            }
        } catch (error) {
            if (error?.name === 'AbortError') return;
            if (statusText) {
                statusText.textContent = 'Impossible de charger les marqueurs pour le moment.';
            }
        }
    }

    map.on('moveend', () => {
        if (suppressMoveRefresh) return;
        clearTimeout(moveTimer);
        moveTimer = setTimeout(() => loadReports(false), 220);
    });

    if (filterForm) {
        filterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            loadReports(true);
            const panel = filterForm.closest('[data-map-filter-panel]');
            if (panel && matchMedia('(max-width: 36rem)').matches) {
                panel.open = false;
                container.scrollIntoView({ block: 'nearest' });
            }
        });

        filterForm.querySelectorAll('select, input[type="date"]').forEach((el) => {
            el.addEventListener('change', () => {
                // If city changed, center quickly if coords are present on option
                if (el.matches('select[name="city_id"]')) {
                    const opt = el.selectedOptions[0];
                    if (opt?.dataset.lat && opt?.dataset.lng) {
                        map.flyTo([parseFloat(opt.dataset.lat), parseFloat(opt.dataset.lng)], 11);
                    }
                }
                loadReports(true);
            });
        });

        const searchInput = filterForm.querySelector('input[name="search"]');
        searchInput?.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => loadReports(true), 320);
        });

        filterForm.querySelector('[data-map-reset]')?.addEventListener('click', () => {
            filterForm.reset();
            map.setView([initialLat, initialLng], initialZoom);
            loadReports(false);
        });
    }

    loadReports(true);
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
    addBaseLayers(map);
    observeMapSize(map, container);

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
    const lat = parseFloat(container.dataset.lat || MOROCCO_DEFAULT_CENTER[0]);
    const lng = parseFloat(container.dataset.lng || MOROCCO_DEFAULT_CENTER[1]);
    const color = container.dataset.statusColor || '#087F8C';
    const title = container.dataset.title || 'Signalement UrbanCare';
    const address = container.dataset.address || '';

    const map = L.map(container).setView([lat, lng], 15);
    addBaseLayers(map);
    observeMapSize(map, container);

    const marker = L.marker([lat, lng], { icon: createPinIcon(color, 32) }).addTo(map);
    marker.bindPopup(`
        <div class="uc-map-popup">
            <h4>${escapeHtml(title)}</h4>
            <p>${escapeHtml(address)}</p>
            <p style="font-size:11px;">${lat.toFixed(5)}, ${lng.toFixed(5)}</p>
        </div>
    `, { maxWidth: 280, minWidth: 140, autoPanPadding: [12, 12] }).openPopup();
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
