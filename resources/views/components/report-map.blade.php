@props(['report'])

@php
    $photo = $report->initialImages->first();
    $photo?->setRelation('report', $report);
    $photoUrl = $photo && Gate::allows('viewImage', $photo)
        ? route('reports.images.show', $photo, absolute: false)
        : null;
@endphp

<div {{ $attributes->class(['uc-map-box', 'uc-map-box-sm']) }}
    data-urbancare-map="single"
    data-lat="{{ $report->latitude }}"
    data-lng="{{ $report->longitude }}"
    data-status-color="{{ $report->status->color() }}"
    data-status-label="{{ $report->status->label() }}"
    data-reference="{{ $report->reference }}"
    data-title="{{ $report->title }}"
    data-category="{{ \App\Support\CatalogText::label($report->category?->name) }}"
    data-description="{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($report->description), 125, preserveWords: true) }}"
    data-photo="{{ $photoUrl }}"
    data-address="{{ $report->address }}"
    data-demo="{{ (int) $report->is_demo }}"
    role="region"
    aria-label="{{ __('Localisation du signalement') }}"
></div>
