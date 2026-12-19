@extends('layouts.workspace')

@section('title', __('Gestion des signalements | Admin UrbanCare'))
@section('page_title', __('Tous les signalements'))
@section('page_subtitle', __('Validez, rejetez, affectez aux services municipaux et suivez l’avancement global'))

@section('topbar_actions')
    <a href="{{ route('admin.exports.csv', request()->query()) }}" class="btn btn-outline btn-sm">{{ __('Export CSV') }}</a>
    <a href="{{ route('admin.exports.pdf', request()->query()) }}" class="btn btn-navy btn-sm">{{ __('Export PDF') }}</a>
@endsection

@section('content')
<form method="GET" action="{{ route('admin.reports.index') }}" class="filter-bar">
    <div>
        <label class="form-label" for="search">{{ __('Recherche') }}</label>
        <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="{{ __('Réf., titre, rue...') }}">
    </div>
    <div>
        <label class="form-label" for="status">{{ __('Statut') }}</label>
        <select id="status" name="status" class="form-select">
            <option value="">{{ __('Tous') }}</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="category_id">{{ __('Catégorie') }}</label>
        <select id="category_id" name="category_id" class="form-select">
            <option value="">{{ __('Toutes') }}</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected(($filters['category_id'] ?? '') == $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="city_id">{{ __('Ville') }}</label>
        <select id="city_id" name="city_id" class="form-select" data-city-select data-neighborhood-target="#neighborhood_id">
            <option value="">{{ __('Toutes') }}</option>
            @foreach ($cities as $city)
                <option value="{{ $city->id }}" @selected(($filters['city_id'] ?? '') == $city->id)>{{ $city->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="neighborhood_id">{{ __('Quartier') }}</label>
        <select id="neighborhood_id" name="neighborhood_id" class="form-select" data-empty-label="{{ __('Tous') }}">
            <option value="">{{ __('Tous') }}</option>
            @foreach ($neighborhoods as $n)
                <option value="{{ $n->id }}" @selected(($filters['neighborhood_id'] ?? '') == $n->id)>{{ $n->full_label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="department_id">{{ __('Service') }}</label>
        <select id="department_id" name="department_id" class="form-select">
            <option value="">{{ __('Tous') }}</option>
            @foreach ($departments as $dept)
                <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="assigned_agent_id">{{ __('Agent') }}</label>
        <select id="assigned_agent_id" name="assigned_agent_id" class="form-select">
            <option value="">{{ __('Tous') }}</option>
            @foreach ($agents as $agent)
                <option value="{{ $agent->id }}" @selected(($filters['assigned_agent_id'] ?? '') == $agent->id)>{{ $agent->name }}</option>
            @endforeach
        </select>
    </div>
    <div style="display:flex;gap:0.45rem;">
        <button type="submit" class="btn btn-primary btn-sm">{{ __('Filtrer') }}</button>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-outline btn-sm">{{ __('Réinitialiser') }}</a>
    </div>
</form>

<div class="card">
    <div class="card-body">
        @if ($reports->isEmpty())
            <x-empty-state title="{{ __('Aucun signalement trouvé') }}" message="{{ __('Aucun signalement ne correspond aux filtres appliqués.') }}" />
        @else
            <div class="table-responsive">
                <table class="uc-table report-table">
                    <thead>
                        <tr>
                            <th>{{ __('Réf.') }}</th>
                            <th>{{ __('Signalement') }}</th>
                            <th>{{ __('Déclarant') }}</th>
                            <th>{{ __('Ville / Quartier') }}</th>
                            <th>{{ __('Service & Agent') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td data-label="{{ __('Référence') }}">
                                    <strong>#{{ $report->reference }}</strong>
                                    @if ($report->is_demo)
                                        <div><span class="badge badge-demo">{{ __('Démo') }}</span></div>
                                    @endif
                                </td>
                                <td data-label="{{ __('Signalement') }}">
                                    <div style="font-weight:600;">{{ $report->title }}</div>
                                    <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ \App\Support\CatalogText::label($report->category?->name) }}</div>
                                </td>
                                <td data-label="{{ __('Déclarant') }}">{{ $report->reporter?->name }}</td>
                                <td data-label="{{ __('Lieu') }}">{{ $report->neighborhood?->full_label }}</td>
                                <td data-label="{{ __('Service et agent') }}">
                                    <div>{{ \App\Support\CatalogText::label($report->department?->name) ?? __('Non affecté') }}</div>
                                    <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ $report->assignedAgent?->name ?? __('Aucun agent') }}</div>
                                </td>
                                <td data-label="{{ __('Statut') }}"><x-status-badge :status="$report->status" /></td>
                                <td data-label="{{ __('Date') }}">{{ $report->created_at?->format('d/m/Y') }}</td>
                                <td class="report-table-actions">
                                    <a href="{{ route('admin.reports.show', $report) }}" class="btn btn-primary btn-sm">{{ __('Administrer') }}</a>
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
