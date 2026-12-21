@extends('layouts.workspace')

@section('title', __('Suivi #:reference | UrbanCare', ['reference' => $report->reference]))
@section('page_title', __('Suivi du signalement #:reference', ['reference' => $report->reference]))
@section('page_subtitle', \App\Support\CatalogText::label($report->category?->name).' • '.$report->neighborhood?->full_label)

@push('styles')
    @vite(['resources/css/citizen-report-detail.css'])
@endpush

@section('topbar_actions')
    <a href="{{ route('citizen.reports.index') }}" class="btn btn-outline btn-sm">{{ __('← Mes signalements') }}</a>
    @can('update', $report)
        <a href="{{ route('citizen.reports.edit', $report) }}" class="btn btn-primary btn-sm">{{ __('Modifier') }}</a>
    @endcan
@endsection

@section('content')
    <div class="citizen-report-detail">
        @if ($report->status === \App\Enums\ReportStatus::REJECTED && $report->rejection_reason)
            <div class="rejection-callout citizen-report-callout">
                <span class="citizen-report-callout-icon" aria-hidden="true"><x-icon name="info" size="19" /></span>
                <div>
                    <strong>{{ __('Signalement rejeté — Motif communiqué par l’administration :') }}</strong>
                    <p>{{ $report->rejection_reason }}</p>
                </div>
            </div>
        @endif

        @if ($report->status === \App\Enums\ReportStatus::RESOLVED)
            <div class="resolution-callout citizen-report-callout">
                <span class="citizen-report-callout-icon" aria-hidden="true"><x-icon name="check" size="19" /></span>
                <strong>{{ __('Problème résolu le :date !', ['date' => $report->resolved_at?->format('d/m/Y H:i')]) }}</strong>
            </div>
        @endif

        @if ($ratingAgent)
            @include('reports.partials.agent-rating-form')
        @endif

        <div class="citizen-layout-grid citizen-report-layout">
            <main class="citizen-report-main">
                <section class="card citizen-report-overview">
                    <div class="citizen-report-overview-header">
                        <span class="citizen-report-overview-icon" aria-hidden="true"><x-icon name="reports" size="22" /></span>
                        <div class="citizen-report-overview-copy">
                            <span class="citizen-report-reference">{{ $report->reference }}</span>
                            <h2>{{ $report->title }}</h2>
                            <div class="citizen-report-meta">
                                <span><x-icon name="calendar" size="15" />{{ __('Déclaré le') }} {{ $report->created_at?->format('d/m/Y H:i') }}</span>
                                <span><x-icon name="locations" size="15" />{{ $report->neighborhood?->full_label }}</span>
                            </div>
                        </div>
                        <div class="citizen-report-badges">
                            <x-status-badge :status="$report->status" />
                            <x-priority-badge :priority="$report->priority" />
                        </div>
                    </div>

                    <div class="citizen-report-overview-body">
                        <div class="citizen-report-facts">
                            <div class="citizen-report-fact">
                                <span class="citizen-report-fact-icon" aria-hidden="true"><x-icon name="locations" size="17" /></span>
                                <span>
                                    <span class="citizen-report-fact-label">{{ __('Adresse') }}</span>
                                    <strong>{{ $report->address }}</strong>
                                </span>
                            </div>
                            <div class="citizen-report-fact">
                                <span class="citizen-report-fact-icon" aria-hidden="true"><x-icon name="services" size="17" /></span>
                                <span>
                                    <span class="citizen-report-fact-label">{{ __('Service affecté') }}</span>
                                    <strong>{{ \App\Support\CatalogText::label($report->department?->name) ?? __('En attente d’affectation') }}</strong>
                                </span>
                            </div>
                        </div>

                        <div class="citizen-report-description">
                            <h3><x-icon name="reports" size="16" />{{ __('Description') }}</h3>
                            <p>{{ $report->description }}</p>
                        </div>
                    </div>
                </section>

                <section class="card citizen-report-card">
                    <div class="card-header citizen-report-card-header">
                        <span class="citizen-report-section-icon" aria-hidden="true"><x-icon name="expand" size="18" /></span>
                        <h2 class="card-title">{{ __('Photographies initiales & après réparation') }}</h2>
                    </div>
                    <div class="card-body citizen-report-photos">
                        @if ($report->initialImages->isNotEmpty())
                            <section class="citizen-report-photo-group" aria-labelledby="initial-photos-title">
                                <h3 id="initial-photos-title">{{ __('Vos photographies initiales') }}</h3>
                                <div class="photo-grid">
                                    @foreach ($report->initialImages as $img)
                                        <a href="{{ $img->url }}" target="_blank" rel="noopener noreferrer" class="photo-card">
                                            <img src="{{ $img->url }}" alt="{{ __('Photo initiale') }}">
                                            <span class="photo-card-caption">{{ $img->created_at?->format('d/m/Y H:i') }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                        @if ($report->resolutionImages->isNotEmpty())
                            <section class="citizen-report-photo-group is-resolved" aria-labelledby="resolution-photos-title">
                                <h3 id="resolution-photos-title">{{ __('Photos après intervention municipale') }}</h3>
                                <div class="photo-grid">
                                    @foreach ($report->resolutionImages as $img)
                                        <a href="{{ $img->url }}" target="_blank" rel="noopener noreferrer" class="photo-card">
                                            <img src="{{ $img->url }}" alt="{{ __('Photo après réparation') }}">
                                            <span class="photo-card-caption">{{ __('Réparé') }} ({{ $img->created_at?->format('d/m/Y H:i') }})</span>
                                        </a>
                                    @endforeach
                                </div>
                            </section>
                        @endif

                        @if ($report->initialImages->isEmpty() && $report->resolutionImages->isEmpty())
                            <p class="citizen-report-no-photos">{{ __('Aucune photographie enregistrée.') }}</p>
                        @endif
                    </div>
                </section>

                @include('reports.partials.report-reactions')

                <section class="card citizen-report-comments-card">
                    <div class="card-header citizen-report-card-header">
                        <span class="citizen-report-section-icon" aria-hidden="true"><x-icon name="notifications" size="18" /></span>
                        <h2 class="card-title">{{ __('Échanges avec le service municipal') }} ({{ $report->reporterVisibleComments->count() }})</h2>
                    </div>
                    <div class="card-body citizen-report-comments-body">
                        <div class="citizen-report-comment-list">
                            @forelse ($report->reporterVisibleComments as $comment)
                                <article class="citizen-report-comment {{ $comment->user_id === $report->reporter_id ? 'is-citizen' : 'is-service' }}">
                                    <div class="citizen-report-comment-meta">
                                        <strong>{{ $comment->user_id === $report->reporter_id ? __('Déclarant') : __('Service municipal') }}</strong>
                                        <time datetime="{{ $comment->created_at?->toIso8601String() }}">{{ $comment->created_at?->format('d/m/Y H:i') }}</time>
                                    </div>
                                    <p class="citizen-report-comment-text">{{ $comment->content }}</p>
                                    @if ($comment->is_public && ! $comment->is_internal)
                                        @include('reports.partials.reaction-picker', ['targetType' => 'comment', 'targetId' => $comment->id])
                                    @endif
                                </article>
                            @empty
                                <p class="citizen-report-no-comments">{{ __('Aucun message pour le moment.') }}</p>
                            @endforelse
                        </div>

                        <form method="POST" action="{{ route('citizen.reports.comments.store', $report) }}" class="citizen-report-comment-form" data-loading-submit>
                            @csrf
                            <div class="form-group">
                                <label class="form-label" for="content">{{ __('Ajouter une précision ou un commentaire') }}</label>
                                <textarea id="content" name="content" class="form-control" required placeholder="{{ __('Votre message sera visible par les services chargés du dossier...') }}"></textarea>
                                @error('content') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <x-icon name="arrow" size="15" />
                                {{ __('Envoyer le message') }}
                            </button>
                        </form>
                    </div>
                </section>
            </main>

            <aside class="citizen-report-sidebar">
                <section class="card citizen-report-map-card">
                    <div class="card-header citizen-report-card-header">
                        <span class="citizen-report-section-icon" aria-hidden="true"><x-icon name="map" size="18" /></span>
                        <h2 class="card-title">{{ __('Position sur la carte') }}</h2>
                    </div>
                    <div class="card-body citizen-report-map-body">
                        <x-report-map :report="$report" />
                        <span class="citizen-report-coordinates">
                            <x-icon name="locations" size="14" />
                            {{ number_format($report->latitude, 5) }}, {{ number_format($report->longitude, 5) }}
                        </span>
                    </div>
                </section>

                <section class="card citizen-report-history-card">
                    <div class="card-header citizen-report-card-header">
                        <span class="citizen-report-section-icon" aria-hidden="true"><x-icon name="history" size="18" /></span>
                        <h2 class="card-title">{{ __('Historique complet des statuts') }}</h2>
                    </div>
                    <div class="card-body citizen-report-history-body">
                        <ul class="timeline citizen-report-timeline">
                            @foreach ($report->statusHistories as $history)
                                <li class="timeline-item">
                                    <span class="timeline-dot" style="--timeline-color: {{ $history->to_status->color() }}; background: var(--timeline-color); box-shadow: 0 0 0 3px color-mix(in srgb, var(--timeline-color) 18%, transparent);"></span>
                                    <div class="citizen-report-history-entry">
                                        <x-status-badge :status="$history->to_status" />
                                        <time datetime="{{ $history->created_at?->toIso8601String() }}">{{ $history->created_at?->format('d/m/Y H:i') }}</time>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            </aside>
        </div>
    </div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
