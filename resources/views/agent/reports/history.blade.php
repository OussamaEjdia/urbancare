@extends('layouts.workspace')

@section('title', __('Historique des traitements | UrbanCare'))
@section('page_title', __('Historique de mes traitements'))
@section('page_subtitle', __('Consultez les dossiers clôturés et réparations effectuées'))

@section('content')
<div class="card">
    <div class="card-body">
        @if ($reports->isEmpty())
            <x-empty-state title="{{ __('Aucun dossier clôturé') }}" message="{{ __('Les dossiers résolus ou rejetés qui vous sont rattachés apparaîtront ici.') }}" />
        @else
            <div class="table-responsive">
                <table class="uc-table report-table">
                    <thead>
                        <tr>
                            <th>{{ __('Référence') }}</th>
                            <th>{{ __('Problème') }}</th>
                            <th>{{ __('Localisation') }}</th>
                            <th>{{ __('Statut') }}</th>
                            <th>{{ __('Photos résolution') }}</th>
                            <th>{{ __('Clôturé le') }}</th>
                            <th>{{ __('Dossier') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr>
                                <td data-label="{{ __('Référence') }}"><strong>#{{ $report->reference }}</strong></td>
                                <td data-label="{{ __('Signalement') }}">{{ $report->title }}</td>
                                <td data-label="{{ __('Lieu') }}">{{ $report->neighborhood?->full_label }}</td>
                                <td data-label="{{ __('Statut') }}"><x-status-badge :status="$report->status" /></td>
                                <td data-label="{{ __('Photos de résolution') }}">{{ $report->resolutionImages->count() }}</td>
                                <td data-label="{{ __('Clôturé le') }}">{{ ($report->resolved_at ?? $report->rejected_at ?? $report->updated_at)?->format('d/m/Y H:i') }}</td>
                                <td class="report-table-actions">
                                    <a href="{{ route('agent.reports.show', $report) }}" class="btn btn-outline btn-sm">{{ __('Consulter') }}</a>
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
