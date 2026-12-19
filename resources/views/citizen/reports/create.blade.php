@extends('layouts.workspace')

@section('title', __('Nouveau signalement | UrbanCare'))
@section('page_title', __('Déclarer un problème urbain'))
@section('page_subtitle', __('Décrivez l’anomalie, joignez des photographies et localisez le point exact sur la carte du Maroc'))

@push('styles')
    @vite(['resources/css/citizen-report-design.css'])
@endpush

@section('content')
<div class="report-studio">
<form method="POST" action="{{ route('citizen.reports.store') }}" enctype="multipart/form-data" data-loading-submit data-report-form>
        @csrf
        <ol class="report-steps" aria-label="{{ __('Étapes du signalement') }}" hidden data-report-steps>
            <li data-step-indicator><span>1</span> {{ __('Décrire') }}</li>
            <li data-step-indicator><span>2</span> {{ __('Localiser') }}</li>
            <li data-step-indicator><span>3</span> {{ __('Ajouter une photo') }}</li>
        </ol>

        <div class="report-workspace">
            <div class="report-fields">
                <section data-report-step>
                    <h3>{{ __('Quel est le problème ?') }}</h3>
                    <p class="report-help">{{ __('Sélectionnez une catégorie pour commencer.') }}</p>
                    <fieldset class="form-group report-categories">
                        <legend class="form-label">{{ __('Catégorie') }} <span class="required-mark">*</span></legend>
                        <div class="report-category-list">
                            @foreach ($categories as $category)
                                @php
                                    $categoryName = mb_strtolower($category->name);
                                    $categoryIcon = match (true) {
                                        str_contains($categoryName, 'voirie') || str_contains($categoryName, 'poule') => 'road',
                                        str_contains($categoryName, 'éclairage') => 'light',
                                        str_contains($categoryName, 'propreté') || str_contains($categoryName, 'déchet') => 'trash',
                                        str_contains($categoryName, 'eau') || str_contains($categoryName, 'assainissement') => 'water',
                                        str_contains($categoryName, 'vert') || str_contains($categoryName, 'arbre') => 'tree',
                                        str_contains($categoryName, 'trottoir') || str_contains($categoryName, 'mobilier') => 'city',
                                        str_contains($categoryName, 'signalisation') => 'sign',
                                        default => 'pin',
                                    };
                                @endphp
                                <label class="report-category" data-category-icon="{{ $categoryIcon }}">
                                    <input type="radio" name="category_id" aria-label="{{ \App\Support\CatalogText::label($category->name) }}" value="{{ $category->id }}" @checked(old('category_id') == $category->id) required>
                                    <span class="category-choice" title="{{ \App\Support\CatalogText::label($category->name) }}">
                                        <x-icon :name="$categoryIcon" size="18" />
                                        <span class="category-full">{{ \App\Support\CatalogText::label($category->name) }}</span>
                                        <span class="category-short" aria-hidden="true">{{ match ($categoryIcon) {
                                            'road' => __('Voirie'),
                                            'light' => __('Éclairage'),
                                            'trash' => __('Propreté'),
                                            'water' => __('Eau'),
                                            'tree' => __('Espaces verts'),
                                            'city' => __('Trottoirs'),
                                            'sign' => __('Signalisation'),
                                            default => $category->name,
                                        } }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('category_id') <span class="field-error">{{ $message }}</span> @enderror
                    </fieldset>

                    <div class="form-group">
                        <label class="form-label" for="title">{{ __('Titre du problème') }} <span class="required-mark">*</span></label>
                        <input type="text" id="title" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" placeholder="{{ __('Ex : Nid-de-poule devant l’école') }}" required>
                        @error('title') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="description">{{ __('Description') }} <span class="required-mark">*</span></label>
                        <textarea id="description" name="description" class="form-control @error('description') is-invalid @enderror" placeholder="{{ __('Décrivez brièvement ce que vous avez constaté…') }}" required>{{ old('description') }}</textarea>
                        @error('description') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <fieldset class="form-group report-urgency">
                        <legend class="form-label">{{ __('Urgence estimée') }}</legend>
                        <div class="urgency-options">
                            @foreach ($priorities as $priority)
                                @php
                                    $priorityIcon = match ($priority->value) {
                                        'low' => 'priority-low',
                                        'normal' => 'priority-normal',
                                        'high' => 'priority-high',
                                        'urgent' => 'priority-urgent',
                                        default => 'pin',
                                    };
                                @endphp
                                <label class="urgency-option" data-priority="{{ $priority->value }}">
                                    <input type="radio" name="priority" value="{{ $priority->value }}" @checked(old('priority', 'normal') === $priority->value)>
                                    <span class="urgency-option-content">
                                        <span class="urgency-icon"><x-icon :name="$priorityIcon" size="21" /></span>
                                        <span>{{ __($priority->label()) }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('priority') <span class="field-error">{{ $message }}</span> @enderror
                    </fieldset>
                </section>

                <section data-report-step>
                    <h3>{{ __('Où se trouve le problème ?') }}</h3>
                    <p class="report-help">{{ __('Choisissez le quartier et placez un repère sur la carte.') }}</p>
                    <div class="form-group">
                        <label class="form-label" for="city_select">{{ __('Ville (Maroc)') }} <span class="required-mark">*</span></label>
                        <select id="city_select" class="form-select" data-city-select data-neighborhood-target="#neighborhood_id" required>
                            <option value="">{{ __('Choisir une ville') }}</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}" data-lat="{{ $city->latitude }}" data-lng="{{ $city->longitude }}" @selected(old('city_id') == $city->id)>{{ $city->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="neighborhood_id">{{ __('Quartier') }} <span class="required-mark">*</span></label>
                        <select id="neighborhood_id" name="neighborhood_id" class="form-select @error('neighborhood_id') is-invalid @enderror" data-empty-label="{{ __('Choisir un quartier') }}" required>
                            <option value="">{{ __('Choisir un quartier') }}</option>
                            @foreach ($neighborhoods as $neighborhood)
                                <option value="{{ $neighborhood->id }}" data-lat="{{ $neighborhood->latitude }}" data-lng="{{ $neighborhood->longitude }}" @selected(old('neighborhood_id') == $neighborhood->id)>{{ $neighborhood->full_label }}</option>
                            @endforeach
                        </select>
                        @error('neighborhood_id') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="address">{{ __('Adresse précise / Repère') }} <span class="required-mark">*</span></label>
                        <input type="text" id="address" name="address" value="{{ old('address') }}" class="form-control @error('address') is-invalid @enderror" placeholder="{{ __('Saisissez une adresse ou cliquez sur la carte') }}" required>
                        @error('address') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                </section>

                <section data-report-step>
                    <h3>{{ __('Ajouter une photo') }}</h3>
                    <p class="report-help">{{ __('Une photo peut aider à comprendre le problème.') }}</p>
                    <div class="form-group">
                        <label class="form-label" for="images">Photographies (JPG, PNG, WEBP — max {{ \App\Models\SystemSetting::getValue('max_upload_mb', 5) }} Mo/fichier)</label>
                        <div class="upload-dropzone">
                            <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-image-preview="initial-preview-box">
                            <div class="form-hint">{{ __('Vous pouvez joindre jusqu’à') }} {{ \App\Models\SystemSetting::getValue('max_images_per_report', 5) }} {{ __('photos du problème constaté.') }}</div>
                            <div id="initial-preview-box" class="upload-preview-list" aria-live="polite"></div>
                        </div>
                        @error('images') <span class="field-error">{{ $message }}</span> @enderror
                        @error('images.*') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <p class="form-hint">{{ __('Le titre, la description et l’emplacement pourront être publiés après validation. Évitez les coordonnées personnelles et les photos montrant des visages ou plaques d’immatriculation.') }}</p>
                </section>

                <div class="report-actions">
                    <button type="button" class="btn btn-outline" data-report-back hidden>{{ __('← Retour') }}</button>
                    <button type="button" class="btn btn-primary" data-report-next hidden>{{ __('Continuer →') }}</button>
                    <button type="submit" class="btn btn-primary" data-report-submit>{{ __('Envoyer mon signalement') }}</button>
                </div>
            </div>
            <div class="report-map">
                <x-map-picker />
            </div>
        </div>
    </form>
</div>
@endsection