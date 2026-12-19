<section class="report-reaction-section" aria-label="{{ __('Réactions au signalement') }}">
    <h2>{{ __('Réactions au signalement') }}</h2>
    @include('reports.partials.reaction-picker', ['targetType' => 'report', 'targetId' => $report->id])
</section>
