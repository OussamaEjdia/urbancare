@extends('layouts.workspace')

@section('title', 'Administration & Statistiques | UrbanCare')
@section('page_title', 'Tableau de bord administrateur')
@section('page_subtitle', 'Supervision nationale des signalements urbains, performances et cartographie du Maroc')

@section('topbar_actions')
    <a href="{{ route('admin.exports.index') }}" class="btn btn-outline btn-sm">Exports CSV / PDF</a>
    <a href="{{ route('admin.reports.index') }}" class="btn btn-primary btn-sm">Gérer les signalements</a>
@endsection

@section('content')
<div class="admin-dashboard-page">
    <section class="admin-dashboard-intro">
        <div>
            <span class="admin-eyebrow">Centre de pilotage</span>
            <h2>Vue d’ensemble des villes</h2>
            <p>Suivez les signalements et les interventions municipales sur l’ensemble du territoire.</p>
        </div>
        <div class="admin-live-indicator">
            <span class="admin-live-dot" aria-hidden="true"></span>
            <div>
                <strong>Données en direct</strong>
                <span>{{ now()->locale('fr')->translatedFormat('l d F Y') }}</span>
            </div>
        </div>
    </section>

    <section class="admin-filter-panel" aria-labelledby="admin-filter-title">
        <div class="admin-panel-heading">
            <div>
                <span class="admin-eyebrow">Affiner les résultats</span>
                <h2 id="admin-filter-title">Filtres du tableau de bord</h2>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="admin-reset-link">Effacer les filtres</a>
        </div>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="admin-filter-form">
            <div class="admin-filter-grid">
                <div>
                    <label class="form-label" for="date_from">Du</label>
                    <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
                </div>
                <div>
                    <label class="form-label" for="date_to">Au</label>
                    <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
                </div>
                <div>
                    <label class="form-label" for="city_id">Ville</label>
                    <select id="city_id" name="city_id" class="form-select" data-city-select data-neighborhood-target="#neighborhood_id">
                        <option value="">Toutes les villes</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected(($filters['city_id'] ?? '') == $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="neighborhood_id">Quartier</label>
                    <select id="neighborhood_id" name="neighborhood_id" class="form-select" data-empty-label="Tous les quartiers">
                        <option value="">Tous les quartiers</option>
                        @foreach ($neighborhoods as $n)
                            <option value="{{ $n->id }}" @selected(($filters['neighborhood_id'] ?? '') == $n->id)>{{ $n->full_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="category_id">Catégorie</label>
                    <select id="category_id" name="category_id" class="form-select">
                        <option value="">Toutes les catégories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(($filters['category_id'] ?? '') == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-filter-actions">
                    <button type="submit" class="btn btn-primary">Appliquer</button>
                </div>
            </div>
        </form>
    </section>

    <section aria-labelledby="admin-kpi-title">
        <div class="admin-section-heading">
            <div>
                <span class="admin-eyebrow">Vue nationale</span>
                <h2 id="admin-kpi-title">Indicateurs clés</h2>
            </div>
            <span class="admin-updated-label"><span class="admin-live-dot" aria-hidden="true"></span> Mis à jour à chaque visite</span>
        </div>
        <div class="kpi-grid admin-kpi-grid">
            <x-kpi-card label="Total signalements" :value="$analytics['kpis']['total']" sub="Tous statuts confondus" tone="navy" />
            <x-kpi-card label="Signalements reçus" :value="$analytics['kpis']['received']" sub="En attente de validation" tone="blue" />
            <x-kpi-card label="Signalements validés" :value="$analytics['kpis']['validated']" sub="Prêts pour intervention" tone="teal" />
            <x-kpi-card label="Signalements en cours" :value="$analytics['kpis']['in_progress']" sub="Traitement terrain actif" tone="orange" />
            <x-kpi-card
                label="Signalements résolus"
                :value="$analytics['kpis']['resolved']"
                :sub="'Taux de résolution : ' . $analytics['kpis']['resolution_rate'] . '%'"
                tone="green"
            />
            <x-kpi-card
                label="Signalements rejetés"
                :value="$analytics['kpis']['rejected']"
                :sub="'Délai moyen : ' . $analytics['kpis']['avg_resolution_hours'] . ' h'"
                tone="red"
            />
        </div>
    </section>

    <section class="admin-charts-grid" aria-label="Analyses des signalements">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Répartition par statut</h2>
        </div>
        <div class="card-body">
            <div class="chart-card-canvas-wrap">
                <canvas data-uc-chart="status" data-payload='@json($analytics["charts"]["by_status"])'></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Évolution mensuelle (6 derniers mois)</h2>
        </div>
        <div class="card-body">
            <div class="chart-card-canvas-wrap">
                <canvas data-uc-chart="monthly" data-payload='@json($analytics["charts"]["monthly"])'></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Signalements par catégorie</h2>
        </div>
        <div class="card-body">
            <div class="chart-card-canvas-wrap">
                <canvas data-uc-chart="category" data-payload='@json($analytics["charts"]["by_category"])'></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Top quartiers concernés</h2>
        </div>
        <div class="card-body">
            <div class="chart-card-canvas-wrap">
                <canvas data-uc-chart="neighborhood" data-payload='@json($analytics["charts"]["by_neighborhood"])'></canvas>
            </div>
        </div>
    </div>
</section>

<section class="card admin-full-panel">
    <div class="card-header">
        <h2 class="card-title">Temps moyen de résolution par catégorie (heures)</h2>
        <span class="badge badge-resolved">Taux global : {{ $analytics['kpis']['resolution_rate'] }}%</span>
    </div>
    <div class="card-body">
        <div class="chart-card-canvas-wrap">
            <canvas data-uc-chart="resolution_time" data-payload='@json($analytics["charts"]["resolution_time"])'></canvas>
        </div>
    </div>
</section>

<section class="card admin-full-panel">
    <div class="card-header">
        <h2 class="card-title">Distribution géographique des signalements (Maroc)</h2>
        <a href="{{ route('admin.reports.map') }}" class="btn btn-outline btn-sm">Plein écran</a>
    </div>
    <div class="card-body">
        <x-map-explorer
            scope="admin"
            :categories="$categories"
            :cities="$cities"
            :neighborhoods="$neighborhoods"
            :statuses="\App\Enums\ReportStatus::cases()"
        />
    </div>
</section>

<div class="admin-split-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Derniers signalements reçus</h2>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline btn-sm">Voir tout</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="uc-table">
                    <thead>
                        <tr>
                            <th>Réf.</th>
                            <th>Titre</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentReports as $report)
                            <tr>
                                <td><strong>#{{ $report->reference }}</strong></td>
                                <td>
                                    <div style="font-weight:600;">{{ $report->title }}</div>
                                    <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ $report->neighborhood?->full_label }}</div>
                                </td>
                                <td><x-status-badge :status="$report->status" /></td>
                                <td><a href="{{ route('admin.reports.show', $report) }}" class="btn btn-outline btn-sm">Gérer</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" style="text-align:center;color:var(--uc-text-muted);">Aucun signalement.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Journal d’audit récent</h2>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-outline btn-sm">Paramètres</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="uc-table">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Acteur</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentLogs as $log)
                            <tr>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->user?->name ?? 'Système' }}</td>
                                <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="text-align:center;color:var(--uc-text-muted);">Aucune entrée d’audit.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/charts.js'])
@endPushOnce
