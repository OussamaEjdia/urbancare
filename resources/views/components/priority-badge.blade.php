@props(['priority'])

@php
    $enum = $priority instanceof \App\Enums\ReportPriority
        ? $priority
        : \App\Enums\ReportPriority::from((string) $priority);

    $class = match ($enum) {
        \App\Enums\ReportPriority::URGENT => 'badge-rejected',
        \App\Enums\ReportPriority::HIGH => 'badge-in-progress',
        default => 'badge-neutral',
    };
@endphp

<span class="badge {{ $class }}">
    {{ $enum->label() }}
</span>
