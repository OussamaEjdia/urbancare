@props(['mode' => 'login'])
@once
    <style>
        @view-transition { navigation: auto; }
        @media (prefers-reduced-motion: reduce) {
            @view-transition { navigation: none; }
        }
    </style>
@endonce
<div class="atlas-auth">
    <div class="atlas-auth-scene" aria-hidden="true">
        <div class="atlas-auth-orbit"></div>
        <div class="atlas-auth-rosette">
            <svg viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="1">
                <path d="M50 3 60 25 78 12 75 35 97 50 75 60 88 78 65 75 50 97 40 75 22 88 25 65 3 50 25 40 12 22 35 25Z"/>
                <path d="M50 12 61 39 88 50 61 61 50 88 39 61 12 50 39 39Z M50 25 75 50 50 75 25 50Z"/>
                <circle cx="50" cy="50" r="9"/>
            </svg>
        </div>
    </div>
    <div class="atlas-auth-intro">
        <div class="atlas-auth-eyebrow"><span></span> {{ __('UrbanCare Maroc') }} <i>/</i> {{ __('Espace citoyen') }}</div>
        @if ($mode === 'register')
            <p class="atlas-auth-title">{{ __('Ensemble,') }}<br><em>{{ __('pour nos villes.') }}</em></p>
            <p class="atlas-auth-lead">{{ __('Créez votre compte citoyen pour signaler les problèmes urbains et suivre leur traitement.') }}</p>
        @elseif ($mode === 'recovery')
            <p class="atlas-auth-title">{{ __('Retrouver') }}<br><em>{{ __('votre espace.') }}</em></p>
            <p class="atlas-auth-lead">{{ __('Retrouvez votre accès à UrbanCare et continuez à suivre vos signalements.') }}</p>
        @else
            <p class="atlas-auth-title">{{ __('Votre espace') }}<br><em>{{ __('urbain.') }}</em></p>
            <p class="atlas-auth-lead">{{ __('Connectez-vous pour retrouver votre espace UrbanCare et suivre vos signalements.') }}</p>
        @endif
        <span class="atlas-auth-line"></span>
    </div>
    <div class="atlas-auth-panel">
        <div class="atlas-auth-seal" aria-hidden="true">✧</div>
        <div class="atlas-auth-step">{{ $mode === 'register' ? __('Inscription') : ($mode === 'recovery' ? __('Mot de passe') : __('Connexion')) }}</div>
        {{ $slot }}
    </div>
</div>
