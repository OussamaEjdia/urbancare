@extends('layouts.workspace')

@section('title', 'Interventions assignées | UrbanCare')
@section('page_title', 'Interventions actives')
@section('page_subtitle', 'Traitez les dossiers validés ou en cours')

@section('topbar_actions')
    <a href="{{ route('agent.reports.history') }}" class="btn btn-outline btn-sm">Dossiers clôturés</a>
@endsection

@section('content')
<form method="GET" action="{{ route('agent.reports.index') }}" class="filter-bar">
    <div>
        <label class="form-label" for="search">Recherche</label>
        <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Titre, #URB...">
    </div>
    <div>
        <label class="form-label" for="assignment">Périmètre</label>
        <select id="assignment" name="assignment" class="form-select">
            <option value="">{{ $canClaimDepartmentReports ? 'Tous mes dossiers accessibles' : 'Mes dossiers attribués' }}</option>
            <option value="mine" @selected(($filters['assignment'] ?? '') === 'mine')>Assignés directement à moi</option>
            @if ($canClaimDepartmentReports)
                <option value="department" @selected(($filters['assignment'] ?? '') === 'department')>Non attribués de mon service</option>
            @endif
        </select>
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
        <label class="form-label" for="neighborhood_id">Quartier</label>
        <select id="neighborhood_id" name="neighborhood_id" class="form-select">
            <option value="">Tous</option>
            @foreach ($neighborhoods as $n)
                <option value="{{ $n->id }}" @selected(($filters['neighborhood_id'] ?? '') == $n->id)>{{ $n->full_label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="status">Statut</label>
        <select id="status" name="status" class="form-select">
            <option value="">Tous</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="date_from">Depuis</label>
        <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
    </div>
    <div style="display:flex;gap:0.45rem;">
        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <a href="{{ route('agent.reports.index') }}" class="btn btn-outline btn-sm">Réinitialiser</a>
    </div>
</form>

<div class="card">
    <div class="card-body">
        @if ($reports->isEmpty())
            <x-empty-state title="Aucun signalement trouvé" message="Aucun dossier ne correspond aux critères sélectionnés." />
        @else
            <div class="table-responsive">
                <table class="uc-table report-table">
                    <thead>
                        <tr>
                            <th>Réf.</th>
                            <th>Titre & Catégorie</th>
                            <th>Ville / Quartier</th>
                            <th>Attribution</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Action</th>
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
                                <td data-label="Attribution">
                                    @if ($report->assignedAgent)
                                        <span>{{ $report->assignedAgent->name }}</span>
                                    @else
                                        <span class="badge badge-neutral">Service ({{ $report->department?->code }})</span>
                                    @endif
                                </td>
                                <td data-label="Statut"><x-status-badge :status="$report->status" /></td>
                                <td data-label="Date">{{ $report->created_at?->format('d/m/Y') }}</td>
                                <td class="report-table-actions">
                                    <a href="{{ route('agent.reports.show', $report) }}" class="btn btn-primary btn-sm">Ouvrir</a>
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
