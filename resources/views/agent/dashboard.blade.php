@extends('layouts.workspace')

@section('title', 'Tableau de bord agent | UrbanCare')
@section('page_title', 'Tableau de bord agent municipal')
@section('page_subtitle', $agent->department ? "Service : {$agent->department->name}" : 'Interventions techniques')

@section('topbar_actions')
    <a href="{{ route('agent.reports.index') }}" class="btn btn-primary btn-sm">Voir mes interventions</a>
@endsection

@section('content')
<div class="role-dashboard-page agent-dashboard-page">
<section class="dashboard-welcome">
    <div>
        <span class="dashboard-eyebrow">Espace technique</span>
        <h2>Vos interventions, en un coup d’œil.</h2>
        <p>Priorisez les dossiers actifs, suivez votre charge de travail et mettez à jour les interventions terrain.</p>
    </div>
    <div class="dashboard-welcome-mark" aria-hidden="true"><x-icon name="services" size="26" /></div>
</section>

<div class="dashboard-section-heading">
    <div>
        <h2>Votre activité</h2>
        <p>Indicateurs des dossiers qui vous sont attribués</p>
    </div>
</div>

<div class="kpi-grid role-kpi-grid">
    <x-kpi-card label="Assignés à moi (actifs)" :value="$stats['assigned_direct']" tone="navy" />
    <x-kpi-card label="Validés à prendre en charge" :value="$stats['validated_pending']" tone="teal" />
    <x-kpi-card label="En cours d’intervention" :value="$stats['in_progress']" tone="orange" />
    <x-kpi-card label="Résolus par mes soins" :value="$stats['resolved_by_me']" tone="green" />
</div>

<div class="agent-workspace-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Interventions prioritaires</h2>
            <a href="{{ route('agent.reports.index') }}" class="btn btn-outline btn-sm">Tout voir</a>
        </div>
        <div class="card-body">
            @if ($priorityTasks->isEmpty())
                <x-empty-state title="Aucune intervention active" message="Aucun dossier validé ou en cours n’est actuellement affecté à votre file." />
            @else
                <div class="table-responsive">
                    <table class="uc-table">
                        <thead>
                            <tr>
                                <th>Réf.</th>
                                <th>Problème</th>
                                <th>Quartier</th>
                                <th>Statut</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($priorityTasks as $report)
                                <tr>
                                    <td><strong>#{{ $report->reference }}</strong></td>
                                    <td>
                                        <div style="font-weight:600;">{{ $report->title }}</div>
                                        <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ $report->category?->name }}</div>
                                    </td>
                                    <td>{{ $report->neighborhood?->full_label }}</td>
                                    <td><x-status-badge :status="$report->status" /></td>
                                    <td>
                                        <a href="{{ route('agent.reports.show', $report) }}" class="btn btn-primary btn-sm">Traiter</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Carte de mes interventions</h2>
            <span class="badge badge-neutral" data-map-count>Chargement…</span>
        </div>
        <div class="card-body">
            <div
                class="uc-map-box uc-map-box-sm"
                data-urbancare-map="explorer"
                data-map-scope="agent"
                data-map-endpoint="{{ route('api.map.reports') }}"
                data-default-lat="31.7917"
                data-default-lng="-7.0926"
                data-default-zoom="6"
            ></div>
            <div class="map-feedback" role="status" aria-live="polite" data-map-status>Chargement...</div>
        </div>
    </div>
</div>
</div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
