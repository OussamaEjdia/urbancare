@props(['label', 'value', 'sub' => null, 'tone' => 'teal', 'icon' => null])

<div class="kpi-card kpi-{{ $tone }} {{ $icon ? 'admin-kpi-card' : '' }}">
    @if ($icon)
        <div class="admin-kpi-card-heading">
        <div class="kpi-label">{{ __($label) }}</div>
            <span class="admin-kpi-icon" aria-hidden="true"><x-icon :name="$icon" size="19" /></span>
        </div>
    @else
        <div class="kpi-label">{{ __($label) }}</div>
    @endif
    <div class="kpi-value">{{ $value }}</div>
    @if ($sub)
        <div class="kpi-sub">{{ __($sub) }}</div>
    @endif
</div>
