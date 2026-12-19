@extends('layouts.workspace')

@section('title', __('Exports CSV & PDF | Admin UrbanCare'))
@section('page_title', __('Exportation des signalements'))
@section('page_subtitle', __('Téléchargez les rapports filtrés au format CSV (Excel) ou PDF officiel'))

@section('content')
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-header">
        <h2 class="card-title">{{ __('Critères d’exportation') }}</h2>
        <span class="badge badge-validated">{{ $previewCount }} {{ __('dossier(s) correspondant(s)') }}</span>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.exports.index') }}" class="filter-bar" style="margin-bottom:1.25rem;">
            <div>
                <label class="form-label" for="status">{{ __('Statut') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('Tous') }}</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="category_id">{{ __('Catégorie') }}</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">{{ __('Toutes') }}</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(($filters['category_id'] ?? '') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="city_id">{{ __('Ville') }}</label>
                <select id="city_id" name="city_id" class="form-select">
                    <option value="">{{ __('Toutes') }}</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city->id }}" @selected(($filters['city_id'] ?? '') == $city->id)>{{ $city->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="department_id">{{ __('Service') }}</label>
                <select id="department_id" name="department_id" class="form-select">
                    <option value="">{{ __('Tous') }}</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(($filters['department_id'] ?? '') == $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="date_from">{{ __('Du') }}</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
            </div>
            <div>
                <label class="form-label" for="date_to">{{ __('Au') }}</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
            </div>
            <button type="submit" class="btn btn-outline btn-sm">{{ __('Aperçu du filtre') }}</button>
        </form>

        <div style="display:flex;gap:1rem;flex-wrap:wrap;">
            <a href="{{ route('admin.exports.csv', $filters) }}" class="btn btn-primary">
                {{ __('Télécharger en CSV (UTF-8 Excel)') }}
            </a>
            <a href="{{ route('admin.exports.pdf', $filters) }}" class="btn btn-navy">
                {{ __('Télécharger le rapport PDF') }}
            </a>
        </div>
    </div>
</div>
@endsection
