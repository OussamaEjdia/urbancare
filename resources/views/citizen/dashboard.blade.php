@extends('layouts.workspace')

@section('title', __('Tableau de bord citoyen | UrbanCare'))
@section('page_title', __('Tableau de bord citoyen'))
@section('page_subtitle', __('Suivez vos signalements urbains et recevez les alertes de résolution'))

@section('topbar_actions')
    <a href="{{ route('citizen.reports.create') }}" class="btn btn-primary btn-sm">{{ __('+ Nouveau signalement') }}</a>
@endsection

@section('content')
<div class="role-dashboard-page citizen-dashboard-page">
<section class="dashboard-welcome">
    <div>
        <span class="dashboard-eyebrow">{{ __('Espace citoyen') }}</span>
        <h1>{{ __('Votre ville avance avec vous.') }}</h1>
        <p>{{ __('Retrouvez vos signalements, leur progression et les dernières réponses des services municipaux.') }}</p>
    </div>
    <div class="dashboard-welcome-mark" aria-hidden="true"><x-icon name="globe" size="26" /></div>
    <aside class="atlas-welcome-side" aria-label="{{ __('Résumé de votre carnet citoyen') }}">
        <span class="atlas-welcome-coordinate">{{ __('MON CARNET · MAROC') }}</span>
        <strong>{{ $stats['total'] }} <small>{{ __('signalements suivis') }}</small></strong>
        <a href="{{ route('citizen.reports.create') }}"><x-icon name="plus" size="15" />{{ __('Décrire un problème') }}</a>
    </aside>
</section>

<div class="dashboard-section-heading">
    <div>
        <h2>{{ __('Vos indicateurs') }}</h2>
        <p>{{ __('État actuel de vos signalements') }}</p>
    </div>
</div>

<div class="kpi-grid role-kpi-grid">
    <x-kpi-card label="Mes signalements" :value="$stats['total']" tone="navy" />
    <x-kpi-card label="Reçus" :value="$stats['received']" tone="blue" />
    <x-kpi-card label="Validés" :value="$stats['validated']" tone="teal" />
    <x-kpi-card label="En cours" :value="$stats['in_progress']" tone="orange" />
    <x-kpi-card label="Résolus" :value="$stats['resolved']" tone="green" />
    <x-kpi-card label="Rejetés" :value="$stats['rejected']" tone="red" />
</div>

<div class="citizen-layout-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">{{ __('Mes derniers signalements') }}</h2>
            <a href="{{ route('citizen.reports.index') }}" class="btn btn-outline btn-sm">{{ __('Tout voir') }}</a>
        </div>
        <div class="card-body">
            @if ($recentReports->isEmpty())
                <x-empty-state
                    title="{{ __('Aucun signalement envoyé') }}"
                    message="{{ __('Vous n’avez pas encore déclaré d’anomalie urbaine.') }}"
                    :actionUrl="route('citizen.reports.create')"
                    actionLabel="Créer mon premier signalement"
                />
            @else
                <div class="table-responsive">
                    <table class="uc-table">
                        <thead>
                            <tr>
                                <th>{{ __('Référence') }}</th>
                                <th>{{ __('Problème') }}</th>
                                <th>{{ __('Localisation') }}</th>
                                <th>{{ __('Statut') }}</th>
                                <th>{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentReports as $report)
                                <tr>
                                    <td><strong>#{{ $report->reference }}</strong></td>
                                    <td>
                                        <div>{{ $report->title }}</div>
                                        <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ \App\Support\CatalogText::label($report->category?->name) }}</div>
                                    </td>
                                    <td>{{ $report->neighborhood?->full_label }}</td>
                                    <td><x-status-badge :status="$report->status" /></td>
                                    <td>
                                        <a href="{{ route('citizen.reports.show', $report) }}" class="btn btn-outline btn-sm">{{ __('Suivre') }}</a>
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
            <h2 class="card-title">{{ __('Notifications récentes') }}</h2>
            <a href="{{ route('notifications.index') }}" class="btn btn-outline btn-sm">{{ __('Centre complet') }}</a>
        </div>
        <div>
            @forelse ($recentNotifications as $notif)
                @php($notificationText = \App\Support\NotificationText::forDisplay($notif->data))
                <div class="notification-item {{ $notif->read_at ? '' : 'is-unread' }}">
                    <div>
                        <div style="font-weight:600;font-size:0.88rem;">{{ $notificationText['subject'] }}</div>
                        <div style="font-size:0.82rem;color:var(--uc-text-muted);">{{ $notificationText['message'] }}</div>
                        <div style="font-size:0.74rem;color:var(--uc-text-subtle);margin-top:0.25rem;">
                            {{ $notif->created_at?->diffForHumans() }}
                        </div>
                    </div>
                    <a href="{{ route('notifications.open', $notif->id) }}" class="btn btn-outline btn-sm">{{ __('Ouvrir') }}</a>
                </div>
            @empty
                <div class="card-body">
                    <x-empty-state title="{{ __('Aucune notification') }}" message="{{ __('Vos alertes de suivi et de résolution s’afficheront ici.') }}" />
                </div>
            @endforelse
        </div>
    </div>
</div>
</div>
@endsection
