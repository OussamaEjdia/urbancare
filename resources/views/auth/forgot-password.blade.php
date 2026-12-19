@extends('layouts.public')

@section('title', __('Mot de passe oublié | UrbanCare'))

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <h1 style="font-size:1.45rem;margin-bottom:0.35rem;">{{ __('Réinitialiser votre mot de passe') }}</h1>
        <p style="color:var(--uc-text-muted);font-size:0.9rem;margin-bottom:1.4rem;">
            {{ __('Saisissez votre adresse e-mail afin de recevoir un lien sécurisé de réinitialisation.') }}
        </p>

        <form method="POST" action="{{ route('password.email') }}" data-loading-submit>
            @csrf

            <div class="form-group">
                <label class="form-label" for="email">{{ __('Adresse e-mail') }} <span class="required-mark">*</span></label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">{{ __('Envoyer le lien de réinitialisation') }}</button>
        </form>

        <p style="text-align:center;margin-top:1.25rem;margin-bottom:0;font-size:0.88rem;">
            <a href="{{ route('login') }}">{{ __('← Retour à la connexion') }}</a>
        </p>
    </div>
</div>
@endsection
