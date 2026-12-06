@extends('layouts.public')

@section('title', 'Inscription citoyenne | UrbanCare Maroc')

@section('content')
@if (! $registrationEnabled)
<div class="auth-wrapper">
    <div class="auth-card" role="status">
        <span class="home-cta-eyebrow">Inscription indisponible</span>
        <h1>Les nouvelles inscriptions sont temporairement fermées.</h1>
        <p class="auth-description">Vous pouvez vous connecter avec un compte existant ou revenir plus tard.</p>
        <div class="auth-actions">
            <a href="{{ route('login') }}" class="btn btn-primary">Se connecter</a>
            <a href="{{ route('home') }}" class="btn btn-outline">Retour à l’accueil</a>
        </div>
    </div>
</div>
@else
<div class="auth-wrapper">
    <div class="auth-card auth-card-wide">
        <h1 style="font-size:1.5rem;margin-bottom:0.35rem;">Créer un compte déclarant</h1>
        <p style="color:var(--uc-text-muted);font-size:0.9rem;margin-bottom:1.5rem;">
            Signalez les incidents dans votre ville et recevez les notifications d’avancement et de résolution.
        </p>

        <form method="POST" action="{{ route('register') }}" data-loading-submit>
            @csrf

            <div class="form-grid">
                <div class="form-group form-group-full">
                    <label class="form-label" for="name">Nom complet <span class="required-mark">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Adresse e-mail <span class="required-mark">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Téléphone</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" class="form-control" placeholder="+212 6...">
                    @error('phone') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="city_id">Ville de résidence</label>
                    <select id="city_id" name="city_id" class="form-select">
                        <option value="">Sélectionner une ville</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="address">Adresse</label>
                    <input type="text" id="address" name="address" value="{{ old('address') }}" class="form-control" placeholder="Quartier, avenue...">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Mot de passe <span class="required-mark">*</span></label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    <span class="form-hint">Minimum 8 caractères avec lettres et chiffres.</span>
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Confirmer le mot de passe <span class="required-mark">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Créer mon compte citoyen</button>
        </form>

        <p style="text-align:center;margin-top:1.25rem;margin-bottom:0;font-size:0.88rem;color:var(--uc-text-muted);">
            Vous avez déjà un compte ?
            <a href="{{ route('login') }}">Se connecter</a>
        </p>
    </div>
</div>
@endif
@endsection
