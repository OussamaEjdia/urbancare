@extends('layouts.workspace')

@section('title', ($user->exists ? __('Modifier un utilisateur') : __('Créer un utilisateur')) . ' | Admin UrbanCare')
@section('page_title', $user->exists ? __('Modifier :name', ['name' => $user->name]) : __('Créer un compte utilisateur'))

@section('topbar_actions')
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline btn-sm">{{ __('← Retour') }}</a>
@endsection

@section('content')
<div class="card" style="max-width:760px;">
    <div class="card-body">
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" data-loading-submit>
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="name">{{ __('Nom complet') }} <span class="required-mark">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">{{ __('Adresse e-mail') }} <span class="required-mark">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="role">{{ __('Rôle') }} <span class="required-mark">*</span></label>
                    <select id="role" name="role" class="form-select" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="department_id">{{ __('Service municipal (pour agents)') }}</label>
                    <select id="department_id" name="department_id" class="form-select">
                        <option value="">{{ __('Aucun service') }}</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(old('department_id', $user->department_id) == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">{{ __('Téléphone') }}</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="city_id">{{ __('Ville') }}</label>
                    <select id="city_id" name="city_id" class="form-select">
                        <option value="">{{ __('Non précisée') }}</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" @selected(old('city_id', $user->city_id) == $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group form-group-full">
                    <label class="form-label" for="address">{{ __('Adresse') }}</label>
                    <input type="text" id="address" name="address" value="{{ old('address', $user->address) }}" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">
                        {{ __('Mot de passe') }} @if (! $user->exists) <span class="required-mark">*</span> @endif
                    </label>
                    <input type="password" id="password" name="password" class="form-control" {{ $user->exists ? '' : 'required' }}>
                    @if ($user->exists)
                        <span class="form-hint">{{ __('Laisser vide pour conserver le mot de passe actuel.') }}</span>
                    @endif
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="password_confirmation">{{ __('Confirmer le mot de passe') }}</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" {{ $user->exists ? '' : 'required' }}>
                </div>

                <div class="form-group form-group-full">
                    <label class="checkbox-row">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                        <span>{{ __('Compte actif') }}</span>
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">{{ $user->exists ? __('Mettre à jour') : __('Créer le compte') }}</button>
        </form>
    </div>
</div>
@endsection
