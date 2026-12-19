<section class="report-reaction-section" aria-label="Réactions au signalement">
    <h2>Réactions au signalement</h2>
    @include('reports.partials.reaction-picker', ['targetType' => 'report', 'targetId' => $report->id])
</section>
