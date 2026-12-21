@extends('layouts.workspace')

@section('title', __('Suivi #:reference | UrbanCare', ['reference' => $report->reference]))
@section('page_title', __('Suivi du signalement #:reference', ['reference' => $report->reference]))
@section('page_subtitle', \App\Support\CatalogText::label($report->category?->name).' • '.$report->neighborhood?->full_label)

@section('topbar_actions')
    <a href="{{ route('citizen.reports.index') }}" class="btn btn-outline btn-sm">{{ __('← Mes signalements') }}</a>
    @can('update', $report)
        <a href="{{ route('citizen.reports.edit', $report) }}" class="btn btn-primary btn-sm">{{ __('Modifier') }}</a>
    @endcan
@endsection

@section('content')
@if ($report->status === \App\Enums\ReportStatus::REJECTED && $report->rejection_reason)
    <div class="rejection-callout">
        <strong>{{ __('Signalement rejeté — Motif communiqué par l’administration :') }}</strong>
        <p style="margin:0.4rem 0 0;">{{ $report->rejection_reason }}</p>
    </div>
@endif

@if ($report->status === \App\Enums\ReportStatus::RESOLVED)
    <div class="resolution-callout">
        <strong>{{ __('Problème résolu le :date !', ['date' => $report->resolved_at?->format('d/m/Y H:i')]) }}</strong>
    </div>
@endif

@if ($ratingAgent)
    @include('reports.partials.agent-rating-form')
@endif

<div class="citizen-layout-grid">
    <div>
        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-header">
                <div>
                    <h2 class="card-title">{{ $report->title }}</h2>
                    <div style="font-size:0.8rem;color:var(--uc-text-subtle);"> {{ __('Déclaré le') }} {{ $report->created_at?->format('d/m/Y H:i') }}</div>
                </div>
                <div style="display:flex;gap:0.45rem;">
                    <x-status-badge :status="$report->status" />
                    <x-priority-badge :priority="$report->priority" />
                </div>
            </div>
            <div class="card-body">
                <div class="form-grid" style="margin-bottom:1rem;">
                    <div>
                        <div style="font-size:0.78rem;color:var(--uc-text-muted);">{{ __('Adresse') }}</div>
                        <div style="font-weight:600;">{{ $report->address }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.78rem;color:var(--uc-text-muted);">{{ __('Service affecté') }}</div>
                        <div style="font-weight:600;">{{ \App\Support\CatalogText::label($report->department?->name) ?? __('En attente d’affectation') }}</div>
                    </div>
                </div>

                <h3 style="font-size:0.95rem;margin-bottom:0.35rem;">{{ __('Description') }}</h3>
                <p style="white-space:pre-line;margin:0;">{{ $report->description }}</p>
            </div>
        </div>

        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-header">
                <h2 class="card-title">{{ __('Photographies initiales & après réparation') }}</h2>
            </div>
            <div class="card-body">
                @if ($report->initialImages->isNotEmpty())
                    <h4 style="font-size:0.88rem;margin-bottom:0.5rem;">{{ __('Vos photographies initiales') }}</h4>
                    <div class="photo-grid" style="margin-bottom:1.25rem;">
                        @foreach ($report->initialImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="{{ __('Photo initiale') }}">
                                <div class="photo-card-caption">{{ $img->created_at?->format('d/m/Y H:i') }}</div>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($report->resolutionImages->isNotEmpty())
                    <h4 style="font-size:0.88rem;margin-bottom:0.5rem;color:var(--uc-green);">{{ __('Photos après intervention municipale') }}</h4>
                    <div class="photo-grid">
                        @foreach ($report->resolutionImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="{{ __('Photo après réparation') }}">
                                <div class="photo-card-caption"> {{ __('Réparé') }} ({{ $img->created_at?->format('d/m/Y H:i') }})</div>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($report->initialImages->isEmpty() && $report->resolutionImages->isEmpty())
                    <p style="color:var(--uc-text-muted);margin:0;">{{ __('Aucune photographie enregistrée.') }}</p>
                @endif
            </div>
        </div>

        @include('reports.partials.report-reactions')
        <div class="card">
            <div class="card-header">
                <h2 class="card-title"> {{ __('Échanges avec le service municipal') }} ({{ $report->reporterVisibleComments->count() }})</h2>
            </div>
            <div class="card-body">
                @forelse ($report->reporterVisibleComments as $comment)
                    <div style="border:1px solid var(--uc-border);border-radius:var(--uc-radius-sm);padding:0.85rem 1rem;margin-bottom:0.75rem;">
                        <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:var(--uc-text-muted);margin-bottom:0.35rem;">
                            <strong>{{ $comment->user_id === $report->reporter_id ? __('Déclarant') : __('Service municipal') }}</strong>
                            <span>{{ $comment->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <div>{{ $comment->content }}</div>
                    @if ($comment->is_public && ! $comment->is_internal)
                        @include('reports.partials.reaction-picker', ['targetType' => 'comment', 'targetId' => $comment->id])
                    @endif
                    </div>
                @empty
                    <p style="color:var(--uc-text-muted);">{{ __('Aucun message pour le moment.') }}</p>
                @endforelse

                <form method="POST" action="{{ route('citizen.reports.comments.store', $report) }}" style="margin-top:1rem;" data-loading-submit>
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="content">{{ __('Ajouter une précision ou un commentaire') }}</label>
                        <textarea id="content" name="content" class="form-control" required placeholder="{{ __('Votre message sera visible par les services chargés du dossier...') }}"></textarea>
                        @error('content') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('Envoyer le message') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div>
        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-header">
                <h2 class="card-title">{{ __('Position sur la carte') }}</h2>
                <span style="font-size:0.78rem;color:var(--uc-text-muted);">{{ number_format($report->latitude, 5) }}, {{ number_format($report->longitude, 5) }}</span>
            </div>
            <div class="card-body">
                <x-report-map :report="$report" />
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ __('Historique complet des statuts') }}</h2>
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
