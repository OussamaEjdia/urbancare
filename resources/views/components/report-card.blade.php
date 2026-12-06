@props(['report', 'routeName' => 'public.reports.show'])

@php
    $cover = $report->initialImages->first();
@endphp

<article class="report-card">
    <div class="report-card-thumb">
        @if ($cover)
            <img src="{{ $cover->url }}" alt="Photo du signalement {{ $report->reference }}" loading="lazy">
        @else
            <div class="report-card-no-image">
                Aucune photographie jointe
            </div>
        @endif
        <div class="report-card-flags">
            <x-status-badge :status="$report->status" />
            @if ($report->is_demo)
                <span class="badge badge-demo">Démo</span>
            @endif
        </div>
    </div>

    <div class="report-card-body">
        <div class="report-card-meta">
            <span>#{{ $report->reference }}</span>
            <span>{{ $report->created_at?->format('d/m/Y') }}</span>
        </div>

        <h3 class="report-card-title">
            <a href="{{ route($routeName, $report) }}">
                {{ $report->title }}
            </a>
        </h3>

        <div class="report-card-location">
            <strong>{{ $report->category?->name }}</strong>
            &bull; {{ $report->neighborhood?->full_label ?? $report->address }}
        </div>

        <p class="report-card-excerpt">
            {{ \Illuminate\Support\Str::limit($report->description, 110) }}
        </p>

        <div class="report-card-footer">
            <span>Par {{ $report->publicReporterAlias() }}</span>
            <a href="{{ route($routeName, $report) }}" class="btn btn-outline btn-sm">Consulter</a>
        </div>
    </div>
</article>
