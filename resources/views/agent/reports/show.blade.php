@extends('layouts.workspace')

@section('title', __('Traitement #:reference | UrbanCare', ['reference' => $report->reference]))
@section('page_title', __('Traitement du signalement #:reference', ['reference' => $report->reference]))
@section('page_subtitle', \App\Support\CatalogText::label($report->category?->name).' • '.$report->neighborhood?->full_label)

@section('topbar_actions')
    <a href="{{ route('agent.reports.index') }}" class="btn btn-outline btn-sm">{{ __('← Retour à la liste') }}</a>
@endsection

@section('content')
<div class="agent-workspace-grid">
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
                        <div style="font-size:0.78rem;color:var(--uc-text-muted);">{{ __('Service municipal') }}</div>
                        <div style="font-weight:600;">{{ \App\Support\CatalogText::label($report->department?->name) ?? __('Non affecté') }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.78rem;color:var(--uc-text-muted);">{{ __('Agent responsable') }}</div>
                        <div style="font-weight:600;">{{ $report->assignedAgent?->name ?? __('À prendre en charge') }}</div>
                    </div>
                    <div class="form-group-full">
                        <div style="font-size:0.78rem;color:var(--uc-text-muted);">{{ __('Adresse du terrain') }}</div>
                        <div style="font-weight:600;">{{ $report->address }}</div>
                    </div>
                </div>

                <h3 style="font-size:0.95rem;margin-bottom:0.35rem;">{{ __('Description du problème') }}</h3>
                <p style="white-space:pre-line;margin-bottom:1.25rem;">{{ $report->description }}</p>

                @if ($report->initialImages->isNotEmpty())
                    <h4 style="font-size:0.88rem;margin-bottom:0.5rem;">{{ __('Photographies initiales') }}</h4>
                    <div class="photo-grid" style="margin-bottom:1.25rem;">
                        @foreach ($report->initialImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="{{ __('Photo initiale') }}">
                                <div class="photo-card-caption">{{ $img->created_at?->format('d/m/Y') }}</div>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($report->resolutionImages->isNotEmpty())
                    <h4 style="font-size:0.88rem;margin-bottom:0.5rem;color:var(--uc-green);"> {{ __('Photos après réparation') }} ({{ $report->resolutionImages->count() }})</h4>
                    <div class="photo-grid">
                        @foreach ($report->resolutionImages as $img)
                            <a href="{{ $img->url }}" target="_blank" class="photo-card">
                                <img src="{{ $img->url }}" alt="{{ __('Photo résolution') }}">
                                <div class="photo-card-caption">{{ __('Ajoutée le :date', ['date' => $img->created_at?->format('d/m/Y H:i')]) }}</div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @include('reports.partials.report-reactions')
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ __('Commentaires & Notes internes') }}</h2>
            </div>
            <div class="card-body">
                @forelse ($report->comments as $comment)
                    <div class="comment-bubble {{ $comment->is_internal ? 'is-internal' : '' }}">
                        <div class="comment-header">
                            <div>
                                <strong>{{ $comment->user?->name }}</strong>
                                <span style="margin-inline-start:0.35rem;" class="badge {{ $comment->is_internal ? 'badge-in-progress' : 'badge-neutral' }}">
                                    {{ $comment->is_internal ? __('Note interne') : ($comment->is_public ? __('Commentaire public') : __('Échange avec le déclarant')) }}
                                </span>
                            </div>
                            <span>{{ $comment->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <div style="font-size:0.9rem;">{{ $comment->content }}</div>
                    @if ($comment->is_public && ! $comment->is_internal)
                        @include('reports.partials.reaction-picker', ['targetType' => 'comment', 'targetId' => $comment->id])
                    @endif
                    </div>
                @empty
                    <p style="color:var(--uc-text-muted);">{{ __('Aucun commentaire ou note pour ce dossier.') }}</p>
                @endforelse

                @can('postInternalNote', $report)
                <form method="POST" action="{{ route('agent.reports.comments.store', $report) }}" style="margin-top:1rem;" data-loading-submit>
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="content">{{ __('Ajouter une communication') }}</label>
                        <textarea id="content" name="content" class="form-control" required placeholder="{{ __('Précision pour le déclarant ou note technique interne...') }}"></textarea>
                    </div>
                    <x-report-comment-visibility />
                    <button type="submit" class="btn btn-navy btn-sm">{{ __('Enregistrer le message') }}</button>
                </form>
                @endcan
            </div>
        </div>
    </div>

    <div>
        @can('startProgress', $report)
            <div class="agent-action-panel">
                <h3 style="font-size:1rem;margin-bottom:0.5rem;">{{ __('1. Démarrer l’intervention') }}</h3>
                <p style="font-size:0.86rem;color:var(--uc-text-muted);">
                    {{ __('Prenez en charge ce dossier validé pour le faire passer au statut « En cours ».') }}
                </p>
                <form method="POST" action="{{ route('agent.reports.start', $report) }}" data-loading-submit>
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="start_comment">{{ __('Note interne de prise en charge') }}</label>
                        <input type="text" id="start_comment" name="comment" class="form-control" placeholder="{{ __('Équipe dépêchée sur place...') }}">
                    </div>
                    <button type="submit" class="btn btn-warning" style="width:100%;">{{ __('Démarrer le traitement') }}</button>
                </form>
            </div>
        @endcan

        @can('uploadResolutionImage', $report)
            <div class="agent-action-panel">
                <h3 style="font-size:1rem;margin-bottom:0.5rem;">{{ __('Photos après réparation') }}</h3>
                <form method="POST" action="{{ route('agent.reports.resolution-images', $report) }}" enctype="multipart/form-data" data-loading-submit>
                    @csrf
                    <div class="form-group">
                        <input type="file" name="resolution_images[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control" required data-image-preview="agent-res-preview">
                        <div id="agent-res-preview" class="upload-preview-list" aria-live="polite"></div>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="width:100%;">{{ __('Téléverser les photos') }}</button>
                </form>
            </div>
        @endcan

        @can('resolve', $report)
            <div class="agent-action-panel" style="border-color:#86EFAC;background:#F0FDF4;">
                <h3 style="font-size:1rem;margin-bottom:0.5rem;color:#14532D;">{{ __('2. Clôturer et notifier le citoyen') }}</h3>
                <p style="font-size:0.85rem;color:#166534;">
                    {{ __('Une photo de résolution et une confirmation explicite sont requises. Le déclarant sera notifié automatiquement.') }}
                </p>
                <form method="POST" action="{{ route('agent.reports.resolve', $report) }}" enctype="multipart/form-data" data-confirm="{{ __('Confirmez-vous la résolution complète de ce problème et l’envoi de la notification au citoyen ?') }}" data-loading-submit>
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="resolution_images">Photo(s) de résolution @if ($report->resolutionImages->isEmpty()) <span class="required-mark">*</span> @endif</label>
                        <input type="file" id="resolution_images" name="resolution_images[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control" @if ($report->resolutionImages->isEmpty()) required @endif>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="resolution_note">{{ __('Compte rendu interne de réparation') }}</label>
                        <textarea id="resolution_note" name="resolution_note" class="form-control" placeholder="{{ __('Travaux effectués et vérification de conformité...') }}"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="checkbox-row">
                            <input type="checkbox" name="resolution_confirmed" value="1" required>
                            <span>{{ __('Je confirme que le problème a été réparé sur place.') }}</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-success" style="width:100%;">{{ __('Marquer comme résolu') }}</button>
                </form>
            </div>
        @endcan

        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-header">
                <h3 class="card-title">{{ __('Localisation exacte') }}</h3>
            </div>
            <div class="card-body">
                <x-report-map :report="$report" />
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Historique des statuts') }}</h3>
            </div>
            <div class="card-body">
                <ul class="timeline">
                    @foreach ($report->statusHistories as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot" style="background:{{ $history->to_status->color() }};box-shadow:0 0 0 2px {{ $history->to_status->color() }};"></span>
                            <div style="display:flex;justify-content:space-between;gap:0.4rem;">
                                <x-status-badge :status="$history->to_status" />
                                <span style="font-size:0.75rem;color:var(--uc-text-subtle);">{{ $history->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            @if ($history->comment)
                                <p style="margin:0.3rem 0 0;font-size:0.83rem;color:var(--uc-text-muted);">{{ $history->comment }}</p>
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
