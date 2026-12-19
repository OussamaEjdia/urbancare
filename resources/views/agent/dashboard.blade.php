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
    <aside class="atlas-welcome-side" aria-label="Résumé de votre secteur">
        <span class="atlas-welcome-coordinate">SECTEUR · {{ $agent->department?->name ?? 'INTERVENTIONS' }}</span>
        <strong>{{ $stats['in_progress'] }} <small>interventions en cours</small></strong>
        <a href="{{ route('agent.reports.index') }}"><x-icon name="arrow" size="15" />Ouvrir ma file</a>
    </aside>
</section>

<div class="dashboard-section-heading">
    <div>
        <h2>Votre activité</h2>
        <p>Indicateurs des dossiers qui vous sont attribués</p>
    </div>
</div>

<div class="kpi-grid role-kpi-grid">
    <x-kpi-card label="Dossiers actifs" sub="Affectés à votre compte" :value="$stats['assigned_direct']" tone="navy" icon="reports" />
    <x-kpi-card label="Validés à démarrer" sub="En attente de prise en charge" :value="$stats['validated_pending']" tone="teal" icon="check" />
    <x-kpi-card label="Interventions en cours" sub="Travaux sur le terrain" :value="$stats['in_progress']" tone="orange" icon="wrench" />
    <x-kpi-card label="Résolus par vous" sub="Interventions clôturées" :value="$stats['resolved_by_me']" tone="green" icon="check" />
</div>

<div class="agent-workspace-grid">
    <div class="card agent-priority-card">
        <div class="card-header agent-priority-header">
            <div class="agent-priority-heading">
                <span class="agent-priority-heading-icon" aria-hidden="true"><x-icon name="reports" size="18" /></span>
                <div>
                    <span class="agent-priority-eyebrow">File de traitement</span>
                    <h2 class="card-title">Interventions prioritaires</h2>
                </div>
            </div>
            <div class="agent-priority-head-actions">
                <span class="agent-queue-count"><span>{{ $priorityTasks->count() }}</span> {{ $priorityTasks->count() === 1 ? 'dossier' : 'dossiers' }}</span>
                <a href="{{ route('agent.reports.index') }}" class="btn btn-outline btn-sm">Tout voir <x-icon name="arrow" size="15" /></a>
            </div>
        </div>
        <div class="card-body">
            @if ($priorityTasks->isEmpty())
                <x-empty-state title="Aucune intervention active" message="Aucun dossier validé ou en cours n’est actuellement affecté à votre file." />
            @else
                <div class="table-responsive agent-priority-table-scroll">
                    <table class="uc-table agent-priority-table">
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

    <div class="card agent-map-card">
        <div class="card-body">
            <div class="agent-dashboard-map">
                <x-map-explorer
                    scope="agent"
                    :categories="$categories"
                    :cities="$cities"
                    :neighborhoods="$neighborhoods"
                    :statuses="$statuses"
                    heightClass="uc-map-box-sm"
                    compact
                    title="Vos interventions sur la carte"
                    subtitle="Dossiers affectés et tâches accessibles à votre service."
                />
            </div>
        </div>
    </div>
</div>
</div>
@endsection
