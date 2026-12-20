@extends('layouts.public')

@section('title', __('Connexion | UrbanCare Maroc'))

@section('content')
<x-auth-frame mode="login">
    <div class="auth-card">
        <h1>{{ __('Connexion à UrbanCare') }}</h1>
        <p>
            {{ __('Accédez à votre espace citoyen, agent municipal ou administrateur.') }}
        </p>

        <form method="POST" action="{{ route('login') }}" data-loading-submit>
            @csrf

            <div class="form-group">
                <label class="form-label" for="email">{{ __('Adresse e-mail ou nom d’utilisateur') }} <span class="required-mark">*</span></label>
                <input
                    type="text"
                    id="email"
                    name="email"
                    autocomplete="username"
                    autocapitalize="none"
                    value="{{ old('email') }}"
                    class="form-control @error('email') is-invalid @enderror"
                    required
                >
                @error('email')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <label class="form-label" for="password">{{ __('Mot de passe') }} <span class="required-mark">*</span></label>
                    <a href="{{ route('password.request') }}" style="font-size:0.82rem;">{{ __('Mot de passe oublié ?') }}</a>
                </div>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    class="form-control @error('password') is-invalid @enderror"
                    required
                >
                @error('password')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>{{ __('Rester connecté sur cet appareil') }}</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">{{ __('Se connecter') }}</button>
        </form>

        <p style="text-align:center;margin-top:1.25rem;margin-bottom:0;font-size:0.88rem;color:var(--uc-text-muted);">
            {{ __('Pas encore de compte citoyen ?') }}
            <a href="{{ route('register') }}" class="auth-switch-link" data-auth-switch>{{ __('Créer un compte') }}</a>
        </p>
    </div>
</x-auth-frame>
@endsection
