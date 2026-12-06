@extends('layouts.workspace')

@section('title', 'Villes & Quartiers du Maroc | Admin UrbanCare')
@section('page_title', 'Villes et quartiers du Maroc')
@section('page_subtitle', 'Gérez les collectivités territoriales et leurs quartiers géolocalisés')

@section('content')
<div class="admin-split-2" style="margin-bottom:1.25rem;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Ajouter une ville marocaine</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.locations.cities.store') }}" data-loading-submit>
                @csrf
                <div class="form-grid">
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
                <button type="submit" class="btn btn-primary btn-sm">Ajouter la ville</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Ajouter un quartier</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.locations.neighborhoods.store') }}" data-loading-submit>
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="n_city_id">Ville <span class="required-mark">*</span></label>
                        <select id="n_city_id" name="city_id" class="form-select" required>
                            @foreach ($cities as $city)
                                <option value="{{ $city->id }}">{{ $city->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="n_name">Nom du quartier <span class="required-mark">*</span></label>
                        <input type="text" id="n_name" name="name" class="form-control" required placeholder="Ex : Hay Salam">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="n_postal">Code postal</label>
                        <input type="text" id="n_postal" name="postal_code" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="n_lat">Latitude (optionnel)</label>
                        <input type="number" step="0.0000001" id="n_lat" name="latitude" class="form-control">
                    </div>
                </div>
                <button type="submit" class="btn btn-navy btn-sm">Ajouter le quartier</button>
            </form>
        </div>
    </div>
</div>

<div class="admin-split-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Villes ({{ $cities->count() }})</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="uc-table">
                    <thead>
                        <tr>
                            <th>Ville & Région</th>
                            <th>Quartiers</th>
                            <th>Dossiers</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cities as $city)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.locations.index', ['city_id' => $city->id]) }}" style="font-weight:700;">{{ $city->name }}</a>
                                    <div style="font-size:0.78rem;color:var(--uc-text-subtle);">{{ $city->region }}</div>
                                </td>
                                <td>{{ $city->neighborhoods_count }}</td>
                                <td>{{ $city->reports_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.locations.cities.update', $city) }}" style="margin:0;">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $city->name }}">
                                        <input type="hidden" name="region" value="{{ $city->region }}">
                                        <input type="hidden" name="latitude" value="{{ $city->latitude }}">
                                        <input type="hidden" name="longitude" value="{{ $city->longitude }}">
                                        <input type="hidden" name="is_active" value="{{ $city->is_active ? '0' : '1' }}">
                                        <button type="submit" class="badge {{ $city->is_active ? 'badge-resolved' : 'badge-rejected' }}" style="border:none;cursor:pointer;">
                                            {{ $city->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Quartiers</h2>
            @if ($selectedCityId > 0)
                <a href="{{ route('admin.locations.index') }}" class="btn btn-outline btn-sm">Tous</a>
            @endif
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="uc-table">
                    <thead>
                        <tr>
                            <th>Quartier</th>
                            <th>Ville</th>
                            <th>Signalements</th>
                            <th>État</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($neighborhoods as $n)
                            <tr>
                                <td>
                                    <strong>{{ $n->name }}</strong>
                                    @if ($n->postal_code)
                                        <div style="font-size:0.76rem;color:var(--uc-text-subtle);">CP {{ $n->postal_code }}</div>
                                    @endif
                                </td>
                                <td>{{ $n->city?->name }}</td>
                                <td>{{ $n->reports_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.locations.neighborhoods.update', $n) }}" style="margin:0;">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $n->name }}">
                                        <input type="hidden" name="postal_code" value="{{ $n->postal_code }}">
                                        <input type="hidden" name="is_active" value="{{ $n->is_active ? '0' : '1' }}">
                                        <button type="submit" class="badge {{ $n->is_active ? 'badge-resolved' : 'badge-rejected' }}" style="border:none;cursor:pointer;">
                                            {{ $n->is_active ? 'Actif' : 'Inactif' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $neighborhoods->links() }}
        </div>
    </div>
</div>
@endsection
