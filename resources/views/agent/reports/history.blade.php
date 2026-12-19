@extends('layouts.workspace')

@section('title', 'Historique des traitements | UrbanCare')
@section('page_title', 'Historique de mes traitements')
@section('page_subtitle', 'Consultez les dossiers clôturés et réparations effectuées')

@section('content')
<div class="card">
    <div class="card-body">
        @if ($reports->isEmpty())
            <x-empty-state title="Aucun dossier clôturé" message="Les dossiers résolus ou rejetés qui vous sont rattachés apparaîtront ici." />
        @else
            <div class="table-responsive">
                <table class="uc-table report-table">
                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Problème</th>
                            <th>Localisation</th>
                            <th>Statut</th>
                            <th>Photos résolution</th>
                            <th>Clôturé le</th>
                            <th>Dossier</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td data-label="Référence"><strong>#{{ $report->reference }}</strong></td>
                                <td data-label="Signalement">{{ $report->title }}</td>
                                <td data-label="Lieu">{{ $report->neighborhood?->full_label }}</td>
                                <td data-label="Statut"><x-status-badge :status="$report->status" /></td>
                                <td data-label="Photos de résolution">{{ $report->resolutionImages->count() }}</td>
                                <td data-label="Clôturé le">{{ ($report->resolved_at ?? $report->rejected_at ?? $report->updated_at)?->format('d/m/Y H:i') }}</td>
                                <td class="report-table-actions">
                                    <a href="{{ route('agent.reports.show', $report) }}" class="btn btn-outline btn-sm">Consulter</a>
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
