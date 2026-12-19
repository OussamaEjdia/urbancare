@props([
    'scope' => 'public',
    'categories' => collect(),
    'cities' => collect(),
    'neighborhoods' => collect(),
    'statuses' => [],
    'agents' => collect(),
    'canViewOwn' => false,
    'heightClass' => '',
    'compact' => false,
    'title' => 'L’atlas territorial',
    'subtitle' => 'Les signalements réels dessinent les priorités de chaque quartier.',
])

@php
    $defaultLat = \App\Models\SystemSetting::getValue('default_map_lat', '31.7917');
    $defaultLng = \App\Models\SystemSetting::getValue('default_map_lng', '-7.0926');
    $defaultZoom = \App\Models\SystemSetting::getValue('default_map_zoom', '6');
@endphp

<section
    class="map-explorer {{ $compact ? 'is-compact' : '' }}"
    data-map-explorer
    data-map-scope="{{ $scope }}"
    data-map-endpoint="{{ route('api.map.reports', absolute: false) }}"
    data-map-detail-template="{{ route('api.map.reports.show', ['report' => '__REPORT__'], absolute: false) }}"
    data-map-neighborhoods-endpoint="{{ route('api.locations.neighborhoods', absolute: false) }}"
    data-map-analytics-template="{{ route('api.map.neighborhoods.analytics', ['neighborhood' => '__NEIGHBORHOOD__'], absolute: false) }}"
    @if ($scope === 'admin') data-map-predictions-endpoint="{{ route('api.map.predictions', absolute: false) }}" @endif
    @if ($scope === 'agent') data-map-agent-route-endpoint="{{ route('api.map.agent.route-stops', absolute: false) }}" @endif
    data-can-view-own="{{ $canViewOwn ? 'true' : 'false' }}"
>
    <header class="map-atlas-heading">
        <div>
            <span class="map-atlas-kicker"><span aria-hidden="true"></span> {{ __('URBANCARE · CARTOGRAPHIE VIVANTE') }}</span>
            <h2>{{ __($title) }}</h2>
            <p>{{ __($subtitle) }}</p>
        </div>
        <div class="map-atlas-live"><span aria-hidden="true"></span><span data-map-updated>{{ __('Connexion aux données réelles…') }}</span></div>
    </header>

    @unless ($compact)
    <div class="map-timeline" data-map-timeline aria-label="{{ __('Activité des signalements par mois') }}">
        <div class="map-timeline-head">
            <div><span class="map-section-kicker">{{ __('EXPLORER LE TEMPS') }}</span><strong>{{ __('Activité signalée') }}</strong></div>
            <div class="map-timeline-actions">
                <button class="map-timeline-compare-toggle" type="button" data-map-compare-toggle aria-pressed="false">{{ __('Comparer deux périodes') }}</button>
                <button class="map-timeline-reset" type="button" data-map-time-reset>{{ __('Tout l’historique') }}</button>
            </div>
        </div>
        <div class="map-timeline-compare" data-map-compare-panel hidden>
            <div class="map-compare-periods" role="group" aria-label="{{ __('Période à modifier') }}">
                <button type="button" data-map-period-slot="a" aria-pressed="true">{{ __('Période A') }}</button>
                <button type="button" data-map-period-slot="b" aria-pressed="false">{{ __('Période B') }}</button>
            </div>
            <p class="map-compare-hint" data-map-compare-hint role="status">{{ __('Choisissez un mois pour A, puis sélectionnez B pour comparer.') }}</p>
            <div class="map-compare-summary" data-map-compare-summary aria-live="polite" hidden></div>
        </div>
        <div class="map-timeline-track" data-map-timeline-track role="group" aria-label="{{ __('Sélectionner un mois') }}">
            <span class="map-timeline-empty">{{ __('Chargement de l’activité…') }}</span>
        </div>
    </div>
    @endunless

    <div class="map-stage" data-map-stage>
        <div
            class="uc-map-box {{ $heightClass }}"
            data-urbancare-map="explorer"
            data-default-lat="{{ $defaultLat }}"
            data-default-lng="{{ $defaultLng }}"
            data-default-zoom="{{ $defaultZoom }}"
            role="region"
            aria-label="{{ __('Carte interactive des signalements au Maroc') }}"
        ></div>
        <div class="uc-map-3d-box" data-map-3d-box hidden aria-label="{{ __('Carte 3D avec bâtiments OpenStreetMap') }}"></div>

        <div class="map-search-dock">
                    <label class="map-searchbox">
                <x-icon name="search" size="18" />
                <span class="sr-only">{{ __('Rechercher un signalement, une adresse ou une référence') }}</span>
                <input type="search" data-map-search placeholder="{{ __('Un lieu, un problème, une référence…') }}" autocomplete="off">
                <kbd>↵</kbd>
            </label>
            <div class="map-search-hint" data-map-search-hint hidden></div>
        </div>

        <div class="map-toolbar" aria-label="{{ __('Affichage de la carte') }}">
            <div class="map-view-switch" role="group" aria-label="{{ __('Mode de visualisation') }}">
                <button type="button" data-map-mode="clusters" aria-pressed="true" title="{{ __('Repères regroupés') }}">{{ __('Groupes') }}</button>
                <button type="button" data-map-mode="markers" aria-pressed="false" title="{{ __('Repères individuels') }}">{{ __('Repères') }}</button>
            </div>
            <button type="button" class="map-tool-button map-reports-toggle" data-map-reports-toggle aria-pressed="true" title="{{ __('Masquer les signalements') }}">
                <x-icon name="reports" size="16" /><span>{{ __('Signalements') }}</span>
            </button>
            <button type="button" class="map-tool-button" data-map-neighborhood-toggle aria-pressed="false" title="{{ __('Afficher les centres de quartiers') }}">
                <x-icon name="map" size="16" /><span>{{ __('Quartiers') }}</span>
            </button>
            <button type="button" class="map-tool-button map-3d-toggle" data-map-3d-toggle aria-pressed="false" aria-controls="map-3d-status" title="{{ __('Activer la vue 3D des bâtiments') }}">
                <span aria-hidden="true">▱</span><span>{{ __('Vue 3D') }}</span>
            </button>
            <span class="map-3d-status sr-only" id="map-3d-status" data-map-3d-status role="status" aria-live="polite">{{ __('La vue 3D charge les bâtiments cartographiés disponibles.') }}</span>
            @if ($scope === 'admin')
                <button type="button" class="map-tool-button map-prediction-toggle" data-map-prediction-toggle aria-pressed="false" aria-controls="map-prediction-panel">
                    <span aria-hidden="true">◌</span><span>{{ __('Récurrence historique') }}</span>
                </button>
            @endif
            @if ($scope === 'agent')
                <button type="button" class="map-tool-button map-route-toggle" data-map-route-toggle aria-pressed="false" aria-controls="map-route-panel" title="{{ __('Afficher l’ordre de tournée de vos interventions') }}">
                    <span aria-hidden="true">↗</span><span>{{ __('Tournée') }}</span>
                </button>
            @endif
            @if ($canViewOwn)
                <button type="button" class="map-tool-button map-own-toggle" data-map-own-toggle aria-pressed="false">
                <x-icon name="profile" size="16" /><span>{{ __('Mes dossiers') }}</span>
                </button>
            @endif
        </div>

        <div class="map-zoom-tools" aria-label="{{ __('Commandes de carte') }}">
            <button type="button" data-map-zoom-in aria-label="{{ __('Zoom avant') }}">+</button>
            <button type="button" data-map-zoom-out aria-label="{{ __('Zoom arrière') }}">−</button>
            <button type="button" data-map-locate aria-label="{{ __('Centrer la carte sur votre position') }}" title="{{ __('Ma position') }}"><x-icon name="pin" size="17" /></button>
            <button type="button" data-map-home aria-label="{{ __('Afficher le Maroc') }}" title="{{ __('Vue du Maroc') }}"><x-icon name="globe" size="17" /></button>
        </div>

        <details class="map-filter-drawer">
            <summary><x-icon name="categories" size="17" /><span>{{ __('Filtres avancés') }}</span><span class="map-filter-count" data-map-filter-count>0</span></summary>
            <form class="map-filter-form" data-map-filters aria-label="{{ __('Filtrer les signalements de la carte') }}">
                <input type="hidden" name="search" data-map-search-value>
                <div class="map-filter-grid">
                    <label><span>{{ __('Ville') }}</span>
                        <select name="city_id" data-city-select data-neighborhood-target="[data-map-neighborhood-select]">
                            <option value="">{{ __('Toutes les villes') }}</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}" data-lat="{{ $city->latitude }}" data-lng="{{ $city->longitude }}">{{ $city->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label><span>{{ __('Quartier') }}</span>
                        <select name="neighborhood_id" data-map-neighborhood-select>
                            <option value="">{{ __('Tous les quartiers') }}</option>
                            @foreach ($neighborhoods as $neighborhood)
                                <option value="{{ $neighborhood->id }}" data-lat="{{ $neighborhood->latitude }}" data-lng="{{ $neighborhood->longitude }}">{{ $neighborhood->full_label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label><span>{{ __('Catégorie') }}</span>
                        <select name="category_id">
                            <option value="">{{ __('Toutes les catégories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ \App\Support\CatalogText::label($category->name) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label><span>{{ __('Statut') }}</span>
                        <select name="status">
                            <option value="">{{ __('Tous les statuts') }}</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label><span>{{ __('Priorité') }}</span>
                        <select name="priority">
                            <option value="">{{ __('Toutes les priorités') }}</option>
                            @foreach (\App\Enums\ReportPriority::cases() as $priority)
                                <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if ($scope === 'admin')
                        <label><span>{{ __('Agent affecté') }}</span>
                            <select name="assigned_agent_id">
                                <option value="">{{ __('Tous les agents') }}</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}">{{ $agent->name }}{{ $agent->department ? ' · '.\App\Support\CatalogText::label($agent->department->name) : '' }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <label><span>{{ __('Depuis le') }}</span><input type="date" name="date_from"></label>
                    <label><span>{{ __('Jusqu’au') }}</span><input type="date" name="date_to"></label>
                </div>
                <div class="map-filter-actions">
                    <span>{{ __('Les filtres se combinent entre eux.') }}</span>
                    <button type="button" data-map-reset>{{ __('Effacer les filtres') }}</button>
                </div>
            </form>
        </details>

        <aside class="map-inspector" data-map-inspector hidden aria-live="polite" aria-label="{{ __('Détail de la sélection') }}">
            <button type="button" class="map-inspector-close" data-map-inspector-close aria-label="{{ __('Fermer le panneau') }}">{{ __('×') }}</button>
            <div data-map-inspector-content></div>
        </aside>

        @if ($scope === 'admin')
            <aside class="map-analysis-panel map-prediction-panel" id="map-prediction-panel" data-map-prediction-panel hidden aria-live="polite">
                <div class="map-analysis-heading"><div><span class="map-section-kicker">{{ __('ANALYSE HISTORIQUE') }}</span><strong>{{ __('Récurrence observée') }}</strong></div><button type="button" data-map-prediction-close aria-label="{{ __('Fermer l’analyse') }}">{{ __('×') }}</button></div>
                <p data-map-prediction-status>{{ __('Activez cette couche pour analyser les signalements publics récents.') }}</p>
                <div class="map-prediction-legend" aria-label="{{ __('Niveaux de récurrence') }}">
                    <span><i class="is-watch"></i>{{ __('À surveiller') }}</span><span><i class="is-moderate"></i>{{ __('Récurrence marquée') }}</span><span><i class="is-elevated"></i>{{ __('Récurrence élevée') }}</span>
                </div>
                <small>{{ __('Signal statistique indicatif, fondé sur 365 jours et les 90 derniers jours. Ce ne sont pas des incidents confirmés ni une prédiction IA.') }}</small>
            </aside>
        @endif

        @if ($scope === 'agent')
            <aside class="map-analysis-panel map-route-panel" id="map-route-panel" data-map-route-panel hidden aria-live="polite">
                <div class="map-analysis-heading"><div><span class="map-section-kicker">{{ __('VOTRE FILE AFFECTÉE') }}</span><strong>{{ __('Ordre de visite indicatif') }}</strong></div><button type="button" data-map-route-close aria-label="{{ __('Fermer la tournée') }}">{{ __('×') }}</button></div>
                <p data-map-route-status>{{ __('Chargement des tâches qui vous sont affectées…') }}</p>
                <ol data-map-route-stops></ol>
                <small>{{ __('Ordre basé sur la priorité et la proximité. Distances à vol d’oiseau; aucun itinéraire routier ni durée n’est fourni.') }}</small>
            </aside>
        @endif

        <div class="map-stage-footer">
            <div class="map-explorer-feedback">
                <strong class="map-count" data-map-count>{{ __('— signalements') }}</strong>
                <span data-map-status role="status" aria-live="polite">{{ __('Chargement des signalements…') }}</span>
                <button type="button" class="map-retry" data-map-retry hidden>{{ __('Réessayer') }}</button>
            </div>
            <div class="map-status-legend" aria-label="{{ __('Légende des statuts') }}">
                @foreach ($statuses as $status)
                    <span><i style="--map-status-color:{{ $status->color() }}"></i>{{ $status->label() }}</span>
                @endforeach
            </div>
        </div>
    </div>

    <p class="map-attribution-note">{{ __('Fond cartographique © OpenStreetMap · Les points indiquent les coordonnées enregistrées des signalements.') }}</p>
</section>

@pushOnce('styles')
    @vite(['resources/css/maps.css'])
@endPushOnce

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
