@extends('layouts.public')

@section('title', __('À propos d’UrbanCare | Plateforme Smart City Maroc'))

@section('content')
<div class="container about-atlas">
    <section class="about-atlas-hero" aria-labelledby="about-title">
        <div class="about-atlas-copy">
            <span class="about-atlas-kicker">{{ __('Une infrastructure de proximité') }}</span>
            <h1 id="about-title">{{ __('La ville se construit à hauteur de rue.') }}</h1>
            <p>{{ __('UrbanCare est une plateforme numérique dédiée aux collectivités territoriales et aux habitants du Maroc. Elle relie les signalements géolocalisés, le travail des équipes municipales et l’information des citoyens dans un même fil de suivi.') }}</p>
        </div>
        <figure class="about-atlas-image">
            <img src="{{ asset('images/marrakech-dashboard-panorama.jpg') }}" alt="{{ __('Vue de Marrakech et de son minaret avec les montagnes de l’Atlas en arrière-plan') }}" loading="lazy">
            <figcaption>{{ __('Des quartiers reliés, des actions visibles.') }}</figcaption>
        </figure>
    </section>

    <section class="about-atlas-roles" aria-label="{{ __('Les personnes qui font vivre UrbanCare') }}">
        <article class="about-atlas-role">
            <span class="about-atlas-role-index">{{ __('01 / Habitants') }}</span>
            <h2>{{ __('La voix du quartier') }}</h2>
            <p>{{ __('Signalez une anomalie avec une photo et un point GPS, suivez son traitement et recevez une mise à jour lorsque les équipes avancent.') }}</p>
        </article>
        <article class="about-atlas-role">
            <span class="about-atlas-role-index">{{ __('02 / Terrain') }}</span>
            <h2>{{ __('Le travail des agents') }}</h2>
            <p>{{ __('Retrouvez les interventions affectées, documentez les étapes sur le terrain et partagez les informations utiles avec le déclarant.') }}</p>
        </article>
        <article class="about-atlas-role">
            <span class="about-atlas-role-index">{{ __('03 / Collectivité') }}</span>
            <h2>{{ __('Le pilotage municipal') }}</h2>
            <p>{{ __('Validez les dossiers, coordonnez les services et consultez les tendances pour orienter les ressources vers les besoins réels.') }}</p>
        </article>
    </section>

    <section class="about-atlas-coverage" aria-labelledby="coverage-title">
        <div>
            <span class="about-atlas-kicker">{{ __('Le territoire, en mouvement') }}</span>
            <h2 id="coverage-title">{{ __('Un atlas qui grandit avec les villes.') }}</h2>
            <p>{{ $citiesCount }} {{ __('villes configurées ·') }} {{ $categoriesCount }} {{ __('catégories actives · Interface française et prise en charge RTL') }}</p>
        </div>
        <a href="{{ route('public.map') }}" class="btn btn-primary">{{ __('Ouvrir la carte du Maroc') }}</a>
    </section>
</div>
@endsection
