@props(['report', 'routeName' => 'public.reports.show'])

@once
    @push('styles')
        <style>
            @include('components.report-card-styles')
        </style>
    @endpush
@endonce

@php
    $cover = $report->initialImages->first();
    $status = $report->status;
    $statusIcon = match ($status) {
        \App\Enums\ReportStatus::RESOLVED, \App\Enums\ReportStatus::VALIDATED => 'check',
        \App\Enums\ReportStatus::IN_PROGRESS => 'history',
        default => 'reports',
    };
    $updated = $report->updated_at ?? $report->created_at;
@endphp

<article class="report-card report-card--modern">
    <svg class="report-card-wave" viewBox="0 0 320 88" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 53C42 46 64 52 91 64s48 12 79-12 55-31 84-16 44 15 66 8v44H0Z" fill="#EAF5EF" />
        <path d="M0 67c39-19 66-20 100-5s56 25 89 13 54-20 82-9 36 10 49 7v15H0Z" fill="#DCEFE5" />
    </svg>
    <div class="report-card-heading">
        <span class="report-card-status {{ $status->cssClass() }}">
            <x-icon :name="$statusIcon" size="15" />
            {{ $status->label() }}
        </span>
        <time class="report-card-date" datetime="{{ $report->created_at?->toIso8601String() }}">
            <svg class="uc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3.5" y="5.5" width="17" height="15" rx="2" />
                <path d="M7.5 3v5M16.5 3v5M3.5 10h17" />
            </svg>
            {{ $report->created_at?->format('d/m/Y') }}
        </time>
        <a class="report-card-arrow" href="{{ route($routeName, $report) }}" aria-label="Consulter le signalement {{ $report->reference }}">
            <x-icon name="arrow" size="19" />
        </a>
    </div>

    <div class="report-card-media">
        <div class="report-card-thumb">
            @if ($cover)
                <img src="{{ $cover->url }}" alt="Photo du signalement {{ $report->reference }}" loading="lazy">
            @else
                <div class="report-card-no-image">
                    <x-icon name="map" size="27" />
                    <span>Aucune photo disponible</span>
                </div>
            @endif
        </div>
        <span class="report-card-category-icon">
            <x-icon :name="$report->category?->icon ?: 'categories'" size="24" />
        </span>
    </div>

    <div class="report-card-body">
        <h3 class="report-card-title" dir="auto">
            <a href="{{ route($routeName, $report) }}">{{ $report->title }}</a>
        </h3>

        <div class="report-card-location">
            <x-icon name="pin" size="17" />
            <span dir="auto">
                @if ($report->category)
                    <strong>{{ $report->category->name }}</strong>
                    <span aria-hidden="true"> · </span>
                @endif
                {{ $report->neighborhood?->full_label ?? $report->address }}
            </span>
        </div>

        <p class="report-card-excerpt" dir="auto">{{ $report->description }}</p>

        <div class="report-card-footer">
            <div class="report-card-details">
                @if (method_exists($report, 'publicReporterAlias'))
                    <span class="report-card-author" title="Signalé par {{ $report->publicReporterAlias() }}">
                        <x-icon name="users" size="17" />
                        <bdi>{{ $report->publicReporterAlias() }}</bdi>
                    </span>
                @endif
                @if ($updated)
                    <time class="report-card-updated" datetime="{{ $updated->toIso8601String() }}" title="Dernière mise à jour : {{ $updated->format('d/m/Y H:i') }}" aria-label="Dernière mise à jour : {{ $updated->format('d/m/Y H:i') }}">
                        <x-icon name="history" size="17" />
                        {{ preg_replace('/\s+/u', '', $updated->copy()->locale('fr')->diffForHumans(now(), true, true, 1)) }}
                    </time>
                @endif
            </div>
            <a class="report-card-consult" href="{{ route($routeName, $report) }}">
                Consulter <x-icon name="arrow" size="17" />
            </a>
        </div>
        <div class="report-card-reference">
            #{{ $report->reference }}
            @if ($report->is_demo)
                <span class="badge badge-demo report-card-demo">Démo</span>
            @endif
        </div>
    </div>
</article>
