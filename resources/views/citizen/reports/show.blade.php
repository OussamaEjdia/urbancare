@extends('layouts.workspace')

@section('title', "Suivi #{$report->reference} | UrbanCare")
@section('page_title', "Suivi du signalement #{$report->reference}")
@section('page_subtitle', "{$report->category?->name} • {$report->neighborhood?->full_label}")

@section('topbar_actions')
    <a href="{{ route('citizen.reports.index') }}" class="btn btn-outline btn-sm">&larr; Mes signalements</a>
    @can('update', $report)
        <a href="{{ route('citizen.reports.edit', $report) }}" class="btn btn-primary btn-sm">Modifier</a>
    @endcan
@endsection

@section('content')
@if ($report->status === \App\Enums\ReportStatus::REJECTED && $report->rejection_reason)
    <div class="rejection-callout">
        <strong>Signalement rejeté — Motif communiqué par l’administration :</strong>
        <p style="margin:0.4rem 0 0;">{{ $report->rejection_reason }}</p>
    </div>
@endif

@if ($report->status === \App\Enums\ReportStatus::RESOLVED)
    <div class="resolution-callout">
        <strong>Problème résolu le {{ $report->resolved_at?->format('d/m/Y à H:i') }} !</strong>
        @if ($report->resolution_note)
            <p style="margin:0.4rem 0 0;">{{ $report->resolution_note }}</p>
        @endif
    </div>
@endif

<div class="citizen-layout-grid">
    <div>
        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-header">
                <div>
                    <h2 class="card-title">{{ $report->title }}</h2>
                    <div style="font-size:0.8rem;color:var(--uc-text-subtle);">Déclaré le {{ $report->created_at?->format('d/m/Y à H:i') }}</div>
                </div>
                <div style="display:flex;gap:0.45rem;">
                    <x-status-badge :status="$report->status" />
                    <x-priority-badge :priority="$report->priority" />
                </div>
            </div>
            <div class="card-body">
                <div class="form-grid" style="margin-bottom:1rem;">
                    <div>
                        <div style="font-size:0.78rem;color:var(--uc-text-muted);">Adresse</div>
                        <div style="font-weight:600;">{{ $report->address }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.78rem;color:var(--uc-text-muted);">Service affecté</div>
                        <div style="font-weight:600;">{{ $report->department?->name ?? 'En attente d’affectation' }}</div>
                    </div>
                </div>

                <h3 style="font-size:0.95rem;margin-bottom:0.35rem;">Description</h3>
                <p style="white-space:pre-line;margin:0;">{{ $report->description }}</p>
            </div>
        </div>

        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-header">
                <h2 class="card-title">Photographies initiales & après réparation</h2>
            </div>
            <div class="card-body">
                @if ($report->initialImages->isNotEmpty())
                    <h4 style="font-size:0.88rem;margin-bottom:0.5rem;">Vos photographies initiales</h4>
                    <div class="photo-grid" style="margin-bottom:1.25rem;">
                        @foreach ($report->initialImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="Photo initiale">
                                <div class="photo-card-caption">{{ $img->created_at?->format('d/m/Y H:i') }}</div>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($report->resolutionImages->isNotEmpty())
                    <h4 style="font-size:0.88rem;margin-bottom:0.5rem;color:var(--uc-green);">Photos après intervention municipale</h4>
                    <div class="photo-grid">
                        @foreach ($report->resolutionImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="Photo après réparation">
                                <div class="photo-card-caption">Réparé ({{ $img->created_at?->format('d/m/Y H:i') }})</div>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($report->initialImages->isEmpty() && $report->resolutionImages->isEmpty())
                    <p style="color:var(--uc-text-muted);margin:0;">Aucune photographie enregistrée.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Échanges publics ({{ $report->publicComments->count() }})</h2>
            </div>
            <div class="card-body">
                @forelse ($report->publicComments as $comment)
                    <div style="border:1px solid var(--uc-border);border-radius:var(--uc-radius-sm);padding:0.85rem 1rem;margin-bottom:0.75rem;">
                        <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:var(--uc-text-muted);margin-bottom:0.35rem;">
                            <strong>{{ $comment->user?->name }} ({{ $comment->user?->role->label() }})</strong>
                            <span>{{ $comment->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <div>{{ $comment->content }}</div>
                    </div>
                @empty
                    <p style="color:var(--uc-text-muted);">Aucun message pour le moment.</p>
                @endforelse

                <form method="POST" action="{{ route('citizen.reports.comments.store', $report) }}" style="margin-top:1rem;" data-loading-submit>
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="content">Ajouter une précision ou un commentaire</label>
                        <textarea id="content" name="content" class="form-control" required placeholder="Votre message sera visible par les services chargés du dossier..."></textarea>
                        @error('content') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Publier le commentaire</button>
                </form>
            </div>
        </div>
    </div>

    <div>
        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-header">
                <h2 class="card-title">Position sur la carte</h2>
                <span style="font-size:0.78rem;color:var(--uc-text-muted);">{{ number_format($report->latitude, 5) }}, {{ number_format($report->longitude, 5) }}</span>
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
                <h2 class="card-title">Historique complet des statuts</h2>
            </div>
            <div class="card-body">
                <ul class="timeline">
                    @foreach ($report->statusHistories as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot" style="background:{{ $history->to_status->color() }};box-shadow:0 0 0 2px {{ $history->to_status->color() }};"></span>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                                <x-status-badge :status="$history->to_status" />
                                <span style="font-size:0.76rem;color:var(--uc-text-subtle);">{{ $history->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            @if ($history->comment)
                                <p style="margin:0.35rem 0 0;font-size:0.84rem;color:var(--uc-text-muted);">{{ $history->comment }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
