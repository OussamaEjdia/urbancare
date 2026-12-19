@extends('layouts.workspace')

@section('title', 'Mon profil | UrbanCare')
@section('page_title', 'Paramètres du profil')
@section('page_subtitle', 'Mettez à jour vos coordonnées et la sécurité de votre compte')

@section('content')
<div class="form-grid" style="align-items:start;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Informations personnelles</h2>
            <span class="badge badge-neutral">{{ $user->role->label() }}</span>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('profile.update') }}" data-loading-submit>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label" for="name">Nom complet <span class="required-mark">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Adresse e-mail <span class="required-mark">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Téléphone</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="city_id">Ville</label>
                    <select id="city_id" name="city_id" class="form-select">
                        <option value="">Sélectionner une ville</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected(old('city_id', $user->city_id) == $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="address">Adresse</label>
                    <input type="text" id="address" name="address" value="{{ old('address', $user->address) }}" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="locale">Langue de l’interface</label>
                    <select id="locale" name="locale" class="form-select">
                        <option value="fr" @selected(old('locale', $user->locale) === 'fr')>Français (par défaut)</option>
                        <option value="ar" @selected(old('locale', $user->locale) === 'ar')>العربية (RTL — aperçu architectural)</option>
                    </select>
                </div>

                @if ($user->department)
                    <div class="form-group">
                        <label class="form-label">Service municipal rattaché</label>
                        <input type="text" class="form-control" value="{{ $user->department->name }}" disabled>
                    </div>
                @endif

                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Sécurité du mot de passe</h2>
        </div>
        <div class="card-body">
            @if ($user->password_change_required)
                <p role="status" class="form-hint">Choisissez un nouveau mot de passe pour accéder à votre espace.</p>
            @endif
            <form method="POST" action="{{ route('profile.password') }}" data-loading-submit>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label" for="current_password">Mot de passe actuel <span class="required-mark">*</span></label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" class="form-control" required>
                    @error('current_password') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Nouveau mot de passe <span class="required-mark">*</span></label>
                    <input type="password" id="password" name="password" autocomplete="new-password" class="form-control" required>
                    <span class="form-hint">Minimum 8 caractères avec lettres et chiffres.</span>
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="password_confirmation">Confirmer le nouveau mot de passe <span class="required-mark">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-navy">Mettre à jour le mot de passe</button>
            </form>
        </div>
    </div>
</div>
@endsection
