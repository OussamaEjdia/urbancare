@props(['summary'])
<div class="rating-summary">
    <div class="rating-score">
        <span class="rating-score-number">{{ $summary['average'] === null ? '—' : number_format($summary['average'], 1, ',', ' ') }}</span>
        <span>/ 5</span>
        <x-rating-stars :value="$summary['average'] ?? 0" />
        <small>{{ $summary['count'] }} {{ __('évaluation') }}{{ $summary['count'] === 1 ? '' : 's' }}</small>
    </div>
    <div class="rating-distribution" aria-label="{{ __('Répartition des évaluations') }}">
        @foreach (array_reverse($summary['distribution'], true) as $stars => $count)
            <div class="rating-bar-row">
                <span>{{ $stars }} ★</span>
                <progress max="{{ max(1, $summary['count']) }}" value="{{ $count }}" aria-label="{{ __(':stars étoiles : :count', ['stars' => $stars, 'count' => $count]) }}"></progress>
                <small>{{ $count }}</small>
            </div>
        @endforeach
    </div>
</div>
