@props(['report', 'routeName' => 'public.reports.show'])

@php
    $cover = $report->initialImages->first();
@endphp

<article class="report-card">
    <div class="report-card-thumb">
        @if ($cover)
            <img src="{{ $cover->url }}" alt="Photo du signalement {{ $report->reference }}">
        @else
            <div style="height:100%;display:flex;align-items:center;justify-content:center;color:var(--uc-text-subtle);font-size:0.85rem;">
                Aucune photographie jointe
            </div>
        @endif
        <div style="position:absolute;top:10px;inset-inline-start:10px;display:flex;gap:0.35rem;flex-wrap:wrap;">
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
            <a href="{{ route($routeName, $report) }}" style="color:var(--uc-navy);">
                {{ $report->title }}
            </a>
        </h3>

        <div style="font-size:0.84rem;color:var(--uc-text-muted);">
            <strong>{{ $report->category?->name }}</strong>
            &bull; {{ $report->neighborhood?->full_label ?? $report->address }}
        </div>

        <p style="font-size:0.86rem;color:var(--uc-text-subtle);margin-bottom:0.25rem;">
            {{ \Illuminate\Support\Str::limit($report->description, 110) }}
        </p>

        <div class="report-card-footer">
            <span>Par {{ $report->publicReporterAlias() }}</span>
            <a href="{{ route($routeName, $report) }}" class="btn btn-outline btn-sm">Consulter</a>
        </div>
    </div>
</article>
