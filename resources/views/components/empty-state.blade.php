@props(['title' => 'Aucun élément trouvé', 'message' => 'Aucune donnée disponible pour le moment.', 'actionUrl' => null, 'actionLabel' => null])

<div class="empty-state">
    <div class="empty-state-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
    </div>
    <h3 style="margin-bottom:0.35rem;font-size:1.05rem;">{{ __($title) }}</h3>
    <p style="margin-bottom:1rem;max-width:44ch;margin-inline:auto;">{{ __($message) }}</p>
    @if ($actionUrl && $actionLabel)
        <a href="{{ $actionUrl }}" class="btn btn-primary btn-sm">{{ __($actionLabel) }}</a>
    @endif
</div>
