@extends('layouts.workspace')

@section('title', __('Nouveau signalement | UrbanCare'))
@section('page_title', __('Déclarer un problème urbain'))
@section('page_subtitle', __('Décrivez l’anomalie, joignez des photographies et localisez le point exact sur la carte du Maroc'))

@section('content')
<form method="POST" action="{{ route('citizen.reports.store') }}" enctype="multipart/form-data" data-loading-submit>
    @csrf

    <div class="create-report-grid">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ __('Informations du signalement') }}</h2>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" for="title">{{ __('Titre du problème') }} <span class="required-mark">*</span></label>
                    <input type="text" id="title" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" placeholder="{{ __('Ex : Nid-de-poule dangereux devant l’école') }}" required>
                    @error('title') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="category_id">{{ __('Catégorie') }} <span class="required-mark">*</span></label>
                        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            <option value="">{{ __('Choisir une catégorie') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ \App\Support\CatalogText::label($category->name) }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="priority">{{ __('Urgence estimée') }}</label>
                        <select id="priority" name="priority" class="form-select">
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected(old('priority', 'normal') === $priority->value)>{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="city_select">{{ __('Ville (Maroc)') }} <span class="required-mark">*</span></label>
                        <select id="city_select" class="form-select" data-city-select data-neighborhood-target="#neighborhood_id">
                            <option value="">{{ __('Choisir une ville') }}</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}" data-lat="{{ $city->latitude }}" data-lng="{{ $city->longitude }}" @selected(old('city_id') == $city->id)>
                                    {{ $city->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="neighborhood_id">{{ __('Quartier') }} <span class="required-mark">*</span></label>
                        <select id="neighborhood_id" name="neighborhood_id" class="form-select @error('neighborhood_id') is-invalid @enderror" data-empty-label="{{ __('Choisir un quartier') }}" required>
                            <option value="">{{ __('Choisir un quartier') }}</option>
                            @foreach ($neighborhoods as $neighborhood)
                                <option value="{{ $neighborhood->id }}" data-lat="{{ $neighborhood->latitude }}" data-lng="{{ $neighborhood->longitude }}" @selected(old('neighborhood_id') == $neighborhood->id)>
                                    {{ $neighborhood->full_label }}
                                </option>
                            @endforeach
                        </select>
                        @error('neighborhood_id') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="address">{{ __('Adresse précise / Repère') }} <span class="required-mark">*</span></label>
                    <input type="text" id="address" name="address" value="{{ old('address') }}" class="form-control @error('address') is-invalid @enderror" placeholder="{{ __('Remplie automatiquement lors du clic sur la carte ou saisie manuelle') }}" required>
                    @error('address') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">{{ __('Description détaillée') }} <span class="required-mark">*</span></label>
                    <textarea id="description" name="description" class="form-control @error('description') is-invalid @enderror" placeholder="{{ __('Décrivez la nature du problème, l’ampleur et les risques éventuels...') }}" required>{{ old('description') }}</textarea>
                    @error('description') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <p class="form-hint">{{ __('Le titre, la description et l’emplacement pourront être publiés après validation. Évitez les coordonnées personnelles et les photos montrant des visages ou plaques d’immatriculation.') }}</p>
                    <label class="form-label" for="images">Photographies (JPG, PNG, WEBP — max {{ \App\Models\SystemSetting::getValue('max_upload_mb', 5) }} Mo/fichier)</label>
                    <div class="upload-dropzone">
                        <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-image-preview="initial-preview-box">
                        <div class="form-hint">{{ __('Vous pouvez joindre jusqu’à') }} {{ \App\Models\SystemSetting::getValue('max_images_per_report', 5) }} {{ __('photos du problème constaté.') }}</div>
                        <div id="initial-preview-box" class="upload-preview-list" aria-live="polite"></div>
                    </div>
                    @error('images') <span class="field-error">{{ $message }}</span> @enderror
                    @error('images.*') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">
                    {{ __('Envoyer mon signalement') }}
                </button>
            </div>
        </div>

        <x-map-picker />
    </div>
</form>
@endsection
