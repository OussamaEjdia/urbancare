@extends('layouts.public')

@section('title', "Signalement #{$report->reference} | UrbanCare")

@section('content')
<div class="container" style="padding-block:1.75rem;">
    <div style="margin-bottom:1rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;">
        <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">&larr; Retour aux signalements</a>
        @if ($report->is_demo)
            <span class="badge badge-demo">Donnée de démonstration (exemple local)</span>
        @endif
    </div>

    <div class="card" style="margin-bottom:1.25rem;">
        <div class="card-header">
            <div>
                <div style="font-size:0.84rem;color:var(--uc-text-muted);margin-bottom:0.2rem;">
                    Référence #{{ $report->reference }} &bull; Publié par {{ $report->publicReporterAlias() }} le {{ $report->created_at?->format('d/m/Y à H:i') }}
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
                    <div style="font-size:0.82rem;color:var(--uc-text-muted);">Catégorie</div>
                    <div style="font-weight:600;">{{ $report->category?->name }}</div>
                </div>
                <div>
                    <div style="font-size:0.82rem;color:var(--uc-text-muted);">Ville & Quartier</div>
                    <div style="font-weight:600;">{{ $report->neighborhood?->full_label }}</div>
                </div>
                <div>
                    <div style="font-size:0.82rem;color:var(--uc-text-muted);">Adresse</div>
                    <div style="font-weight:600;">{{ $report->address }}</div>
                </div>
                <div>
                    <div style="font-size:0.82rem;color:var(--uc-text-muted);">Service municipal concerné</div>
                    <div style="font-weight:600;">{{ $report->department?->name ?? 'En attente d’affectation' }}</div>
                </div>
            </div>

            <h3 style="font-size:1rem;margin-bottom:0.4rem;">Description</h3>
            <p style="white-space:pre-line;color:var(--uc-text);margin-bottom:1.25rem;">{{ $report->description }}</p>

            @if ($report->status === \App\Enums\ReportStatus::RESOLVED && $report->resolution_note)
                <div class="alert alert-success">
                    <div>
                        <strong>Note de résolution :</strong> {{ $report->resolution_note }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="form-grid" style="align-items:start;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Localisation exacte</h2>
                <span style="font-size:0.8rem;color:var(--uc-text-muted);">{{ number_format($report->latitude, 5) }}, {{ number_format($report->longitude, 5) }}</span>
            </div>
            <div class="card-body">
                <div
                    class="uc-map-box uc-map-box-sm"
                    data-urbancare-map="single"
                    data-lat="{{ $report->latitude }}"
                    data-lng="{{ $report->longitude }}"
                    data-status-color="{{ $report->status->color() }}"
                    data-title="#{{ $report->reference }} — {{ $report->title }}"
                    data-address="{{ $report->address }}"
                ></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Historique des statuts</h2>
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
                            @if ($history->comment)
                                <p style="margin:0.4rem 0 0;font-size:0.86rem;color:var(--uc-text-muted);">{{ $history->comment }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:1.25rem;">
        <div class="card-header">
            <h2 class="card-title">Photographies</h2>
        </div>
        <div class="card-body">
            @if ($report->initialImages->isEmpty() && $report->resolutionImages->isEmpty())
                <p style="color:var(--uc-text-muted);margin:0;">Aucune photographie disponible pour ce signalement.</p>
            @else
                @if ($report->initialImages->isNotEmpty())
                    <h4 style="font-size:0.92rem;margin-bottom:0.65rem;">Photos initiales</h4>
                    <div class="photo-grid" style="margin-bottom:1.25rem;">
                        @foreach ($report->initialImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="Photo initiale {{ $report->reference }}">
                                <div class="photo-card-caption">{{ $img->created_at?->format('d/m/Y') }}</div>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($report->resolutionImages->isNotEmpty())
                    <h4 style="font-size:0.92rem;margin-bottom:0.65rem;color:var(--uc-green);">Photos après résolution</h4>
                    <div class="photo-grid">
                        @foreach ($report->resolutionImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="Photo de résolution {{ $report->reference }}">
                                <div class="photo-card-caption">Réparation ({{ $img->created_at?->format('d/m/Y') }})</div>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    </div>

    <div class="card" style="margin-top:1.25rem;">
        <div class="card-header">
            <h2 class="card-title">Commentaires publics ({{ $report->publicComments->count() }})</h2>
        </div>
        <div class="card-body">
            @forelse ($report->publicComments as $comment)
                <div style="border:1px solid var(--uc-border);border-radius:var(--uc-radius-sm);padding:0.85rem 1rem;margin-bottom:0.75rem;">
                    <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:var(--uc-text-muted);margin-bottom:0.35rem;">
                        <strong>
                            {{ $comment->user?->isDeclarant() ? $report->publicReporterAlias() : ($comment->user?->name ?? 'Service municipal') }}
                        </strong>
                        <span>{{ $comment->created_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    <div style="font-size:0.92rem;">{{ $comment->content }}</div>
                </div>
            @empty
                <p style="color:var(--uc-text-muted);margin:0;">Aucun commentaire public pour le moment.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
