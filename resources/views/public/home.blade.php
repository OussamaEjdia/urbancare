@extends('layouts.public')

@section('title', __('UrbanCare Maroc — Portail Smart City de Signalement Urbain'))

@section('content')
@php
    $registerEnabled = \App\Models\SystemSetting::isEnabled('allow_public_registration');
@endphp

<section class="home-hero home-hero-atlas" style="--uc-home-city-image: url('{{ asset('images/marrakech-dashboard-panorama.jpg') }}')" aria-labelledby="home-title">
    <div class="home-hero-scene" aria-hidden="true">
        <div class="home-hero-landscape"></div>
        <div class="home-hero-orbit"></div>
    </div>
    <div class="container home-hero-grid">
        <div class="home-hero-copy">
            <span class="home-hero-kicker"><span class="home-hero-kicker-dot" aria-hidden="true"></span> {{ __('Smart City Maroc') }} <span class="home-hero-kicker-divider">/</span> {{ __('Signalement géolocalisé') }}</span>
            <h1 id="home-title">{{ __('Ensemble,') }} <span>{{ __('pour nos villes.') }}</span></h1>
            <p class="home-hero-lede">{{ __('Signalez les problèmes urbains, suivez leur traitement et participez à la transformation de votre ville.') }}</p>
            <p class="home-hero-description">{{ __('UrbanCare relie les citoyens aux services municipaux pour localiser les incidents, organiser les interventions et partager leur évolution.') }}</p>

            <div class="home-hero-actions">
                @auth
                    <a href="{{ auth()->user()->isDeclarant() ? route('citizen.reports.create') : route(auth()->user()->role->dashboardRoute()) }}" class="btn btn-primary btn-lg">
                        {{ auth()->user()->isDeclarant() ? __('Déclarer un problème') : __('Accéder à mon espace') }}
                        <x-icon name="arrow" size="17" />
                    </a>
                @else
                    <a href="{{ $registerEnabled ? route('register') : route('login') }}" class="btn btn-primary btn-lg">
                        {{ $registerEnabled ? __('Déclarer un problème') : __('Se connecter pour signaler') }}
                        <x-icon name="arrow" size="17" />
                    </a>
                @endauth
                <a href="{{ route('public.map') }}" class="btn btn-hero-secondary btn-lg">
                    <x-icon name="map" size="17" /> {{ __('Explorer la carte') }}
                </a>
            </div>

            <div class="home-trust-row" aria-label="{{ __('Fonctionnalités de la plateforme') }}">
                <span><x-icon name="pin" size="17" /> {{ __('Localisation précise') }}</span>
                <span><x-icon name="check" size="17" /> {{ __('Suivi transparent') }}</span>
            </div>
        </div>

    </div>
</section>

<section class="home-statistics" aria-labelledby="home-statistics-title">
    <div class="container">
        <div class="home-statistics-heading">
            <div>
                <span class="home-section-kicker">{{ __('UrbanCare en chiffres') }}</span>
                <h2 id="home-statistics-title">{{ __('Des actions visibles, une ville après l’autre.') }}</h2>
            </div>
            <p>{{ __('Indicateurs calculés à partir des signalements publics et des territoires actifs sur la plateforme.') }}</p>
        </div>
        <div class="home-statistics-grid">
            <article class="home-stat-card home-stat-card-navy">
                <span class="home-stat-icon"><x-icon name="reports" size="20" /></span>
                <div class="home-stat-value">{{ number_format($stats['total'], 0, ',', ' ') }}</div>
                <h3>{{ __('Signalements publics') }}</h3>
                <p>{{ __('Incidents publiés et visibles sur la carte') }}</p>
            </article>
            <article class="home-stat-card home-stat-card-green">
                <span class="home-stat-icon"><x-icon name="check" size="20" /></span>
                <div class="home-stat-value">{{ number_format($stats['resolved'], 0, ',', ' ') }}</div>
                <h3>{{ __('Problèmes résolus') }}</h3>
                <p>{{ __('Interventions clôturées avec suivi') }}</p>
            </article>
            <article class="home-stat-card home-stat-card-amber">
                <span class="home-stat-icon"><x-icon name="history" size="20" /></span>
                <div class="home-stat-value">{{ number_format($stats['in_progress'], 0, ',', ' ') }}</div>
                <h3>{{ __('Interventions en cours') }}</h3>
                <p>{{ __('Dossiers actuellement pris en charge') }}</p>
            </article>
            <article class="home-stat-card home-stat-card-teal">
                <span class="home-stat-icon"><x-icon name="city" size="20" /></span>
                <div class="home-stat-value">{{ number_format($stats['cities'], 0, ',', ' ') }}</div>
                <h3>{{ __('Villes couvertes') }}</h3>
                <p>{{ __('Collectivités actives sur UrbanCare') }}</p>
            </article>
        </div>
    </div>
</section>

<section class="home-process section-block" aria-labelledby="home-process-title">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <span class="home-section-kicker">{{ __('Un parcours simple') }}</span>
                <h2 id="home-process-title">{{ __('Du signalement à la résolution.') }}</h2>
                <p>{{ __('Chaque étape est tracée pour rapprocher les citoyens et les équipes municipales.') }}</p>
            </div>
            <a href="{{ route('public.about') }}" class="btn btn-outline btn-sm">{{ __('En savoir plus') }} <x-icon name="arrow" size="15" /></a>
        </div>

        <div class="home-process-grid">
            <article class="home-process-card">
                <div class="home-process-card-top"><span class="home-process-number">01</span><span class="home-process-icon"><x-icon name="pin" size="21" /></span></div>
                <h3>{{ __('Signaler un problème') }}</h3>
                <p>{{ __('Décrivez l’incident, ajoutez des photos et indiquez son emplacement sur la carte.') }}</p>
            </article>
            <article class="home-process-card">
                <div class="home-process-card-top"><span class="home-process-number">02</span><span class="home-process-icon"><x-icon name="check" size="21" /></span></div>
                <h3>{{ __('Validation et affectation') }}</h3>
                <p>{{ __('Les services municipaux vérifient le dossier et le confient à l’équipe concernée.') }}</p>
            </article>
            <article class="home-process-card">
                <div class="home-process-card-top"><span class="home-process-number">03</span><span class="home-process-icon"><x-icon name="wrench" size="21" /></span></div>
                <h3>{{ __('Intervention sur le terrain') }}</h3>
                <p>{{ __('Les agents prennent en charge le problème et documentent la réparation.') }}</p>
            </article>
            <article class="home-process-card">
                <div class="home-process-card-top"><span class="home-process-number">04</span><span class="home-process-icon"><x-icon name="notifications" size="21" /></span></div>
                <h3>{{ __('Notification automatique') }}</h3>
                <p>{{ __('Le déclarant reçoit une mise à jour lorsque son signalement évolue.') }}</p>
            </article>
        </div>
    </div>
</section>

<section class="home-categories-section section-block" aria-labelledby="home-categories-title">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <span class="home-section-kicker">{{ __('À vous de signaler') }}</span>
                <h2 id="home-categories-title">{{ __('Les problèmes que vous pouvez signaler.') }}</h2>
                <p>{{ __('Choisissez une catégorie pour consulter les signalements publics associés.') }}</p>
            </div>
            <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">{{ __('Tous les signalements') }} <x-icon name="arrow" size="15" /></a>
        </div>

        @if ($categories->isNotEmpty())
            <div class="home-category-grid">
                @foreach ($categories as $category)
                    <a class="home-category-card" href="{{ route('public.reports.index', ['category_id' => $category->id]) }}">
                        <span class="home-category-icon"><x-icon :name="$category->icon" size="20" /></span>
                        <span class="home-category-copy">
                            <span class="home-category-name">{{ \App\Support\CatalogText::label($category->name) }}</span>
                            <span class="home-category-description">
                                {{ filled(\App\Support\CatalogText::label($category->description)) ? \Illuminate\Support\Str::limit(\App\Support\CatalogText::label($category->description), 72) : __('Voir les signalements de cette catégorie.') }}
                            </span>
                        </span>
                        <span class="home-category-arrow"><x-icon name="arrow" size="15" /></span>
                    </a>
                @endforeach
            </div>
        @else
            <x-empty-state title="{{ __('Aucune catégorie disponible') }}" message="{{ __('Les catégories de signalement seront affichées ici lorsqu’elles seront configurées.') }}" />
        @endif
    </div>
</section>

<section id="home-map-discovery" class="home-map-discovery section-block" aria-labelledby="home-map-title">
    <div class="container">
        <div class="home-map-discovery-header">
            <div>
                <span class="home-section-kicker">{{ __('La ville en un coup d’œil') }}</span>
                <h2 id="home-map-title">{{ __('Découvrez les signalements près de chez vous.') }}</h2>
                <p>{{ __('Explorez les incidents publiés au Maroc, filtrez par ville ou catégorie et consultez leur état d’avancement.') }}</p>
            </div>
            <a href="{{ route('public.map') }}" class="btn btn-primary">{{ __('Explorer la carte du Maroc') }} <x-icon name="arrow" size="16" /></a>
        </div>

        <div class="home-map-discovery-panel">
            <x-map-explorer
                scope="public"
                :categories="$categories"
                :cities="$cities"
                :neighborhoods="$neighborhoods"
                :statuses="\App\Enums\ReportStatus::publicVisible()"
                heightClass="uc-map-box-home-discovery"
                    compact
                    title="{{ __('Le territoire vivant') }}"
                    subtitle="Repères publics et tendances à l’échelle du Maroc."
            />
        </div>
    </div>
</section>

<section class="home-recent-reports section-block" aria-labelledby="home-recent-title">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <span class="home-section-kicker">{{ __('Suivi public') }}</span>
                <h2 id="home-recent-title">{{ __('Les derniers signalements.') }}</h2>
                <p>{{ __('Consultez les dossiers partagés par les citoyens et suivez leur progression.') }}</p>
            </div>
            <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">{{ __('Voir tous les signalements') }} <x-icon name="arrow" size="15" /></a>
        </div>

        @if ($recentReports->isEmpty())
            <x-empty-state title="{{ __('Aucun signalement public') }}" message="{{ __('Aucun signalement public n’est encore publié.') }}" />
        @else
            <div class="report-cards-grid">
                @foreach ($recentReports as $report)
                    <x-report-card :report="$report" />
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="home-engagement section-block" aria-labelledby="home-engagement-title">
    <div class="container">
        <div class="home-engagement-panel">
            <div class="home-engagement-mark"><x-icon name="city" size="28" /></div>
            <div class="home-engagement-copy">
                <span class="home-section-kicker">{{ __('Votre quartier compte') }}</span>
                <h2 id="home-engagement-title">{{ __('Votre ville mérite le meilleur. Chaque signalement compte.') }}</h2>
                <p>{{ __('En signalant les problèmes de votre quartier, vous contribuez à améliorer votre environnement et à rendre les services municipaux plus efficaces.') }}</p>
            </div>
            <div class="home-engagement-action">
                @auth
                    <a href="{{ auth()->user()->isDeclarant() ? route('citizen.reports.create') : route(auth()->user()->role->dashboardRoute()) }}" class="btn btn-primary btn-lg">
                        {{ auth()->user()->isDeclarant() ? __('Participer maintenant') : __('Accéder à mon espace') }}
                        <x-icon name="arrow" size="17" />
                    </a>
                @else
                    <a href="{{ $registerEnabled ? route('register') : route('login') }}" class="btn btn-primary btn-lg">{{ __('Participer maintenant') }} <x-icon name="arrow" size="17" /></a>
                @endauth
            </div>
        </div>
    </div>
</section>
@endsection
