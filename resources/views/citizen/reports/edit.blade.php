@extends('layouts.workspace')

@section('title', __('Modifier #:reference | UrbanCare', ['reference' => $report->reference]))
@section('page_title', __('Modifier le signalement #:reference', ['reference' => $report->reference]))
@section('page_subtitle', __('Modification autorisée tant que le dossier est au statut « Reçu »'))

@section('content')
<form method="POST" action="{{ route('citizen.reports.update', $report) }}" enctype="multipart/form-data" data-loading-submit>
    @csrf
    @method('PUT')

    <div class="create-report-grid">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">{{ __('Détails modifiables') }}</h2>
                <a href="{{ route('citizen.reports.show', $report) }}" class="btn btn-outline btn-sm">{{ __('Retour') }}</a>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" for="title">{{ __('Titre') }} <span class="required-mark">*</span></label>
                    <input type="text" id="title" name="title" value="{{ old('title', $report->title) }}" class="form-control" required>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="category_id">{{ __('Catégorie') }} <span class="required-mark">*</span></label>
                        <select id="category_id" name="category_id" class="form-select" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $report->category_id) == $category->id)>{{ \App\Support\CatalogText::label($category->name) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="priority">{{ __('Urgence') }}</label>
                        <select id="priority" name="priority" class="form-select">
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected(old('priority', $report->priority->value) === $priority->value)>{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="city_select">{{ __('Ville') }}</label>
                        <select id="city_select" class="form-select" data-city-select data-neighborhood-target="#neighborhood_id">
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}" data-lat="{{ $city->latitude }}" data-lng="{{ $city->longitude }}" @selected($report->neighborhood?->city_id == $city->id)>
                                    {{ $city->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="neighborhood_id">{{ __('Quartier') }} <span class="required-mark">*</span></label>
                        <select id="neighborhood_id" name="neighborhood_id" class="form-select" required>
                            @foreach ($neighborhoods as $neighborhood)
                                <option value="{{ $neighborhood->id }}" data-lat="{{ $neighborhood->latitude }}" data-lng="{{ $neighborhood->longitude }}" @selected(old('neighborhood_id', $report->neighborhood_id) == $neighborhood->id)>
                                    {{ $neighborhood->full_label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="address">{{ __('Adresse') }} <span class="required-mark">*</span></label>
                    <input type="text" id="address" name="address" value="{{ old('address', $report->address) }}" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">{{ __('Description') }} <span class="required-mark">*</span></label>
                    <textarea id="description" name="description" class="form-control" required>{{ old('description', $report->description) }}</textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="images">{{ __('Ajouter de nouvelles photographies') }}</label>
                    <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="form-control" data-image-preview="edit-preview-box">
                    <div id="edit-preview-box" class="upload-preview-list" aria-live="polite"></div>
                    @error('images') <span class="field-error">{{ $message }}</span> @enderror
                    @error('images.*') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <button type="submit" class="btn btn-primary">{{ __('Enregistrer les modifications') }}</button>
            </div>
        </div>

        <x-map-picker :latitude="$report->latitude" :longitude="$report->longitude" />
    </div>
</form>
@endsection
