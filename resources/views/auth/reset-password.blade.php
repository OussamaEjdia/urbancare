@extends('layouts.public')

@section('title', __('Nouveau mot de passe | UrbanCare'))

@section('content')
<x-auth-frame mode="recovery">
    <div class="auth-card">
        <h1>{{ __('Choisir un nouveau mot de passe') }}</h1>
        <p>
            {{ __('Définissez un nouveau mot de passe robuste pour votre compte UrbanCare.') }}
        </p>

        <form method="POST" action="{{ route('password.update') }}" data-loading-submit>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group">
                <label class="form-label" for="email">{{ __('Adresse e-mail') }}</label>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}" class="form-control" required>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">{{ __('Nouveau mot de passe') }}</label>
                <input type="password" id="password" name="password" class="form-control" required>
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">{{ __('Confirmer le mot de passe') }}</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">{{ __('Enregistrer le mot de passe') }}</button>
        </form>
    </div>
</x-auth-frame>
@endsection
