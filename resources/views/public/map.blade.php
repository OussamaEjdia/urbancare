@extends('layouts.public')

@section('title', 'Carte interactive du Maroc | UrbanCare')

@section('content')
<div class="container public-content-page">
    <div class="section-header">
        <div>
            <h1>Carte des signalements</h1>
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
