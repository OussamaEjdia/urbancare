@extends('layouts.public')

@section('title', __('Carte interactive du Maroc | UrbanCare'))

@section('content')
<div class="container public-content-page">
    <div class="section-header">
        <div>
            <h1>{{ __('Carte des signalements') }}</h1>
        </div>
        @auth
            @if (auth()->user()->isDeclarant())
                <a href="{{ route('citizen.reports.create') }}" class="btn btn-primary">{{ __('Nouveau signalement') }}</a>
            @endif
        @else
            <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Signaler un problème') }}</a>
        @endauth
    </div>

    <x-map-explorer
        scope="public"
        :categories="$categories"
        :cities="$cities"
        :neighborhoods="$neighborhoods"
        :statuses="$statuses"
        :canViewOwn="$canViewOwn"
        heightClass="uc-map-box-lg"
        title="{{ __('Le Maroc, quartier par quartier') }}"
        subtitle="Explorez les signalements visibles et comprenez les enjeux qui traversent votre ville."
    />
</div>
@endsection
