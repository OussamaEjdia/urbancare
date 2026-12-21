@extends('layouts.public')

@section('title', __('Signalement #:reference | UrbanCare', ['reference' => $report->reference]))

@section('content')
    <div class="container public-report-detail-page">
        <div class="report-detail-back-row">
            <a href="{{ route('public.reports.index') }}" class="report-detail-back-link">
                <x-icon name="arrow" size="16" />
                {{ __('Retour aux signalements') }}
            </a>
            @if ($report->is_demo)
                <span class="report-demo-label"><x-icon name="info" size="14" />{{ __('Donnée de démonstration (exemple local)') }}</span>
            @endif
        </div>

        <header class="public-report-hero">
            <div class="public-report-hero-copy">
                <div class="public-report-eyebrow">
                    <span>{{ __('Signalement') }} · {{ $report->reference }}</span>
                    <span class="public-report-eyebrow-divider" aria-hidden="true"></span>
                    <time datetime="{{ $report->created_at?->toIso8601String() }}">{{ __('Déposé le :date', ['date' => $report->created_at?->format('d/m/Y à H:i')]) }}</time>
                </div>
                <h1>{{ $report->title }}</h1>
                <p class="public-report-category"><x-icon name="categories" size="16" />{{ \App\Support\CatalogText::label($report->category?->name) }}</p>
            </div>
            <div class="public-report-badges">
                <x-status-badge :status="$report->status" />
                <x-priority-badge :priority="$report->priority" />
            </div>
            <span class="public-report-hero-mark" aria-hidden="true"><x-icon name="pin" size="43" /></span>
        </header>

        <section class="report-facts-grid" aria-label="{{ __('Informations du signalement') }}">
            <article class="report-fact-card">
                <span class="report-fact-icon"><x-icon name="categories" size="18" /></span>
                <div><span class="report-fact-label">{{ __('Catégorie') }}</span><strong>{{ \App\Support\CatalogText::label($report->category?->name) }}</strong></div>
            </article>
            <article class="report-fact-card">
                <span class="report-fact-icon"><x-icon name="locations" size="18" /></span>
                <div><span class="report-fact-label">{{ __('Ville & quartier') }}</span><strong>{{ $report->neighborhood?->full_label }}</strong></div>
            </article>
            <article class="report-fact-card">
                <span class="report-fact-icon"><x-icon name="pin" size="18" /></span>
                <div><span class="report-fact-label">{{ __('Adresse') }}</span><strong>{{ $report->address }}</strong></div>
            </article>
            <article class="report-fact-card">
                <span class="report-fact-icon"><x-icon name="services" size="18" /></span>
                <div><span class="report-fact-label">{{ __('Service municipal') }}</span><strong>{{ \App\Support\CatalogText::label($report->department?->name) ?? __('En attente d’affectation') }}</strong></div>
            </article>
            @if ($report->assignedAgent?->isAgent() && $report->assignedAgent->is_active)
                <article class="report-fact-card">
                    <span class="report-fact-icon"><x-icon name="profile" size="18" /></span>
                    <div><span class="report-fact-label">{{ __('Agent affecté') }}</span><strong><a href="{{ route('public.agents.show', $report->assignedAgent) }}">{{ $report->assignedAgent->name }}</a></strong></div>
                </article>
            @endif
        </section>

        <div class="report-detail-main-grid">
            <main class="report-detail-primary-column">
                <section class="card report-detail-section report-description-card" aria-labelledby="report-description-heading">
                    <div class="card-header report-detail-section-header">
                        <span class="report-section-icon"><x-icon name="reports" size="19" /></span>
                        <div>
                            <h2 class="card-title" id="report-description-heading">{{ __('Description du problème') }}</h2>
                            <p>{{ __('Les détails transmis par le déclarant') }}</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="report-description-text">{{ $report->description }}</p>
                    </div>
                </section>

                <section class="card report-detail-section report-photos-card" aria-labelledby="report-photos-heading">
                    <div class="card-header report-detail-section-header">
                        <span class="report-section-icon"><x-icon name="expand" size="18" /></span>
                        <div>
                            <h2 class="card-title" id="report-photos-heading">{{ __('Photographies') }}</h2>
                            <p>{{ __('Éléments visuels associés au signalement') }}</p>
                        </div>
                    </div>
                    <div class="card-body report-photos-body">
                        @if ($report->initialImages->isEmpty() && $report->resolutionImages->isEmpty())
                            <p class="report-photos-empty">{{ __('Aucune photographie disponible pour ce signalement.') }}</p>
                        @else
                            @if ($report->initialImages->isNotEmpty())
                                <div class="report-photo-group">
                                    <h3 class="report-photo-group-title"><span class="report-photo-group-dot is-initial"></span>{{ __('Photos initiales') }} <span>{{ $report->initialImages->count() }}</span></h3>
                                    <div class="photo-grid report-photo-grid">
                                        @foreach ($report->initialImages as $img)
                                            <a href="{{ $img->url }}" target="_blank" rel="noopener" class="photo-card report-photo-card">
                                                <img src="{{ $img->url }}" alt="{{ __('Photo initiale :reference', ['reference' => $report->reference]) }}" loading="lazy">
                                                <span class="photo-card-caption">{{ $img->created_at?->format('d/m/Y') }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($report->resolutionImages->isNotEmpty())
                                <div class="report-photo-group is-resolution">
                                    <h3 class="report-photo-group-title"><span class="report-photo-group-dot is-resolution"></span>{{ __('Photos après résolution') }} <span>{{ $report->resolutionImages->count() }}</span></h3>
                                    <div class="photo-grid report-photo-grid">
                                        @foreach ($report->resolutionImages as $img)
                                            <a href="{{ $img->url }}" target="_blank" rel="noopener" class="photo-card report-photo-card">
                                                <img src="{{ $img->url }}" alt="{{ __('Photo de résolution :reference', ['reference' => $report->reference]) }}" loading="lazy">
                                                <span class="photo-card-caption">{{ __('Réparation') }} · {{ $img->created_at?->format('d/m/Y') }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                </section>
            </main>

            <aside class="report-detail-sidebar">
                <section class="card report-detail-section report-location-card" aria-labelledby="report-location-heading">
                    <div class="card-header report-detail-section-header">
                        <span class="report-section-icon"><x-icon name="map" size="19" /></span>
                        <div>
                            <h2 class="card-title" id="report-location-heading">{{ __('Localisation exacte') }}</h2>
                            <p>{{ $report->neighborhood?->full_label }}</p>
                        </div>
                    </div>
                    <div class="card-body report-location-body">
                        <x-report-map :report="$report" />
                        <div class="report-coordinates"><x-icon name="pin" size="15" /><span>{{ number_format($report->latitude, 5) }}, {{ number_format($report->longitude, 5) }}</span></div>
                    </div>
                </section>

                <section class="card report-detail-section report-history-card" aria-labelledby="report-history-heading">
                    <div class="card-header report-detail-section-header">
                        <span class="report-section-icon"><x-icon name="history" size="19" /></span>
                        <div>
                            <h2 class="card-title" id="report-history-heading">{{ __('Historique des statuts') }}</h2>
                            <p>{{ __('Suivi des étapes de traitement') }}</p>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($report->statusHistories->isNotEmpty())
                            <ul class="timeline report-status-timeline">
                                @foreach ($report->statusHistories as $history)
                                    <li class="timeline-item">
                                        <span class="timeline-dot" style="--timeline-status: {{ $history->to_status->color() }}"></span>
                                        <div class="report-history-entry">
                                            <x-status-badge :status="$history->to_status" />
                                            <time datetime="{{ $history->created_at?->toIso8601String() }}">{{ $history->created_at?->format('d/m/Y H:i') }}</time>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="report-history-empty">{{ __('Aucun changement de statut enregistré.') }}</p>
                        @endif
                    </div>
                </section>
            </aside>
        </div>

        <div class="report-detail-discussion">
            @include('reports.partials.public-comments', [
                'commentUrl' => route('public.reports.comments.store', $report),
            ])
        </div>
    </div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
