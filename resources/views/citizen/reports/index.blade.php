@extends('layouts.workspace')

@section('title', 'Mes signalements | UrbanCare')
@section('page_title', 'Mes signalements')
@section('page_subtitle', 'Consultez l’état et l’historique de vos déclarations')

@section('topbar_actions')
    <a href="{{ route('citizen.reports.create') }}" class="btn btn-primary btn-sm">+ Nouveau signalement</a>
@endsection

@section('content')
<form method="GET" action="{{ route('citizen.reports.index') }}" class="filter-bar">
    <div>
        <label class="form-label" for="search">Recherche</label>
        <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Titre, #URB...">
    </div>
    <div>
        <label class="form-label" for="category_id">Catégorie</label>
        <select id="category_id" name="category_id" class="form-select">
            <option value="">Toutes</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="status">Statut</label>
        <select id="status" name="status" class="form-select">
            <option value="">Tous</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </div>
    <div style="display:flex;gap:0.45rem;">
        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <a href="{{ route('citizen.reports.index') }}" class="btn btn-outline btn-sm">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="card-body">
        @if ($reports->isEmpty())
            <x-empty-state
                title="Aucun signalement trouvé"
                message="Créez un nouveau signalement en pointant l’emplacement sur la carte du Maroc."
                :actionUrl="route('citizen.reports.create')"
                actionLabel="Déclarer un problème"
            />
        @else
            <div class="table-responsive">
                <table class="uc-table report-table">
                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Titre & Catégorie</th>
                            <th>Quartier / Ville</th>
                            <th>Service</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td data-label="Référence"><strong>#{{ $report->reference }}</strong></td>
                                <td data-label="Signalement">
                                    <div style="font-weight:600;">{{ $report->title }}</div>
                                    <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ $report->category?->name }}</div>
                                </td>
                                <td data-label="Lieu">{{ $report->neighborhood?->full_label }}</td>
                                <td data-label="Service">{{ $report->department?->name ?? 'En attente' }}</td>
                                <td data-label="Statut"><x-status-badge :status="$report->status" /></td>
                                <td data-label="Date">{{ $report->created_at?->format('d/m/Y') }}</td>
                                <td class="report-table-actions">
                                    <a href="{{ route('citizen.reports.show', $report) }}" class="btn btn-primary btn-sm">Suivre</a>
                                    @can('update', $report)
                                        <a href="{{ route('citizen.reports.edit', $report) }}" class="btn btn-outline btn-sm">Modifier</a>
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
