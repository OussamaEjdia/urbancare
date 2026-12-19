@extends('layouts.workspace')

@section('title', 'Villes & Quartiers du Maroc | Admin UrbanCare')
@section('page_title', 'Villes et quartiers du Maroc')
@section('page_subtitle', 'Gérez les collectivités territoriales et leurs quartiers géolocalisés')

@section('content')
@php
    $selectedCity = $selectedCityId > 0 ? $cities->firstWhere('id', $selectedCityId) : null;
    $locationFormHasErrors = $errors->any();
@endphp

<div class="admin-locations-page">
    <header class="locations-page-heading">
        <h2>Gestion des villes et quartiers</h2>
        <p>Choisissez une ville pour voir ses quartiers, ou ajoutez un territoire.</p>
    </header>

    <div class="locations-create-actions" aria-label="Ajouter une ville ou un quartier">
        <details class="locations-create-item" @if ($locationFormHasErrors) open @endif>
            <summary class="btn btn-primary">Ajouter une ville</summary>
            <div class="locations-create-panel">
                <form method="POST" action="{{ route('admin.locations.cities.store') }}" data-loading-submit>
                    @csrf
                    <div class="locations-form-grid">
                        <div class="form-group">
                            <label class="form-label" for="city_name">Nom de la ville <span class="required-mark">*</span></label>
                            <input type="text" id="city_name" name="name" class="form-control" required placeholder="Ex : Tétouan">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="city_region">Région</label>
                            <input type="text" id="city_region" name="region" class="form-control" placeholder="Ex : Tanger-Tétouan-Al Hoceïma">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="city_lat">Latitude <span class="required-mark">*</span></label>
                            <input type="number" step="0.0000001" id="city_lat" name="latitude" class="form-control" required placeholder="35.57845">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="city_lng">Longitude <span class="required-mark">*</span></label>
                            <input type="number" step="0.0000001" id="city_lng" name="longitude" class="form-control" required placeholder="-5.36837">
                        </div>
                    </div>
                    <div class="locations-form-actions">
                        <button type="submit" class="btn btn-primary">Ajouter la ville</button>
                    </div>
                </form>
            </div>
        </details>

        <details class="locations-create-item" @if ($locationFormHasErrors) open @endif>
            <summary class="btn btn-outline">Ajouter un quartier</summary>
            <div class="locations-create-panel">
                <form method="POST" action="{{ route('admin.locations.neighborhoods.store') }}" data-loading-submit>
                    @csrf
                    <div class="locations-form-grid">
                        <div class="form-group">
                            <label class="form-label" for="n_city_id">Ville <span class="required-mark">*</span></label>
                            <select id="n_city_id" name="city_id" class="form-select" required>
                                <option value="" disabled @selected(!old('city_id', $selectedCityId ?: null))>Choisir une ville</option>
                                @foreach ($cities as $city)
                                    <option value="{{ $city->id }}" @selected((string) old('city_id', $selectedCityId ?: '') === (string) $city->id)>{{ $city->name }}</option>
                                @endforeach
                            </select>
                            @if ($cities->isEmpty())
                                <small class="form-hint">Ajoutez d’abord une ville pour pouvoir créer un quartier.</small>
                            @endif
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="n_name">Nom du quartier <span class="required-mark">*</span></label>
                            <input type="text" id="n_name" name="name" class="form-control" required placeholder="Ex : Hay Salam">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="n_postal">Code postal</label>
                            <input type="text" id="n_postal" name="postal_code" class="form-control" placeholder="Ex : 90000">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="n_lat">Latitude (optionnel)</label>
                            <input type="number" step="0.0000001" id="n_lat" name="latitude" class="form-control" placeholder="35.57845">
                        </div>
                    </div>
                    <div class="locations-form-actions">
                        <button type="submit" class="btn btn-primary" @disabled($cities->isEmpty())>Ajouter le quartier</button>
                    </div>
                </form>
            </div>
        </details>
    </div>

    <section class="locations-list-section" aria-labelledby="locations-cities-title">
        <div class="locations-list-heading">
            <h2 id="locations-cities-title">Villes <span class="locations-list-count">{{ $cities->count() }}</span></h2>
        </div>
        <div class="locations-table-wrap">
            <table class="uc-table locations-table">
                <thead>
                    <tr>
                        <th>Ville & Région</th>
                        <th>Quartiers</th>
                        <th>Dossiers</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cities as $city)
                        <tr>
                            <td data-label="Ville & région">
                                <div class="location-city-name">
                                    <a
                                        href="{{ route('admin.locations.index', ['city_id' => $city->id]) }}"
                                        aria-label="Afficher les quartiers de {{ $city->name }}"
                                        title="Afficher les quartiers de {{ $city->name }}"
                                        @if ($selectedCityId === $city->id) aria-current="page" @endif
                                    >{{ $city->name }}</a>
                                    <span>{{ $city->region ?: 'Région non renseignée' }}</span>
                                </div>
                            </td>
                            <td class="location-count" data-label="Quartiers">{{ $city->neighborhoods_count }}</td>
                            <td class="location-count" data-label="Dossiers">{{ $city->reports_count }}</td>
                            <td data-label="Statut">
                                <div class="location-status-control">
                                    <span class="location-status-pill {{ $city->is_active ? 'is-active' : 'is-inactive' }}">{{ $city->is_active ? 'Active' : 'Inactive' }}</span>
                                    <form method="POST" action="{{ route('admin.locations.cities.update', $city) }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $city->name }}">
                                        <input type="hidden" name="region" value="{{ $city->region }}">
                                        <input type="hidden" name="latitude" value="{{ $city->latitude }}">
                                        <input type="hidden" name="longitude" value="{{ $city->longitude }}">
                                        <input type="hidden" name="is_active" value="{{ $city->is_active ? '0' : '1' }}">
                                        <button type="submit" class="location-status-action" title="{{ $city->is_active ? 'Désactiver la ville' : 'Activer la ville' }} {{ $city->name }}">
                                            {{ $city->is_active ? 'Désactiver' : 'Activer' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="locations-empty-state">Aucune ville enregistrée.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="locations-list-section" aria-labelledby="locations-neighborhoods-title">
        <div class="locations-list-heading">
            <h2 id="locations-neighborhoods-title">
                Quartiers
                @if ($selectedCity)
                    <span class="locations-filtered-city">— {{ $selectedCity->name }}</span>
                @endif
                <span class="locations-list-count">{{ $neighborhoods->total() }}</span>
            </h2>
            @if ($selectedCityId > 0)
                <a href="{{ route('admin.locations.index') }}" class="btn btn-outline btn-sm">Toutes les villes</a>
            @endif
        </div>
        <div class="locations-table-wrap">
            <table class="uc-table locations-table">
                <thead>
                    <tr>
                        <th>Quartier</th>
                        <th>Ville</th>
                        <th>Signalements</th>
                        <th>État</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($neighborhoods as $neighborhood)
                        <tr>
                            <td data-label="Quartier">
                                <div class="location-neighborhood-name">
                                    <strong>{{ $neighborhood->name }}</strong>
                                    @if ($neighborhood->postal_code)
                                        <span>CP {{ $neighborhood->postal_code }}</span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Ville">{{ $neighborhood->city?->name ?? '—' }}</td>
                            <td class="location-count" data-label="Signalements">{{ $neighborhood->reports_count }}</td>
                            <td data-label="État">
                                <div class="location-status-control">
                                    <span class="location-status-pill {{ $neighborhood->is_active ? 'is-active' : 'is-inactive' }}">{{ $neighborhood->is_active ? 'Actif' : 'Inactif' }}</span>
                                    <form method="POST" action="{{ route('admin.locations.neighborhoods.update', $neighborhood) }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $neighborhood->name }}">
                                        <input type="hidden" name="postal_code" value="{{ $neighborhood->postal_code }}">
                                        <input type="hidden" name="is_active" value="{{ $neighborhood->is_active ? '0' : '1' }}">
                                        <button type="submit" class="location-status-action" title="{{ $neighborhood->is_active ? 'Désactiver le quartier' : 'Activer le quartier' }} {{ $neighborhood->name }}">
                                            {{ $neighborhood->is_active ? 'Désactiver' : 'Activer' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="locations-empty-state">
                                {{ $selectedCity ? 'Aucun quartier enregistré pour cette ville.' : 'Aucun quartier enregistré.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $neighborhoods->links() }}
    </section>
</div>
@endsection
