@props(['label', 'value', 'sub' => null, 'tone' => 'teal'])

<div class="kpi-card kpi-{{ $tone }}">
    <div class="kpi-label">{{ $label }}</div>
    <div class="kpi-value">{{ $value }}</div>
    @if ($sub)
        <div class="kpi-sub">{{ $sub }}</div>
    @endif
</div>
