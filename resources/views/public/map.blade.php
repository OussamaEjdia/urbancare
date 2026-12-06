@extends('layouts.public')

@section('title', 'Carte interactive du Maroc | UrbanCare')

@section('content')
<div class="container" style="padding-block:1.75rem;">
    <div class="section-header">
        <div>
            <h1 style="margin-bottom:0.25rem;">Carte interactive des signalements au Maroc</h1>
            <p style="color:var(--uc-text-muted);margin:0;">
                Filtrez les signalements publics par ville, quartier, catégorie ou statut. Les données personnelles des citoyens restent protégées.
            </p>
        </div>
        @auth
            @if (auth()->user()->isDeclarant())
                <a href="{{ route('citizen.reports.create') }}" class="btn btn-primary">Nouveau signalement</a>
            @endif
        @else
            <a href="{{ route('register') }}" class="btn btn-primary">Signaler un problème</a>
        @endauth
    </div>

    <div class="card">
        <div class="card-body">
            <x-map-explorer
                scope="public"
                :categories="$categories"
                :cities="$cities"
                :neighborhoods="$neighborhoods"
                :statuses="$statuses"
                heightClass="uc-map-box-lg"
            />
        </div>
    </div>
</div>
@endsection
