@extends('layouts.public')

@section('title', __('Signalements publics | UrbanCare Maroc'))

@section('content')
<div class="container public-content-page">
    <div class="section-header">
        <div>
            <h1 style="margin-bottom:0.25rem;">{{ __('Signalements publics') }}</h1>
            <p style="color:var(--uc-text-muted);margin:0;">{{ __('Consultez la liste des problèmes urbains déclarés à travers le Maroc.') }}</p>
        </div>
        <a href="{{ route('public.map') }}" class="btn btn-outline">{{ __('Vue carte du Maroc') }}</a>
    </div>

    <form method="GET" action="{{ route('public.reports.index') }}" class="filter-bar">
        <div>
            <label class="form-label" for="search">{{ __('Recherche') }}</label>
            <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="{{ __('Mot-clé, référence...') }}">
        </div>
        <div>
            <label class="form-label" for="city_id">{{ __('Ville') }}</label>
            <select id="city_id" name="city_id" class="form-select" data-city-select data-neighborhood-target="#neighborhood_id">
                <option value="">{{ __('Toutes les villes') }}</option>
                @foreach ($cities as $city)
                    <option value="{{ $city->id }}" @selected(($filters['city_id'] ?? '') == $city->id)>{{ $city->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="neighborhood_id">{{ __('Quartier') }}</label>
            <select id="neighborhood_id" name="neighborhood_id" class="form-select" data-empty-label="{{ __('Tous les quartiers') }}">
                <option value="">{{ __('Tous les quartiers') }}</option>
                @foreach ($neighborhoods as $neighborhood)
                    <option value="{{ $neighborhood->id }}" @selected(($filters['neighborhood_id'] ?? '') == $neighborhood->id)>{{ $neighborhood->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="category_id">{{ __('Catégorie') }}</label>
            <select id="category_id" name="category_id" class="form-select">
                <option value="">{{ __('Toutes les catégories') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ \App\Support\CatalogText::label($category->name) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="status">{{ __('Statut') }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('Tous les statuts') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex;gap:0.45rem;">
            <button type="submit" class="btn btn-primary btn-sm">{{ __('Filtrer') }}</button>
            <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">{{ __('Effacer') }}</a>
        </div>
    </form>

    @if ($reports->isEmpty())
        <x-empty-state
            title="{{ __('Aucun signalement trouvé') }}"
            message="{{ __('Aucun signalement ne correspond à vos critères de recherche.') }}"
            :actionUrl="route('public.reports.index')"
            actionLabel="Réinitialiser les filtres"
        />
    @else
        <div class="report-cards-grid">
            @foreach ($reports as $report)
                <x-report-card :report="$report" />
            @endforeach
        </div>
        {{ $reports->links() }}
    @endif
</div>
@endsection
