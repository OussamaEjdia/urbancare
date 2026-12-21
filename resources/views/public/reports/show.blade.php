@extends('layouts.public')

@section('title', __('Signalement #:reference | UrbanCare', ['reference' => $report->reference]))

@section('content')
<div class="container" style="padding-block:1.75rem;">
    <div style="margin-bottom:1rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;">
        <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">{{ __('← Retour aux signalements') }}</a>
        @if ($report->is_demo)
            <span class="badge badge-demo">{{ __('Donnée de démonstration (exemple local)') }}</span>
        @endif
    </div>

    <div class="card" style="margin-bottom:1.25rem;">
        <div class="card-header">
            <div>
                <div style="font-size:0.84rem;color:var(--uc-text-muted);margin-bottom:0.2rem;">
                    Référence #{{ $report->reference }} &bull; Signalé le {{ $report->created_at?->format('d/m/Y H:i') }}
                </div>
                <h1 style="margin:0;font-size:1.45rem;">{{ $report->title }}</h1>
            </div>
            <div style="display:flex;gap:0.5rem;align-items:center;">
                <x-status-badge :status="$report->status" />
                <x-priority-badge :priority="$report->priority" />
            </div>
        </div>

        <div class="card-body">
            <div class="form-grid" style="margin-bottom:1.25rem;">
                <div>
                    <div style="font-size:0.82rem;color:var(--uc-text-muted);">{{ __('Catégorie') }}</div>
                    <div style="font-weight:600;">{{ \App\Support\CatalogText::label($report->category?->name) }}</div>
                </div>
                <div>
                    <div style="font-size:0.82rem;color:var(--uc-text-muted);">{{ __('Ville & Quartier') }}</div>
                    <div style="font-weight:600;">{{ $report->neighborhood?->full_label }}</div>
                </div>
                <div>
                    <div style="font-size:0.82rem;color:var(--uc-text-muted);">{{ __('Adresse') }}</div>
                    <div style="font-weight:600;">{{ $report->address }}</div>
                </div>
                <div>
                    <div style="font-size:0.82rem;color:var(--uc-text-muted);">{{ __('Service municipal concerné') }}</div>
                    <div style="font-weight:600;">{{ \App\Support\CatalogText::label($report->department?->name) ?? __('En attente d’affectation') }}</div>
                </div>
                @if ($report->assignedAgent?->isAgent() && $report->assignedAgent->is_active)
                    <div>
                        <div style="font-size:0.82rem;color:var(--uc-text-muted);">{{ __('Agent affecté') }}</div>
                        <a href="{{ route('public.agents.show', $report->assignedAgent) }}">{{ $report->assignedAgent->name }}</a>
                    </div>
                @endif
            </div>

            <h3 style="font-size:1rem;margin-bottom:0.4rem;">{{ __('Description') }}</h3>
            <p style="white-space:pre-line;color:var(--uc-text);margin-bottom:1.25rem;">{{ $report->description }}</p>

        </div>
    </div>

    <div class="form-grid" style="align-items:start;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ __('Localisation exacte') }}</h2>
                <span style="font-size:0.8rem;color:var(--uc-text-muted);">{{ number_format($report->latitude, 5) }}, {{ number_format($report->longitude, 5) }}</span>
            </div>
            <div class="card-body">
                <x-report-map :report="$report" />
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ __('Historique des statuts') }}</h2>
            </div>
            <div class="card-body">
                <ul class="timeline">
                    @foreach ($report->statusHistories as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot" style="background:{{ $history->to_status->color() }};box-shadow:0 0 0 2px {{ $history->to_status->color() }};"></span>
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                                <x-status-badge :status="$history->to_status" />
                                <span style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ $history->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.25rem;">
        <div class="card-header">
            <h2 class="card-title">{{ __('Photographies') }}</h2>
        </div>
        <div class="card-body">
            @if ($report->initialImages->isEmpty() && $report->resolutionImages->isEmpty())
                <p style="color:var(--uc-text-muted);margin:0;">{{ __('Aucune photographie disponible pour ce signalement.') }}</p>
            @else
                @if ($report->initialImages->isNotEmpty())
                    <h4 style="font-size:0.92rem;margin-bottom:0.65rem;">{{ __('Photos initiales') }}</h4>
                    <div class="photo-grid" style="margin-bottom:1.25rem;">
                        @foreach ($report->initialImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="{{ __('Photo initiale :reference', ['reference' => $report->reference]) }}">
                                <div class="photo-card-caption">{{ $img->created_at?->format('d/m/Y') }}</div>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($report->resolutionImages->isNotEmpty())
                    <h4 style="font-size:0.92rem;margin-bottom:0.65rem;color:var(--uc-green);">{{ __('Photos après résolution') }}</h4>
                    <div class="photo-grid">
                        @foreach ($report->resolutionImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="{{ __('Photo de résolution :reference', ['reference' => $report->reference]) }}">
                                <div class="photo-card-caption"> {{ __('Réparation') }} ({{ $img->created_at?->format('d/m/Y') }})</div>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    </div>

    <div style="margin-top:1.25rem;">
        @include('reports.partials.public-comments', [
            'commentUrl' => route('public.reports.comments.store', $report),
        ])
    </div>
</div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
