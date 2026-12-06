@props(['status'])

@php
    $enum = $status instanceof \App\Enums\ReportStatus
        ? $status
        : \App\Enums\ReportStatus::from((string) $status);
@endphp

<span class="badge {{ $enum->cssClass() }}">
    {{ $enum->label() }}
</span>
