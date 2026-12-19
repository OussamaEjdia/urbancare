@extends('layouts.workspace')

@section('title', __('Évaluations des agents | UrbanCare'))
@section('page_title', __('Évaluations des agents'))
@section('page_subtitle', __('Satisfaction et modération des avis'))

@section('content')
<div class="ratings-management">
    <header class="ratings-hero">
        <span class="ratings-hero-icon"><x-icon name="star" size="27" /></span>
        <div>
            <span class="ratings-eyebrow">{{ __('Satisfaction citoyenne') }}</span>
            <h1>{{ __('Évaluations des agents') }}</h1>
            <p>{{ __('Suivez les retours sur les interventions et gérez les commentaires publiés.') }}</p>
        </div>
    </header>

    <section class="ratings-metrics" aria-label="{{ __('Vue d’ensemble des évaluations') }}">
        <div class="ratings-metric">
            <span class="ratings-metric-icon is-saffron"><x-icon name="star" size="20" /></span>
            <span>{{ __('Note moyenne') }}</span>
            <strong>{{ $summary->average === null ? '—' : number_format($summary->average, 1, ',', ' ') }} <small>/ 5</small></strong>
        </div>
        <div class="ratings-metric">
            <span class="ratings-metric-icon"><x-icon name="reports" size="20" /></span>
            <span>{{ __('Évaluations reçues') }}</span>
            <strong>{{ $summary->total }}</strong>
        </div>
        <div class="ratings-metric">
            <span class="ratings-metric-icon"><x-icon name="users" size="20" /></span>
            <span>{{ __('Agents évalués') }}</span>
            <strong>{{ $summary->agents }}</strong>
        </div>
        <div class="ratings-metric">
            <span class="ratings-metric-icon is-terracotta"><x-icon name="history" size="20" /></span>
            <span>{{ __('Commentaires masqués') }}</span>
            <strong>{{ $summary->hidden ?? 0 }}</strong>
        </div>
    </section>

    @if ($pending > 0)
        <aside class="ratings-pending">
            <x-icon name="notifications" size="21" />
            <div>
                <strong>{{ $pending }} {{ __('signalement') }}{{ $pending === 1 ? '' : 's' }} {{ __('résolu') }}{{ $pending === 1 ? '' : 's' }} {{ __('en attente d’évaluation') }}</strong>
                <p>{{ __('Le citoyen à l’origine du signalement peut ouvrir son dossier et choisir « Évaluer l’agent ».') }}</p>
            </div>
            <a class="btn btn-outline btn-sm" href="{{ route('admin.reports.index', ['status' => 'RESOLVED']) }}">{{ __('Voir les dossiers résolus') }}</a>
        </aside>
    @endif

    <section class="ratings-panel" aria-labelledby="agent-satisfaction-title">
        <div class="ratings-panel-heading">
            <div>
                <span class="ratings-eyebrow">{{ __('Par agent') }}</span>
                <h2 id="agent-satisfaction-title">{{ __('Satisfaction des agents') }}</h2>
            </div>
            <span class="ratings-caption">{{ __('Le nom suit la recherche') }}</span>
        </div>
        @if ($agents->isNotEmpty())
            <div class="ratings-agent-grid">
                @foreach ($agents as $agent)
                    <a class="ratings-agent-card" href="{{ route('admin.ratings.index', ['search' => $agent->name]) }}#avis">
                        <span class="ratings-agent-initials" aria-hidden="true">{{ mb_strtoupper(mb_substr($agent->name, 0, 1)) }}</span>
                        <span class="ratings-agent-info">
                            <strong>{{ $agent->name }}</strong>
                            <span>{{ $agent->received_ratings_count }} {{ __('Avis') }}</span>
                        </span>
                        @if ($agent->received_ratings_count)
                            <span class="ratings-agent-score">{{ number_format($agent->received_ratings_avg_overall_rating, 1, ',', ' ') }} <small>/5</small></span>
                        @else
                            <span class="ratings-caption">{{ __('Non évalué') }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
            <div class="ratings-page-links">{{ $agents->fragment('agent-satisfaction-title')->links() }}</div>
        @else
            <p class="ratings-empty">{{ __('Aucun agent ne correspond à cette recherche.') }}</p>
        @endif
    </section>

    <section class="ratings-panel" id="avis" aria-labelledby="reviews-title">
        <div class="ratings-panel-heading">
            <div>
                <span class="ratings-eyebrow">{{ __('Retours citoyens') }}</span>
                <h2 id="reviews-title">{{ __('Gestion des avis') }}</h2>
            </div>
            <span class="ratings-count">{{ __('Résultats') }} ({{ $reviews->total() }})</span>
        </div>

        <form method="GET" action="{{ route('admin.ratings.index') }}#avis" class="ratings-filters">
            <div>
                <label class="form-label" for="rating-search">{{ __('Agent') }}</label>
                <input id="rating-search" class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Nom de l’agent') }}">
            </div>
            <div>
                <label class="form-label" for="rating-score">{{ __('Note arrondie') }}</label>
                <select id="rating-score" class="form-select" name="score">
                    <option value="">{{ __('Toutes les notes') }}</option>
                    @for ($n = 5; $n >= 1; $n--)
                        <option value="{{ $n }}" @selected(($filters['score'] ?? '') == $n)>{{ __('Étoile :number', ['number' => $n]) }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="form-label" for="rating-from">{{ __('Depuis') }}</label>
                <input id="rating-from" class="form-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div>
                <label class="form-label" for="rating-to">{{ __('Jusqu’au') }}</label>
                <input id="rating-to" class="form-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="ratings-filter-actions">
                <button class="btn btn-primary" type="submit">{{ __('Filtrer') }}</button>
                <a class="btn btn-outline" href="{{ route('admin.ratings.index') }}#avis">{{ __('Effacer') }}</a>
            </div>
        </form>

        <div class="ratings-review-grid">
            @forelse ($reviews as $review)
                <article class="ratings-review">
                    <div class="ratings-review-head">
                        <div>
                            <span class="ratings-eyebrow">{{ __('Agent') }}</span>
                            <h3>{{ $review->agent->name }}</h3>
                        </div>
                        <span class="ratings-agent-score">{{ number_format($review->overall_rating, 1, ',', ' ') }} <small>/5</small></span>
                    </div>
                    <x-rating-stars :value="$review->overall_rating" />
                    <div class="ratings-review-meta">
                        <span>{{ $review->citizen->name }}</span>
                        <time datetime="{{ $review->created_at->toIso8601String() }}">{{ $review->created_at->format('d/m/Y H:i') }}</time>
                    </div>
                    <a class="ratings-report-link" href="{{ route('admin.reports.show', $review->report) }}">
                        <x-icon name="reports" size="15" /> #{{ $review->report->reference }}
                    </a>
                    <p class="ratings-comment" dir="auto">{{ $review->comment ?? __('Sans commentaire') }}</p>
                    @if ($review->review_hidden_at)
                        <p class="ratings-hidden">{{ __('Commentaire masqué') }} · {{ $review->moderation_reason }}</p>
                    @endif
                    <details class="ratings-criteria">
                        <summary>{{ __('Détail des critères') }}</summary>
                        <dl>
                            @foreach (\App\Models\AgentRating::CRITERIA as $field => $label)
                                <div><dt>{{ $label }}</dt><dd>{{ $review->$field }}/5</dd></div>
                            @endforeach
                        </dl>
                    </details>
                    @if ($review->comment)
                        <details class="ratings-moderation">
                            <summary>{{ $review->review_hidden_at ? __('Rétablir le commentaire') : __('Modérer le commentaire') }}</summary>
                            <form method="POST" action="{{ route('admin.ratings.moderate', $review) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="{{ $review->review_hidden_at ? 'restore' : 'hide' }}">
                                <label for="reason-{{ $review->id }}">{{ __('Motif de modération') }}</label>
                                <input id="reason-{{ $review->id }}" class="form-control" name="reason" required maxlength="500">
                                <button class="btn btn-outline" type="submit">{{ $review->review_hidden_at ? __('Rétablir') : __('Masquer') }}</button>
                            </form>
                        </details>
                    @endif
                </article>
            @empty
                <div class="ratings-empty">
                    @if (! $summary->total)
                        <strong>{{ __('Aucune évaluation reçue pour le moment.') }}</strong>
                        <span>{{ __('Les avis apparaîtront ici après leur publication par les citoyens.') }}</span>
                    @else
                        <strong>{{ __('Aucun avis ne correspond à ces filtres.') }}</strong>
                    @endif
                    @if (array_filter($filters, fn ($value) => $value !== null && $value !== ''))
                        <a class="btn btn-outline btn-sm" href="{{ route('admin.ratings.index') }}#avis">{{ __('Effacer les filtres') }}</a>
                    @endif
                </div>
            @endforelse
        </div>
        <div class="ratings-page-links">{{ $reviews->fragment('avis')->links() }}</div>
    </section>
</div>
@endsection
