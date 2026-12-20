@extends('layouts.workspace')

@section('title', __('Dossier #:reference | Admin UrbanCare', ['reference' => $report->reference]))
@section('page_title', __('Administration du signalement #:reference', ['reference' => $report->reference]))
@section('page_subtitle', \App\Support\CatalogText::label($report->category?->name).' • '.$report->neighborhood?->full_label)

@section('topbar_actions')
    <a href="{{ route('admin.reports.index') }}" class="btn btn-outline btn-sm">{{ __('← Liste des signalements') }}</a>
@endsection

@section('content')
<div class="admin-report-detail">
<div class="admin-detail-grid report-detail-grid">
    <div class="report-detail-main">
        <section class="card report-overview-card">
            <div class="card-header report-overview-header">
                <div class="report-overview-heading">
                    <span class="report-overview-reference">{{ __('Dossier') }} · #{{ $report->reference }}</span>
                    <h2 class="card-title">{{ $report->title }}</h2>
                    <p class="report-overview-byline">
                        {{ __('Déclaré par') }} <strong>{{ $report->reporter?->name }}</strong> ({{ $report->reporter?->email }}) le {{ $report->created_at?->format('d/m/Y H:i') }}
                    </p>
                </div>
                <div class="report-overview-badges">
                    <x-status-badge :status="$report->status" />
                    <x-priority-badge :priority="$report->priority" />
                </div>
            </div>
            <div class="card-body report-overview-body">
                @if ($report->status === \App\Enums\ReportStatus::REJECTED && $report->rejection_reason)
                    <div class="alert alert-error">
                        <div>
                            <strong>{{ __('Motif du rejet :') }}</strong> {{ $report->rejection_reason }}
                        </div>
                    </div>
                @endif

                <dl class="report-summary-facts">
                    <div class="report-summary-fact">
                        <dt>{{ __('Adresse') }}</dt>
                        <dd>{{ $report->address }}</dd>
                    </div>
                    <div class="report-summary-fact">
                        <dt>{{ __('Téléphone déclarant') }}</dt>
                        <dd>{{ $report->reporter?->phone ?? __('Non renseigné') }}</dd>
                    </div>
                    <div class="report-summary-fact">
                        <dt>{{ __('Service affecté') }}</dt>
                        <dd>{{ \App\Support\CatalogText::label($report->department?->name) ?? __('Non affecté') }}</dd>
                    </div>
                    <div class="report-summary-fact">
                        <dt>{{ __('Agent assigné') }}</dt>
                        <dd>{{ $report->assignedAgent?->name ?? __('Non assigné') }}</dd>
                    </div>
                </dl>

                <section class="report-description-panel" aria-labelledby="report-description-title">
                    <h3 id="report-description-title">{{ __('Description') }}</h3>
                    <p>{{ $report->description }}</p>
                </section>

                @if ($report->initialImages->isNotEmpty() || $report->resolutionImages->isNotEmpty())
                    <p class="form-hint report-photo-notice">{{ __('Avant d’autoriser une photo, vérifiez qu’elle ne montre aucun visage, plaque d’immatriculation ou renseignement personnel.') }}</p>
                @endif

                @if ($report->initialImages->isNotEmpty())
                    <h4 class="report-media-title">{{ __('Photographies initiales') }}</h4>
                    <div class="photo-grid report-media-grid">
                        @foreach ($report->initialImages as $img)
                            <x-report-photo-review :report="$report" :image="$img" alt="{{ __('Photo initiale') }}" />
                        @endforeach
                    </div>
                @endif

                @if ($report->resolutionImages->isNotEmpty())
                    <h4 class="report-media-title is-resolution">{{ __('Photos après réparation') }}</h4>
                    <div class="photo-grid report-media-grid">
                        @foreach ($report->resolutionImages as $img)
                            <x-report-photo-review :report="$report" :image="$img" alt="{{ __('Photo de résolution') }}" />
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="card report-detail-card report-history-card">
            <div class="card-header">
                <h2 class="card-title"> {{ __('Historique des affectations') }} ({{ $report->assignments->count() }})</h2>
            </div>
            <div class="card-body">
                @if ($report->assignments->isEmpty())
                    <p style="color:var(--uc-text-muted);margin:0;">{{ __('Aucune affectation enregistrée pour le moment.') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="uc-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Service') }}</th>
                                    <th>{{ __('Agent') }}</th>
                                    <th>{{ __('Par') }}</th>
                                    <th>{{ __('Note') }}</th>
                                    <th>{{ __('État') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report->assignments as $assignment)
                                    <tr>
                                        <td>{{ $assignment->created_at?->format('d/m/Y H:i') }}</td>
                                        <td>{{ \App\Support\CatalogText::label($assignment->department?->name) ?? '-' }}</td>
                                        <td>{{ $assignment->agent?->name ?? __('Service uniquement') }}</td>
                                        <td>{{ $assignment->assignedBy?->name ?? __('Système') }}</td>
                                        <td>{{ $assignment->note ?: '-' }}</td>
                                        <td>
                                            @if ($assignment->is_current)
                                                <span class="badge badge-validated">{{ __('Active') }}</span>
                                            @else
                                                <span class="badge badge-neutral">{{ __('Historique') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        @include('reports.partials.report-reactions')
        <section class="card report-detail-card report-comments-card">
            <div class="card-header">
                <h2 class="card-title">{{ __('Commentaires & Notes internes') }}</h2>
            </div>
            <div class="card-body">
                @forelse ($report->comments as $comment)
                    <article class="report-note {{ $comment->is_internal ? 'is-internal' : '' }}">
                        <div class="report-note-head">
                            <div>
                                <strong>{{ $comment->user?->name }}</strong>
                                <span class="badge {{ $comment->is_internal ? 'badge-in-progress' : 'badge-neutral' }}">
                                    {{ $comment->is_internal ? __('Note interne') : ($comment->is_public ? __('Public') : __('Échange avec le déclarant')) }}
                                </span>
                            </div>
                            <span>{{ $comment->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <p>{{ $comment->content }}</p>
                    @if ($comment->is_public && ! $comment->is_internal)
                        @include('reports.partials.reaction-picker', ['targetType' => 'comment', 'targetId' => $comment->id])
                    @endif
                    </article>
                @empty
                    <p style="color:var(--uc-text-muted);">{{ __('Aucun commentaire.') }}</p>
                @endforelse

                <form method="POST" action="{{ route('admin.reports.comments.store', $report) }}" style="margin-top:1rem;" data-loading-submit>
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="content">{{ __('Ajouter un commentaire ou note interne') }}</label>
                        <textarea id="content" name="content" class="form-control" required></textarea>
                    </div>
                    <x-report-comment-visibility />
                    <button type="submit" class="btn btn-navy btn-sm">{{ __('Enregistrer le message') }}</button>
                </form>
            </div>
        </section>
    </div>

    <aside class="admin-action-stack report-action-stack" aria-label="{{ __('Actions du signalement') }}">
        @can('validateReport', $report)
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('Valider le signalement') }}</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.reports.validate', $report) }}" data-loading-submit>
                        @csrf
                        <p class="form-hint">{{ __('La validation publie le titre, la description et l’emplacement, ainsi que les photos déjà autorisées. Vérifiez qu’ils ne contiennent pas de données personnelles.') }}</p>
                        <div class="form-group">
                            <label class="form-label" for="val_dept">{{ __('Service municipal (optionnel)') }}</label>
                            <select id="val_dept" name="department_id" class="form-select">
                                <option value=""> {{ __('Conserver') }} ({{ \App\Support\CatalogText::label($report->department?->name) ?? __('aucun') }})</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" @selected($report->department_id == $dept->id)>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="val_agent">{{ __('Agent (optionnel)') }}</label>
                            <select id="val_agent" name="assigned_agent_id" class="form-select">
                                <option value="">{{ __('Aucun agent pour l’instant') }}</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}">{{ $agent->name }}{{ $agent->department ? ' — '.\App\Support\CatalogText::label($agent->department->name) : '' }}</option>
                                @endforeach
                            </select>
                            <p class="form-hint">{{ __('Vous pouvez choisir tout agent actif, même s’il appartient à un autre service.') }}</p>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="val_note">{{ __('Note interne de validation') }}</label>
                            <input type="text" id="val_note" name="note" class="form-control" placeholder="{{ __('Dossier recevable...') }}">
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%;">{{ __('Valider ce signalement') }}</button>
                    </form>
                </div>
            </div>
        @endcan

        @can('assign', $report)
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ $report->assigned_agent_id || $report->department_id ? __('Affecter / Réaffecter') : __('Affecter à un service') }}</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.reports.assign', $report) }}" data-loading-submit>
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="assign_dept">{{ __('Service municipal') }}</label>
                            <select id="assign_dept" name="department_id" class="form-select">
                                <option value="">{{ __('Sélectionner un service') }}</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" @selected(old('department_id', $report->department_id) == $dept->id)>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="assign_agent">{{ __('Agent municipal') }}</label>
                            <select id="assign_agent" name="assigned_agent_id" class="form-select">
                                <option value="">{{ __('Tout agent du service') }}</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" @selected(old('assigned_agent_id', $report->assigned_agent_id) == $agent->id)>
                                        {{ $agent->name }}{{ $agent->department ? ' — '.\App\Support\CatalogText::label($agent->department->name) : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="form-hint">{{ __('Une affectation directe est possible pour toute catégorie.') }}</p>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="assign_note">{{ __('Note interne d’affectation') }}</label>
                            <textarea id="assign_note" name="note" class="form-control" style="min-height:70px;" placeholder="{{ __('Instructions pour l’équipe...') }}"></textarea>
                        </div>
                        <button type="submit" class="btn btn-navy" style="width:100%;">{{ __('Enregistrer l’affectation') }}</button>
                    </form>
                </div>
            </div>
        @endcan

        @can('startProgress', $report)
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('Démarrer le traitement') }}</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.reports.start', $report) }}" data-loading-submit>
                        @csrf
                        <button type="submit" class="btn btn-warning" style="width:100%;">{{ __('Passer « En cours »') }}</button>
                    </form>
                </div>
            </div>
        @endcan

        @can('resolve', $report)
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('Clôturer (Résolu)') }}</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.reports.resolve', $report) }}" enctype="multipart/form-data" data-loading-submit>
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="admin_res_images">{{ __('Photos de résolution') }}</label>
                            <input type="file" id="admin_res_images" name="resolution_images[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="admin_res_note">{{ __('Note interne de résolution') }}</label>
                            <textarea id="admin_res_note" name="resolution_note" class="form-control" style="min-height:70px;"></textarea>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-row">
                                <input type="checkbox" name="resolution_confirmed" value="1" required>
                                <span>{{ __('Confirmer la résolution') }}</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%;">{{ __('Marquer comme résolu') }}</button>
                    </form>
                </div>
            </div>
        @endcan

        @can('reject', $report)
            <div class="card" style="border-color:#FCA5A5;">
                <div class="card-header">
                    <h3 class="card-title" style="color:var(--uc-red);">{{ __('Rejeter le signalement') }}</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.reports.reject', $report) }}" data-confirm="{{ __('Confirmez-vous le rejet de ce signalement ? Le motif sera transmis au déclarant.') }}" data-loading-submit>
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="rejection_reason">{{ __('Motif de rejet obligatoire') }} <span class="required-mark">*</span></label>
                            <textarea id="rejection_reason" name="rejection_reason" class="form-control @error('rejection_reason') is-invalid @enderror" required placeholder="{{ __('Expliquez clairement la raison du rejet au citoyen...') }}">{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" class="btn btn-danger" style="width:100%;">{{ __('Rejeter avec motif') }}</button>
                    </form>
                </div>
            </div>
        @endcan

        <div class="card report-location-card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Carte & Chronologie') }}</h3>
            </div>
            <div class="card-body">
                <x-report-map :report="$report" class="report-map-before-timeline" />

                <ul class="timeline">
                    @foreach ($report->statusHistories as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot" style="background:{{ $history->to_status->color() }};box-shadow:0 0 0 2px {{ $history->to_status->color() }};"></span>
                            <div style="display:flex;justify-content:space-between;gap:0.4rem;">
                                <x-status-badge :status="$history->to_status" />
                                <span style="font-size:0.75rem;color:var(--uc-text-subtle);">{{ $history->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <div style="font-size:0.76rem;color:var(--uc-text-subtle);margin-top:0.2rem;">
                                Par {{ $history->changer?->name ?? __('Système') }}
                            </div>
                            @if ($history->comment)
                                <p style="margin:0.25rem 0 0;font-size:0.83rem;">{{ $history->comment }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </aside>
</div>
</div>
@endsection

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
