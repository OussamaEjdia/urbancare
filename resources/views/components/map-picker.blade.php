@props([
    'latitude' => null,
    'longitude' => null,
    'addressInputId' => 'address',
])

<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ __('Localisation sur la carte du Maroc') }} <span class="required-mark" style="color:var(--uc-red);">*</span></h3>
        <span class="coords-pill" data-picker-coords>
            @if ($latitude && $longitude)
                {{ number_format((float) $latitude, 5) }}, {{ number_format((float) $longitude, 5) }}
            @else
                {{ __('Cliquez sur la carte') }}
            @endif
        </span>
    </div>

    <div class="card-body">
        <div class="map-toolbar">
            <input
                type="text"
                class="form-control"
                data-map-search-input
                aria-label="{{ __('Rechercher une adresse au Maroc') }}"
                placeholder="{{ __('Rechercher une ville, un quartier ou une rue au Maroc (ex : Agdal Rabat)...') }}"
            >
            <button type="button" class="btn btn-navy btn-sm" data-map-search-btn>{{ __('Rechercher') }}</button>
            <button type="button" class="btn btn-outline btn-sm" data-geolocate-btn>{{ __('Ma position GPS') }}</button>
        </div>

        <div data-map-search-results class="search-results-dropdown" style="margin-bottom:0.75rem;"></div>

        <div
            class="uc-map-box"
            data-urbancare-map="picker"
            data-lat-input="latitude"
            data-lng-input="longitude"
            data-address-input="{{ $addressInputId }}"
            role="region"
            aria-label="{{ __('Choisir l’emplacement du signalement sur la carte') }}"
        ></div>

        <div class="map-feedback" data-picker-feedback role="status" aria-live="polite">
            {{ __('Cliquez sur la carte OpenStreetMap du Maroc ou déplacez le marqueur pour fixer les coordonnées GPS exactes.') }}
        </div>

        <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude', $latitude) }}">
        <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude', $longitude) }}">

        @error('latitude')
            <span class="field-error">{{ $message }}</span>
        @enderror
        @error('longitude')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>
</div>

@pushOnce('scripts')
    @vite(['resources/js/maps.js'])
@endPushOnce
