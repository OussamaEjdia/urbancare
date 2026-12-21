@extends('layouts.workspace')

@section('title', __('Suivi #:reference | UrbanCare', ['reference' => $report->reference]))
@section('page_title', __('Suivi du signalement #:reference', ['reference' => $report->reference]))
@section('page_subtitle', \App\Support\CatalogText::label($report->category?->name).' • '.$report->neighborhood?->full_label)

@section('topbar_actions')
    <a href="{{ route('citizen.reports.index') }}" class="btn btn-outline btn-sm citizen-report-back-action">
        <x-icon name="arrow" size="15" />{{ __('Mes signalements') }}
    </a>
    @can('update', $report)
        <a href="{{ route('citizen.reports.edit', $report) }}" class="btn btn-primary btn-sm citizen-report-edit-action">
            <x-icon name="settings" size="15" />{{ __('Modifier') }}
        </a>
    @endcan
@endsection

@section('content')
    <div class="citizen-report-detail-page">
        @if ($report->status === \App\Enums\ReportStatus::REJECTED && $report->rejection_reason)
            <section class="citizen-report-alert is-rejected" aria-label="{{ __('Motif de rejet') }}">
                <span class="citizen-report-alert-icon"><x-icon name="info" size="19" /></span>
                <div>
                    <strong>{{ __('Signalement rejeté') }}</strong>
                    <p>{{ $report->rejection_reason }}</p>
                </div>
            </section>
        @endif

        @if ($report->status === \App\Enums\ReportStatus::RESOLVED)
            <section class="citizen-report-alert is-resolved" aria-label="{{ __('Confirmation de résolution') }}">
                <span class="citizen-report-alert-icon"><x-icon name="check" size="19" /></span>
                <div>
                    <strong>{{ __('Problème résolu') }}</strong>
                    <p>{{ __('Intervention terminée le :date.', ['date' => $report->resolved_at?->format('d/m/Y à H:i')]) }}</p>
                </div>
            </section>
        @endif

        @if ($ratingAgent)
            <div class="citizen-report-rating-panel">
                @include('reports.partials.agent-rating-form')
            </div>
        @endif

        <header class="citizen-report-hero">
            <div class="citizen-report-hero-copy">
                <div class="citizen-report-reference-line">
                    <span class="citizen-report-reference-icon"><x-icon name="reports" size="17" /></span>
                    <span>{{ __('Signalement') }} · {{ $report->reference }}</span>
                    <span class="citizen-report-reference-dot" aria-hidden="true"></span>
                    <time datetime="{{ $report->created_at?->toIso8601String() }}">{{ __('Déclaré le :date', ['date' => $report->created_at?->format('d/m/Y à H:i')]) }}</time>
                </div>
                <h2>{{ $report->title }}</h2>
                <p class="citizen-report-category"><x-icon name="categories" size="16" />{{ \App\Support\CatalogText::label($report->category?->name) }}</p>
            </div>
            <div class="citizen-report-hero-status">
                <x-status-badge :status="$report->status" />
                <x-priority-badge :priority="$report->priority" />
            </div>
            <span class="citizen-report-hero-mark" aria-hidden="true"><x-icon name="pin" size="40" /></span>
        </header>

        <section class="citizen-report-facts" aria-label="{{ __('Informations principales') }}">
            <article class="citizen-report-fact">
                <span class="citizen-report-fact-icon"><x-icon name="pin" size="17" /></span>
                <div><span>{{ __('Adresse') }}</span><strong>{{ $report->address }}</strong></div>
            </article>
            <article class="citizen-report-fact">
                <span class="citizen-report-fact-icon"><x-icon name="locations" size="17" /></span>
                <div><span>{{ __('Ville & quartier') }}</span><strong>{{ $report->neighborhood?->full_label }}</strong></div>
            </article>
            <article class="citizen-report-fact">
                <span class="citizen-report-fact-icon"><x-icon name="services" size="17" /></span>
                <div><span>{{ __('Service affecté') }}</span><strong>{{ \App\Support\CatalogText::label($report->department?->name) ?? __('En attente d’affectation') }}</strong></div>
            </article>
        </section>

        <div class="citizen-report-content-grid">
            <main class="citizen-report-primary-column">
                <section class="card citizen-report-panel" aria-labelledby="citizen-report-description-heading">
                    <div class="card-header citizen-report-panel-header">
                        <span class="citizen-report-panel-icon"><x-icon name="reports" size="18" /></span>
                        <div>
                            <h3 class="card-title" id="citizen-report-description-heading">{{ __('Description du problème') }}</h3>
                            <p>{{ __('Les détails transmis avec votre signalement') }}</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="citizen-report-description">{{ $report->description }}</p>
                    </div>
                </section>

                <section class="card citizen-report-panel citizen-report-photos" aria-labelledby="citizen-report-photos-heading">
                    <div class="card-header citizen-report-panel-header">
                        <span class="citizen-report-panel-icon"><x-icon name="expand" size="18" /></span>
                        <div>
                            <h3 class="card-title" id="citizen-report-photos-heading">{{ __('Photographies') }}</h3>
                            <p>{{ __('Avant et après l’intervention municipale') }}</p>
                        </div>
                    </div>
                    <div class="card-body citizen-report-photos-body">
                        @if ($report->initialImages->isNotEmpty())
                            <div class="citizen-report-photo-group">
                                <h4><span class="citizen-report-photo-dot"></span>{{ __('Photos initiales') }} <span class="citizen-report-photo-count">{{ $report->initialImages->count() }}</span></h4>
                                <div class="photo-grid citizen-report-photo-grid">
                                    @foreach ($report->initialImages as $img)
                                        <a href="{{ $img->url }}" target="_blank" rel="noopener" class="photo-card citizen-report-photo-card">
                                            <img src="{{ $img->url }}" alt="{{ __('Photo initiale du signalement :reference', ['reference' => $report->reference]) }}" loading="lazy">
                                            <span class="photo-card-caption">{{ $img->created_at?->format('d/m/Y H:i') }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($report->resolutionImages->isNotEmpty())
                            <div class="citizen-report-photo-group is-resolved">
                                <h4><span class="citizen-report-photo-dot"></span>{{ __('Photos après intervention') }} <span class="citizen-report-photo-count">{{ $report->resolutionImages->count() }}</span></h4>
                                <div class="photo-grid citizen-report-photo-grid">
                                    @foreach ($report->resolutionImages as $img)
                                        <a href="{{ $img->url }}" target="_blank" rel="noopener" class="photo-card citizen-report-photo-card">
                                            <img src="{{ $img->url }}" alt="{{ __('Photo après réparation du signalement :reference', ['reference' => $report->reference]) }}" loading="lazy">
                                            <span class="photo-card-caption">{{ __('Réparé') }} · {{ $img->created_at?->format('d/m/Y H:i') }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($report->initialImages->isEmpty() && $report->resolutionImages->isEmpty())
                            <p class="citizen-report-empty-note">{{ __('Aucune photographie enregistrée.') }}</p>
                        @endif
                    </div>
                </section>

                <section class="citizen-report-reactions-panel">
                    @include('reports.partials.report-reactions')
                </section>

                <section class="card citizen-report-panel citizen-report-conversation" aria-labelledby="citizen-report-conversation-heading">
                    <div class="card-header citizen-report-panel-header">
                        <span class="citizen-report-panel-icon"><x-icon name="info" size="18" /></span>
                        <div>
                            <h3 class="card-title" id="citizen-report-conversation-heading">{{ __('Échanges avec le service municipal') }}</h3>
                            <p>{{ __('Ajoutez une précision ou consultez les réponses liées au dossier') }}</p>
                        </div>
                        <span class="citizen-report-conversation-count">{{ $report->reporterVisibleComments->count() }}</span>
                    </div>
                    <div class="card-body citizen-report-conversation-body">
                        <div class="citizen-report-message-list">
                            @forelse ($report->reporterVisibleComments as $comment)
                                <article class="citizen-report-message {{ $comment->user_id === $report->reporter_id ? 'is-citizen' : 'is-service' }}">
                                    <div class="citizen-report-message-heading">
                                        <strong>{{ $comment->user_id === $report->reporter_id ? __('Vous') : __('Service municipal') }}</strong>
                                        <time datetime="{{ $comment->created_at?->toIso8601String() }}">{{ $comment->created_at?->format('d/m/Y H:i') }}</time>
                                    </div>
                                    <p>{{ $comment->content }}</p>
                                    @if ($comment->is_public && ! $comment->is_internal)
                                        @include('reports.partials.reaction-picker', ['targetType' => 'comment', 'targetId' => $comment->id])
                                    @endif
                                </article>
                            @empty
                                <p class="citizen-report-empty-note">{{ __('Aucun message pour le moment.') }}</p>
                            @endforelse
                        </div>

                        <form method="POST" action="{{ route('citizen.reports.comments.store', $report) }}" class="citizen-report-message-form" data-loading-submit>
                            @csrf
                            <div class="form-group">
                                <label class="form-label" for="content">{{ __('Ajouter une précision ou un commentaire') }}</label>
                                <textarea id="content" name="content" class="form-control" required maxlength="2000" placeholder="{{ __('Votre message sera visible par les services chargés du dossier...') }}">{{ old('content') }}</textarea>
                                @error('content') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><x-icon name="arrow" size="15" />{{ __('Envoyer le message') }}</button>
                        </form>
                    </div>
                </section>
            </main>

            <aside class="citizen-report-sidebar">
                <section class="card citizen-report-panel citizen-report-map-panel" aria-labelledby="citizen-report-map-heading">
                    <div class="card-header citizen-report-panel-header">
                        <span class="citizen-report-panel-icon"><x-icon name="map" size="18" /></span>
                        <div>
                            <h3 class="card-title" id="citizen-report-map-heading">{{ __('Position sur la carte') }}</h3>
                            <p>{{ $report->neighborhood?->full_label }}</p>
                        </div>
                    </div>
                    <div class="card-body citizen-report-map-body">
                        <x-report-map :report="$report" />
                        <div class="citizen-report-coordinates"><x-icon name="pin" size="14" />{{ number_format($report->latitude, 5) }}, {{ number_format($report->longitude, 5) }}</div>
                    </div>
                </section>

                <section class="card citizen-report-panel citizen-report-history-panel" aria-labelledby="citizen-report-history-heading">
                    <div class="card-header citizen-report-panel-header">
                        <span class="citizen-report-panel-icon"><x-icon name="history" size="18" /></span>
                        <div>
                            <h3 class="card-title" id="citizen-report-history-heading">{{ __('Historique des statuts') }}</h3>
                            <p>{{ __('Suivi complet de votre dossier') }}</p>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($report->statusHistories->isNotEmpty())
                            <ul class="timeline citizen-report-timeline">
                                @foreach ($report->statusHistories as $history)
                                    <li class="timeline-item">
                                        <span class="timeline-dot" style="--citizen-timeline-status: {{ $history->to_status->color() }}"></span>
                                        <div class="citizen-report-history-entry">
                                            <x-status-badge :status="$history->to_status" />
                                            <time datetime="{{ $history->created_at?->toIso8601String() }}">{{ $history->created_at?->format('d/m/Y H:i') }}</time>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="citizen-report-empty-note">{{ __('Aucun changement de statut enregistré.') }}</p>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    </div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
