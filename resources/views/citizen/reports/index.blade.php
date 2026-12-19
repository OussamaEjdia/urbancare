@extends('layouts.workspace')

@section('title', __('Mes signalements | UrbanCare'))
@section('page_title', __('Mes signalements'))
@section('page_subtitle', __('Consultez l’état et l’historique de vos déclarations'))

@section('topbar_actions')
    <a href="{{ route('citizen.reports.create') }}" class="btn btn-primary btn-sm">{{ __('+ Nouveau signalement') }}</a>
@endsection

@section('content')
<form method="GET" action="{{ route('citizen.reports.index') }}" class="filter-bar">
    <div>
        <label class="form-label" for="search">{{ __('Recherche') }}</label>
        <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="{{ __('Titre, #URB...') }}">
    </div>
    <div>
        <label class="form-label" for="category_id">{{ __('Catégorie') }}</label>
        <select id="category_id" name="category_id" class="form-select">
            <option value="">{{ __('Toutes') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ \App\Support\CatalogText::label($category->name) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="status">{{ __('Statut') }}</label>
        <select id="status" name="status" class="form-select">
            <option value="">{{ __('Tous') }}</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div style="display:flex;gap:0.45rem;">
        <button type="submit" class="btn btn-primary btn-sm">{{ __('Filtrer') }}</button>
        <a href="{{ route('citizen.reports.index') }}" class="btn btn-outline btn-sm">{{ __('Réinitialiser') }}</a>
    </div>
</form>

<div class="card">
    <div class="card-body">
        @if ($reports->isEmpty())
            <x-empty-state
                title="{{ __('Aucun signalement trouvé') }}"
                message="{{ __('Créez un nouveau signalement en pointant l’emplacement sur la carte du Maroc.') }}"
                :actionUrl="route('citizen.reports.create')"
                actionLabel="Déclarer un problème"
            />
        @else
            <div class="table-responsive">
                <table class="uc-table report-table">
                    <thead>
                        <tr>
                            <th>{{ __('Référence') }}</th>
                            <th>{{ __('Titre & Catégorie') }}</th>
                            <th>{{ __('Quartier / Ville') }}</th>
                            <th>{{ __('Service') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td data-label="{{ __('Référence') }}"><strong>#{{ $report->reference }}</strong></td>
                                <td data-label="{{ __('Signalement') }}">
                                    <div style="font-weight:600;">{{ $report->title }}</div>
                                    <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ \App\Support\CatalogText::label($report->category?->name) }}</div>
                                </td>
                                <td data-label="{{ __('Lieu') }}">{{ $report->neighborhood?->full_label }}</td>
                                <td data-label="{{ __('Service') }}">{{ \App\Support\CatalogText::label($report->department?->name) ?? __('En attente') }}</td>
                                <td data-label="{{ __('Statut') }}"><x-status-badge :status="$report->status" /></td>
                                <td data-label="{{ __('Date') }}">{{ $report->created_at?->format('d/m/Y') }}</td>
                                <td class="report-table-actions">
                                    <a href="{{ route('citizen.reports.show', $report) }}" class="btn btn-primary btn-sm">{{ __('Suivre') }}</a>
                                    @can('update', $report)
                                        <a href="{{ route('citizen.reports.edit', $report) }}" class="btn btn-outline btn-sm">{{ __('Modifier') }}</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $reports->links() }}
        @endif
    </div>
</div>
@endsection
