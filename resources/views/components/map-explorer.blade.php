@props([
    'scope' => 'public',
    'categories' => collect(),
    'cities' => collect(),
    'neighborhoods' => collect(),
    'statuses' => [],
    'heightClass' => '',
    'compact' => false,
])

@php
    $defaultLat = \App\Models\SystemSetting::getValue('default_map_lat', '31.7917');
    $defaultLng = \App\Models\SystemSetting::getValue('default_map_lng', '-7.0926');
    $defaultZoom = \App\Models\SystemSetting::getValue('default_map_zoom', '6');
@endphp

<div class="map-explorer {{ $compact ? 'map-explorer-compact' : '' }}" data-map-surface>
    @if (! $compact)
    <details class="map-filters-panel" data-map-filter-panel open>
        <summary>Filtres de la carte</summary>
        <form class="filter-bar" data-map-filters aria-label="Filtrer les signalements affichés sur la carte">
            <div>
                <label class="form-label" for="map_search">Recherche</label>
                <input type="text" id="map_search" name="search" class="form-control" placeholder="Titre, rue, #URB...">
            </div>

            <div>
                <label class="form-label" for="map_city_id">Ville</label>
                <select id="map_city_id" name="city_id" class="form-select" data-city-select data-neighborhood-target="#map_neighborhood_id">
                    <option value="">Toutes les villes du Maroc</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city->id }}" data-lat="{{ $city->latitude }}" data-lng="{{ $city->longitude }}">
                            {{ $city->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label" for="map_neighborhood_id">Quartier</label>
                <select id="map_neighborhood_id" name="neighborhood_id" class="form-select" data-empty-label="Tous les quartiers">
                    <option value="">Tous les quartiers</option>
                    @foreach ($neighborhoods as $neighborhood)
                        <option value="{{ $neighborhood->id }}">{{ $neighborhood->full_label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label" for="map_category_id">Catégorie</label>
                <select id="map_category_id" name="category_id" class="form-select">
                    <option value="">Toutes les catégories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label" for="map_status">Statut</label>
                <select id="map_status" name="status" class="form-select">
                    <option value="">Tous les statuts</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div style="display:flex;gap:0.45rem;">
                <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
                <button type="button" class="btn btn-outline btn-sm" data-map-reset>Réinitialiser</button>
            </div>
        </form>
    </details>
    @endif

    <div class="map-explorer-meta">
        <div class="map-explorer-feedback">
            <span class="badge badge-neutral" data-map-count role="status" aria-live="polite">Chargement...</span>
            <span class="map-feedback" data-map-status role="status" aria-live="polite">Initialisation de la carte du Maroc...</span>
        </div>

        @if (! $compact)
        <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;font-size:0.78rem;">
            @foreach ($statuses as $st)
                <span style="display:inline-flex;align-items:center;gap:0.3rem;">
                    <span style="width:10px;height:10px;border-radius:50%;background:{{ $st->color() }};display:inline-block;"></span>
                    {{ $st->label() }}
                </span>
            @endforeach
        </div>
        @endif
    </div>

    <div
        class="uc-map-box {{ $heightClass }}"
        data-urbancare-map="explorer"
        data-map-scope="{{ $scope }}"
        data-map-endpoint="{{ route('api.map.reports') }}"
        data-default-lat="{{ $defaultLat }}"
        data-default-lng="{{ $defaultLng }}"
        data-default-zoom="{{ $defaultZoom }}"
        role="region"
        aria-label="Carte interactive des signalements au Maroc"
    ></div>
</div>

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
