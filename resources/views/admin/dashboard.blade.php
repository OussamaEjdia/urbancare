@extends('layouts.workspace')

@section('title', __('Administration & Statistiques | UrbanCare'))
@section('page_title', __('Tableau de bord administrateur'))
@section('page_subtitle', __('Supervision nationale des signalements urbains, performances et cartographie du Maroc'))

@section('topbar_actions')
    <a href="{{ route('admin.exports.index') }}" class="btn btn-outline btn-sm">{{ __('Exports CSV / PDF') }}</a>
    <a href="{{ route('admin.reports.index') }}" class="btn btn-primary btn-sm">{{ __('Gérer les signalements') }}</a>
@endsection

@pushOnce('styles')
    @vite(['resources/css/admin-dashboard.css'])
@endPushOnce

@section('content')
<div class="admin-dashboard-page">
    <section class="admin-dashboard-intro" aria-labelledby="admin-dashboard-title">
        <div class="admin-hero-copy">
            <span class="admin-hero-route-mark" aria-hidden="true">
                <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="m5 22 15-7 22 7 17-8v29l-17 8-22-7-15 8V22Z" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round" />
                    <path d="M20 15v29m22-22v29M12 36c5-7 10-8 16-3 5 4 8 4 13-2" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M43 18c0-5 4-9 9-9s9 4 9 9c0 7-9 16-9 16s-9-9-9-16Z" fill="currentColor" fill-opacity=".16" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round" />
                    <circle cx="52" cy="18" r="2.6" fill="currentColor" />
                </svg>
            </span>
            <div class="admin-hero-copy-text">
                <span class="admin-eyebrow">{{ __('Centre de pilotage territorial') }}</span>
                <h2 id="admin-dashboard-title">{{ __('L’état des villes, en un regard') }}</h2>
                <p>{{ __('Signalements, interventions et besoins prioritaires à l’échelle du territoire.') }}</p>
            </div>
        </div>
        <div class="admin-live-indicator">
            <span class="admin-hero-total" aria-label="{{ __('Nombre total de signalements') }}">{{ number_format($analytics['kpis']['total']) }}</span>
            <div>
                <strong>{{ __('Dossiers cartographiés') }}</strong>
                <span>{{ now()->locale('fr')->translatedFormat('l d F Y') }}</span>
            </div>
        </div>
    </section>

    <section class="admin-filter-panel" aria-labelledby="admin-filter-title">
        <div class="admin-panel-heading">
            <div>
                <span class="admin-eyebrow">{{ __('Affiner les résultats') }}</span>
                <h2 id="admin-filter-title"><x-icon name="settings" size="18" />{{ __('Filtres du tableau de bord') }}</h2>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="admin-reset-link">{{ __('Effacer les filtres') }}</a>
        </div>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="admin-filter-form">
            <div class="admin-filter-grid">
                <div>
                    <label class="form-label" for="date_from">{{ __('Du') }}</label>
                    <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
                </div>
                <div>
                    <label class="form-label" for="date_to">{{ __('Au') }}</label>
                    <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
                </div>
                <div>
                    <label class="form-label" for="city_id">{{ __('Ville') }}</label>
                    <select id="city_id" name="city_id" class="form-select" data-city-select data-neighborhood-target="#neighborhood_id">
                        <option value="">{{ __('Toutes les villes') }}</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected(($filters['city_id'] ?? '') == $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="neighborhood_id">{{ __('Quartier') }}</label>
                    <select id="neighborhood_id" name="neighborhood_id" class="form-select" data-empty-label="{{ __('Tous les quartiers') }}">
                        <option value="">{{ __('Tous les quartiers') }}</option>
                        @foreach ($neighborhoods as $neighborhood)
                            <option value="{{ $neighborhood->id }}" @selected(($filters['neighborhood_id'] ?? '') == $neighborhood->id)>{{ $neighborhood->full_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="category_id">{{ __('Catégorie') }}</label>
                    <select id="category_id" name="category_id" class="form-select">
                        <option value="">{{ __('Toutes les catégories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ \App\Support\CatalogText::label($category->name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-filter-actions">
                    <button type="submit" class="btn btn-primary"><x-icon name="search" size="17" />{{ __('Appliquer') }}</button>
                </div>
            </div>
        </form>
    </section>

    <section class="admin-kpi-section" aria-labelledby="admin-kpi-title">
        <div class="admin-section-heading">
            <div>
                <span class="admin-eyebrow">{{ __('Vue nationale') }}</span>
                <h2 id="admin-kpi-title"><x-icon name="city" size="19" />{{ __('Indicateurs clés') }}</h2>
            </div>
            <span class="admin-updated-label"><span class="admin-live-dot" aria-hidden="true"></span> {{ __('Mis à jour à chaque visite') }}</span>
        </div>
        <div class="kpi-grid admin-kpi-grid">
            <x-kpi-card label="Total signalements" :value="$analytics['kpis']['total']" sub="Tous statuts confondus" tone="blue" icon="reports" />
            <x-kpi-card label="Signalements validés" :value="$analytics['kpis']['validated']" sub="Prêts pour intervention" tone="green" icon="check" />
            <x-kpi-card label="Signalements en cours" :value="$analytics['kpis']['in_progress']" sub="Traitement terrain actif" tone="orange" icon="wrench" />
            <x-kpi-card label="Signalements résolus" :value="$analytics['kpis']['resolved']" :sub="__('Taux de résolution : :rate%', ['rate' => $analytics['kpis']['resolution_rate']])" tone="purple" icon="check" />
            <x-kpi-card label="Signalements rejetés" :value="$analytics['kpis']['rejected']" sub="Clôturés sans intervention" tone="red" icon="close" />
        </div>
    </section>

    <section class="admin-analytics" id="admin-analytics" data-analytics-endpoint="{{ route('admin.analytics.data') }}" aria-labelledby="admin-analytics-title">
        <header class="admin-analytics-heading">
            <div class="admin-analytics-title-group">
                <span class="admin-eyebrow">{{ __('ANALYTIQUES TERRITORIALES') }}</span>
                <h2 id="admin-analytics-title">{{ __('Comprendre les besoins, agir plus vite.') }}</h2>
                <p>{{ __('Une lecture en temps réel des signalements, des priorités urbaines et du rythme de résolution.') }}</p>
            </div>
            <div class="admin-analytics-actions" aria-label="{{ __('Exporter les analyses') }}">
                <button type="button" class="admin-analytics-action" data-analytics-export="png"><x-icon name="export" size="15" />PNG</button>
                <button type="button" class="admin-analytics-action" data-analytics-export="csv"><x-icon name="export" size="15" />CSV</button>
                <button type="button" class="admin-analytics-action admin-analytics-action-primary" data-analytics-export="pdf"><x-icon name="export" size="15" />PDF</button>
            </div>
        </header>

        <form class="admin-analytics-filters" data-analytics-form aria-label="{{ __('Filtres des graphiques') }}">
            <div class="admin-analytics-filter-intro">
                <div><span class="admin-analytics-filter-icon"><x-icon name="settings" size="17" /></span><strong>{{ __('Explorer les données') }}</strong></div>
                <span>{{ __('Les graphiques se mettent à jour dès qu’un filtre change.') }}</span>
            </div>
            <div class="admin-analytics-filter-grid">
                <div class="admin-analytics-field admin-analytics-field-date">
                    <label for="analytics_date_from">{{ __('Du') }}</label>
                    <input id="analytics_date_from" name="date_from" type="date" value="{{ $analyticsData['filters']['date_from'] }}" required>
                </div>
                <div class="admin-analytics-field admin-analytics-field-date">
                    <label for="analytics_date_to">{{ __('Au') }}</label>
                    <input id="analytics_date_to" name="date_to" type="date" value="{{ $analyticsData['filters']['date_to'] }}" required>
                </div>
                <div class="admin-analytics-field">
                    <label for="analytics_city_id">{{ __('Ville') }}</label>
                    <select id="analytics_city_id" name="city_id" data-analytics-city>
                        <option value="">{{ __('Toutes les villes') }}</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected((string) $analyticsData['filters']['city_id'] === (string) $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-analytics-field">
                    <label for="analytics_neighborhood_id">{{ __('Quartier') }}</label>
                    <select id="analytics_neighborhood_id" name="neighborhood_id" data-analytics-neighborhood>
                        <option value="">{{ __('Tous les quartiers') }}</option>
                        @foreach ($analyticsData['options']['neighborhoods'] as $neighborhood)
                            <option value="{{ $neighborhood['id'] }}" @selected((string) $analyticsData['filters']['neighborhood_id'] === (string) $neighborhood['id'])>{{ $neighborhood['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-analytics-field">
                    <label for="analytics_category_id">{{ __('Catégorie') }}</label>
                    <select id="analytics_category_id" name="category_id">
                        <option value="">{{ __('Toutes les catégories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $analyticsData['filters']['category_id'] === (string) $category->id)>{{ \App\Support\CatalogText::label($category->name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-analytics-field">
                    <label for="analytics_granularity">{{ __('Période') }}</label>
                    <select id="analytics_granularity" name="granularity">
                        <option value="daily" @selected($analyticsData['filters']['granularity'] === 'daily')>{{ __('Par jour') }}</option>
                        <option value="weekly" @selected($analyticsData['filters']['granularity'] === 'weekly')>{{ __('Par semaine') }}</option>
                        <option value="monthly" @selected($analyticsData['filters']['granularity'] === 'monthly')>{{ __('Par mois') }}</option>
                        <option value="yearly" @selected($analyticsData['filters']['granularity'] === 'yearly')>{{ __('Par année') }}</option>
                    </select>
                </div>
                <label class="admin-analytics-compare" for="analytics_compare">
                    <input id="analytics_compare" name="compare" type="checkbox" value="1" @checked($analyticsData['filters']['compare'])>
                    <span><strong>{{ __('Comparer') }}</strong><small>{{ __('à la période précédente') }}</small></span>
                </label>
                <button type="submit" class="btn btn-primary admin-analytics-refresh"><x-icon name="history" size="16" /><span>{{ __('Actualiser') }}</span></button>
                <button type="button" class="admin-analytics-reset" data-analytics-reset>{{ __('Réinitialiser') }}</button>
            </div>
        </form>

        <div class="admin-analytics-feedback" data-analytics-feedback role="status" aria-live="polite"></div>

        <div class="admin-analytics-summary" aria-label="{{ __('Résumé des filtres sélectionnés') }}">
            <article class="admin-analytics-stat admin-analytics-stat-total">
                <span class="admin-analytics-stat-mark"><x-icon name="reports" size="17" /></span>
                <div><span>{{ __('Dossiers analysés') }}</span><strong data-analytics-summary="total">{{ number_format($analyticsData['summary']['total']) }}</strong><small>{{ __('sur la période sélectionnée') }}</small></div>
            </article>
            <article class="admin-analytics-stat">
                <span class="admin-analytics-stat-mark"><x-icon name="check" size="17" /></span>
                <div><span>{{ __('Dossiers résolus') }}</span><strong data-analytics-summary="resolved">{{ number_format($analyticsData['summary']['resolved']) }}</strong><small>{{ __('confirmés comme terminés') }}</small></div>
            </article>
            <article class="admin-analytics-stat">
                <span class="admin-analytics-stat-mark"><x-icon name="history" size="17" /></span>
                <div><span>{{ __('Taux de résolution') }}</span><strong data-analytics-summary="resolution_rate">{{ number_format($analyticsData['summary']['resolution_rate'], 1, ',', ' ') }}%</strong><small>{{ __('hors dossiers rejetés') }}</small></div>
            </article>
            <article class="admin-analytics-stat">
                <span class="admin-analytics-stat-mark"><x-icon name="history" size="17" /></span>
                <div><span>{{ __('Délai moyen') }}</span><strong data-analytics-summary="average_resolution_hours">{{ number_format($analyticsData['summary']['average_resolution_hours'], 1, ',', ' ') }} {{ __('h') }}</strong><small>{{ __('entre réception et résolution') }}</small></div>
            </article>
        </div>

        <div class="admin-analytics-grid">
            <article class="card admin-analytics-card admin-analytics-card-evolution">
                <div class="admin-analytics-card-heading"><div><span>{{ __('TENDANCE') }}</span><h3>{{ __('Évolution des signalements') }}</h3><p>{{ __('Créations par période, avec comparaison optionnelle.') }}</p></div><button type="button" data-chart-export="evolution" aria-label="{{ __('Télécharger l’évolution en PNG') }}">PNG</button></div>
                <div class="admin-analytics-canvas"><canvas data-analytics-chart="evolution" aria-label="{{ __('Courbe de l’évolution des signalements et de la période précédente') }}"></canvas></div>
                <p class="admin-analytics-empty" data-chart-empty="evolution" hidden>{{ __('Aucun signalement ne correspond à ces filtres.') }}</p>
            </article>
            <article class="card admin-analytics-card admin-analytics-card-status">
                <div class="admin-analytics-card-heading"><div><span>{{ __('QUALIFICATION') }}</span><h3>{{ __('Répartition par statut') }}</h3><p>{{ __('État des dossiers de la période sélectionnée.') }}</p></div><button type="button" data-chart-export="status" aria-label="{{ __('Télécharger la répartition par statut en PNG') }}">PNG</button></div>
                <div class="admin-analytics-canvas admin-analytics-canvas-donut"><canvas data-analytics-chart="status" aria-label="{{ __('Diagramme en anneau des signalements par statut') }}"></canvas></div>
                <p class="admin-analytics-empty" data-chart-empty="status" hidden>{{ __('Aucun signalement ne correspond à ces filtres.') }}</p>
            </article>
            <article class="card admin-analytics-card admin-analytics-card-performance">
                <div class="admin-analytics-card-heading"><div><span>{{ __('PERFORMANCE') }}</span><h3>{{ __('Rythme de résolution') }}</h3><p>{{ __('Dossiers résolus et délai moyen, selon la date de résolution.') }}</p></div><button type="button" data-chart-export="performance" aria-label="{{ __('Télécharger la performance de résolution en PNG') }}">PNG</button></div>
                <div class="admin-analytics-canvas"><canvas data-analytics-chart="performance" aria-label="{{ __('Aire des dossiers résolus avec courbe du délai moyen de traitement') }}"></canvas></div>
                <p class="admin-analytics-empty" data-chart-empty="performance" hidden>{{ __('Aucune résolution sur cette période.') }}</p>
            </article>
            <article class="card admin-analytics-card admin-analytics-card-city">
                <div class="admin-analytics-card-heading"><div><span>{{ __('COMPARAISON TERRITORIALE') }}</span><h3>{{ __('Signalements par ville') }}</h3><p>{{ __('Les dix villes les plus concernées.') }}</p></div><button type="button" data-chart-export="city" aria-label="{{ __('Télécharger les données par ville en PNG') }}">PNG</button></div>
                <div class="admin-analytics-canvas admin-analytics-canvas-horizontal"><canvas data-analytics-chart="city" aria-label="{{ __('Classement horizontal des signalements par ville marocaine') }}"></canvas></div>
                <p class="admin-analytics-empty" data-chart-empty="city" hidden>{{ __('Aucune ville ne correspond à ces filtres.') }}</p>
            </article>
            <article class="card admin-analytics-card admin-analytics-card-category">
                <div class="admin-analytics-card-heading"><div><span>{{ __('SUJETS RÉCURRENTS') }}</span><h3>{{ __('Problèmes les plus signalés') }}</h3><p>{{ __('Catégories classées par volume de signalements.') }}</p></div><button type="button" data-chart-export="category" aria-label="{{ __('Télécharger les problèmes les plus signalés en PNG') }}">PNG</button></div>
                <div class="admin-analytics-canvas admin-analytics-canvas-horizontal"><canvas data-analytics-chart="category" aria-label="{{ __('Classement horizontal des catégories de problèmes urbains') }}"></canvas></div>
                <p class="admin-analytics-empty" data-chart-empty="category" hidden>{{ __('Aucune catégorie ne correspond à ces filtres.') }}</p>
            </article>
            <article class="card admin-analytics-card admin-analytics-card-rate">
                <div class="admin-analytics-card-heading"><div><span>{{ __('RÉSULTAT') }}</span><h3>{{ __('Résolution globale') }}</h3><p>{{ __('Part des dossiers résolus parmi ceux à traiter.') }}</p></div><button type="button" data-chart-export="rate" aria-label="{{ __('Télécharger le taux de résolution en PNG') }}">PNG</button></div>
                <div class="admin-analytics-canvas admin-analytics-canvas-radial"><canvas data-analytics-chart="rate" aria-label="{{ __('Progression radiale du taux de résolution') }}"></canvas></div>
                <p class="admin-analytics-empty" data-chart-empty="rate" hidden>{{ __('Aucun dossier à mesurer sur cette période.') }}</p>
            </article>
        </div>
        <script type="application/json" data-analytics-initial>{!! json_encode($analyticsData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
    </section>

    <section class="admin-dashboard-lower-grid" aria-label="{{ __('Carte et activité récente') }}">
        <article class="card admin-chart-card admin-map-card">
            <div class="card-header">
                <h2 class="card-title"><x-icon name="map" size="17" />{{ __('Distribution géographique des signalements') }} <span>{{ __('(Maroc)') }}</span></h2>
                <a href="{{ route('admin.reports.map') }}" class="admin-map-fullscreen"><x-icon name="expand" size="15" />{{ __('Plein écran') }}</a>
            </div>
            <div class="card-body">
                <x-map-explorer
                    scope="admin"
                    :categories="$categories"
                    :cities="$cities"
                    :neighborhoods="$neighborhoods"
                    :agents="$agents"
                    :statuses="\App\Enums\ReportStatus::cases()"
                    compact
                    title="{{ __('La ville en un regard') }}"
                    subtitle="Concentrations et signalements visibles sur le territoire."
                />
            </div>
        </article>

        <div class="admin-activity-stack">
            <article class="card admin-chart-card admin-recent-reports-card">
                <div class="card-header">
                    <h2 class="card-title"><x-icon name="reports" size="16" />{{ __('Derniers signalements reçus') }}</h2>
                    <a href="{{ route('admin.reports.index') }}" class="admin-section-link">{{ __('Voir tout') }} <x-icon name="arrow" size="14" /></a>
                </div>
                <div class="card-body">
                    @if ($recentReports->isEmpty())
                        <div class="admin-table-empty" role="status"><x-icon name="reports" size="23" /><span>{{ __('Aucun signalement récent') }}</span></div>
                    @else
                        <div class="table-responsive admin-table-responsive">
                            <table class="uc-table admin-recent-table">
                                <thead><tr><th>{{ __('Réf.') }}</th><th>{{ __('Signalement') }}</th><th>{{ __('Ville / quartier') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Date') }}</th><th>{{ __('Action') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($recentReports as $report)
                                        <tr>
                                            <td><strong class="admin-report-reference">#{{ $report->reference }}</strong></td>
                                            <td><div class="admin-report-title">{{ $report->title }}</div><div class="admin-report-category">{{ \App\Support\CatalogText::label($report->category?->name) ?? '—' }}</div></td>
                                            <td><div>{{ $report->neighborhood?->city?->name ?? '—' }}</div><div class="admin-report-category">{{ $report->neighborhood?->name ?? '—' }}</div></td>
                                            <td><x-status-badge :status="$report->status" /></td>
                                            <td>{{ $report->created_at?->format('d/m/Y') }}</td>
                                            <td><a href="{{ route('admin.reports.show', $report) }}" class="admin-row-action" aria-label="{{ __('Voir le signalement :reference', ['reference' => $report->reference]) }}"><x-icon name="arrow" size="15" /></a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </article>

            <article class="card admin-chart-card admin-audit-card">
                <div class="card-header">
                    <h2 class="card-title"><x-icon name="history" size="16" />{{ __('Journal d’audit récent') }}</h2>
                    <a href="{{ route('admin.settings.index') }}" class="admin-section-link">{{ __('Paramètres') }} <x-icon name="arrow" size="14" /></a>
                </div>
                <div class="card-body">
                    @if ($recentLogs->isEmpty())
                        <div class="admin-table-empty" role="status"><x-icon name="history" size="23" /><span>{{ __('Aucune activité enregistrée') }}</span></div>
                    @else
                        <div class="table-responsive admin-table-responsive">
                            <table class="uc-table admin-audit-table">
                                <thead><tr><th>{{ __('Action') }}</th><th>{{ __('Acteur') }}</th><th>{{ __('Détail') }}</th><th>{{ __('Date') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($recentLogs->take(3) as $log)
                                        <tr>
                                            <td><span class="admin-audit-action"><span aria-hidden="true"></span>{{ \Illuminate\Support\Str::headline($log->action) }}</span></td>
                                            <td>{{ $log->user?->name ?? __('Système') }}</td>
                                            <td class="admin-audit-detail">
                                                @if ($log->auditable_type)
                                                    {{ class_basename($log->auditable_type) }}{{ $log->auditable_id ? ' #' . $log->auditable_id : '' }}
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </article>
        </div>
    </section>
</div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/charts.js'])
@endPushOnce
