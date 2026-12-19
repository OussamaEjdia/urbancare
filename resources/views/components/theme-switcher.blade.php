<div class="field-theme-switch" data-theme-switcher role="group" aria-label="{{ __('Mode d’affichage') }}">
    <button type="button" data-theme-choice="light" aria-label="{{ __('Thème clair') }}" title="{{ __('Clair') }}">
        <x-icon name="sun" size="16" />
    </button>
    <button type="button" data-theme-choice="dark" aria-label="{{ __('Thème sombre') }}" title="{{ __('Sombre') }}">
        <x-icon name="moon" size="16" />
    </button>
    <button type="button" data-theme-choice="system" aria-label="{{ __('Suivre le thème du système') }}" title="{{ __('Système') }}">
        <span class="field-theme-system-icon" aria-hidden="true">◐</span>
    </button>
</div>
