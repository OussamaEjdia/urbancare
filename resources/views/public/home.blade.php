@extends('layouts.public')

@section('title', 'UrbanCare Maroc — Portail Smart City de Signalement Urbain')

@section('content')
@php
    $featuredReport = $recentReports->first();
    $registerEnabled = \App\Models\SystemSetting::isEnabled('allow_public_registration');
@endphp

<section class="home-hero" aria-labelledby="home-title">
    <div class="container home-hero-grid">
        <div class="home-hero-copy">
            <span class="home-hero-kicker"><span class="home-hero-kicker-dot" aria-hidden="true"></span> Service public numérique <span class="home-hero-kicker-divider">/</span> Maroc</span>
            <h1 id="home-title">Signaler un problème dans <span>votre ville.</span></h1>
            <p class="home-hero-lede">Déclarez un incident, suivez sa prise en charge et voyez ce qui est résolu près de chez vous.</p>
            <p class="home-hero-description">UrbanCare permet aux habitants et aux services municipaux de suivre les signalements au même endroit, avec une localisation claire et des mises à jour de statut.</p>

            <div class="home-hero-actions">
                @auth
                    <a href="{{ auth()->user()->isDeclarant() ? route('citizen.reports.create') : route(auth()->user()->role->dashboardRoute()) }}" class="btn btn-primary btn-lg">
                        {{ auth()->user()->isDeclarant() ? 'Déclarer un problème' : 'Accéder à mon espace' }}
                        <x-icon name="arrow" size="17" />
                    </a>
                @else
                    <a href="{{ $registerEnabled ? route('register') : route('login') }}" class="btn btn-primary btn-lg">
                        {{ $registerEnabled ? 'Déclarer un problème' : 'Se connecter pour signaler' }}
                        <x-icon name="arrow" size="17" />
                    </a>
                @endauth
                <a href="#home-map-discovery" class="btn btn-hero-secondary btn-lg">
                    <x-icon name="map" size="17" /> Explorer la carte
                </a>
            </div>

            <div class="home-trust-row" aria-label="Fonctionnalités de la plateforme">
                <span><x-icon name="pin" size="17" /> Localisation précise</span>
                <span><x-icon name="check" size="17" /> Suivi transparent</span>
            </div>
        </div>

        <div class="home-hero-visual">
            <div class="home-map-window">
                <div class="home-map-window-heading">
                    <div class="home-map-window-title">
                        <span class="home-map-live-dot" aria-hidden="true"></span>
                        <span>Carte des signalements</span>
                    </div>
                    <span class="home-map-window-region"><x-icon name="pin" size="14" /> Maroc</span>
                </div>

                <x-map-explorer
                    compact
                    scope="public"
                    :categories="$categories"
                    :statuses="\App\Enums\ReportStatus::publicVisible()"
                    heightClass="uc-map-box-home"
                />

                @if ($featuredReport)
                    <a href="{{ route('public.reports.show', $featuredReport) }}" class="home-map-report-card" aria-label="Consulter le signalement {{ $featuredReport->reference }} : {{ $featuredReport->title }}">
                        <span class="home-map-report-icon"><x-icon name="reports" size="18" /></span>
                        <span class="home-map-report-copy">
                            <span class="home-map-report-label">Signalement récent <span>#{{ $featuredReport->reference }}</span></span>
                            <strong>{{ \Illuminate\Support\Str::limit($featuredReport->title, 42) }}</strong>
                            <span class="home-map-report-place">{{ $featuredReport->neighborhood?->full_label ?? $featuredReport->address }}</span>
                        </span>
                        <x-status-badge :status="$featuredReport->status" />
                        @if ($featuredReport->is_demo)
                            <span class="badge badge-demo home-map-demo-badge">Démo</span>
                        @endif
                    </a>
                @else
                    <div class="home-map-report-card home-map-report-empty" role="status">
                        <span class="home-map-report-icon"><x-icon name="map" size="18" /></span>
                        <span class="home-map-report-copy">
                            <strong>Aucun signalement public pour le moment</strong>
                            <span class="home-map-report-place">La carte affichera les signalements publiés.</span>
                        </span>
                    </div>
                @endif
            </div>
            <div class="home-map-caption"><x-icon name="globe" size="15" /> Carte interactive alimentée par OpenStreetMap</div>
        </div>
    </div>
</section>

<section class="home-statistics" aria-labelledby="home-statistics-title">
    <div class="container">
        <div class="home-statistics-heading">
            <div>
                <span class="home-section-kicker">UrbanCare en chiffres</span>
                <h2 id="home-statistics-title">Des actions visibles, une ville après l’autre.</h2>
            </div>
            <p>Indicateurs calculés à partir des signalements publics et des territoires actifs sur la plateforme.</p>
        </div>
        <div class="home-statistics-grid">
            <article class="home-stat-card home-stat-card-navy">
                <span class="home-stat-icon"><x-icon name="reports" size="20" /></span>
                <div class="home-stat-value">{{ number_format($stats['total'], 0, ',', ' ') }}</div>
                <h3>Signalements publics</h3>
                <p>Incidents publiés et visibles sur la carte</p>
            </article>
            <article class="home-stat-card home-stat-card-green">
                <span class="home-stat-icon"><x-icon name="check" size="20" /></span>
                <div class="home-stat-value">{{ number_format($stats['resolved'], 0, ',', ' ') }}</div>
                <h3>Problèmes résolus</h3>
                <p>Interventions clôturées avec suivi</p>
            </article>
            <article class="home-stat-card home-stat-card-amber">
                <span class="home-stat-icon"><x-icon name="history" size="20" /></span>
                <div class="home-stat-value">{{ number_format($stats['in_progress'], 0, ',', ' ') }}</div>
                <h3>Interventions en cours</h3>
                <p>Dossiers actuellement pris en charge</p>
            </article>
            <article class="home-stat-card home-stat-card-teal">
                <span class="home-stat-icon"><x-icon name="city" size="20" /></span>
                <div class="home-stat-value">{{ number_format($stats['cities'], 0, ',', ' ') }}</div>
                <h3>Villes couvertes</h3>
                <p>Collectivités actives sur UrbanCare</p>
            </article>
        </div>
    </div>
</section>

<section class="home-process section-block" aria-labelledby="home-process-title">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <span class="home-section-kicker">Un parcours simple</span>
                <h2 id="home-process-title">Du signalement à la résolution.</h2>
                <p>Chaque étape est tracée pour rapprocher les citoyens et les équipes municipales.</p>
            </div>
            <a href="{{ route('public.about') }}" class="btn btn-outline btn-sm">En savoir plus <x-icon name="arrow" size="15" /></a>
        </div>

        <div class="home-process-grid">
            <article class="home-process-card">
                <div class="home-process-card-top"><span class="home-process-number">01</span><span class="home-process-icon"><x-icon name="pin" size="21" /></span></div>
                <h3>Signaler un problème</h3>
                <p>Décrivez l’incident, ajoutez des photos et indiquez son emplacement sur la carte.</p>
            </article>
            <article class="home-process-card">
                <div class="home-process-card-top"><span class="home-process-number">02</span><span class="home-process-icon"><x-icon name="check" size="21" /></span></div>
                <h3>Validation et affectation</h3>
                <p>Les services municipaux vérifient le dossier et le confient à l’équipe concernée.</p>
            </article>
            <article class="home-process-card">
                <div class="home-process-card-top"><span class="home-process-number">03</span><span class="home-process-icon"><x-icon name="wrench" size="21" /></span></div>
                <h3>Intervention sur le terrain</h3>
                <p>Les agents prennent en charge le problème et documentent la réparation.</p>
            </article>
            <article class="home-process-card">
                <div class="home-process-card-top"><span class="home-process-number">04</span><span class="home-process-icon"><x-icon name="notifications" size="21" /></span></div>
                <h3>Notification automatique</h3>
                <p>Le déclarant reçoit une mise à jour lorsque son signalement évolue.</p>
            </article>
        </div>
    </div>
</section>

<section class="home-categories-section section-block" aria-labelledby="home-categories-title">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <span class="home-section-kicker">À vous de signaler</span>
                <h2 id="home-categories-title">Les problèmes que vous pouvez signaler.</h2>
                <p>Choisissez une catégorie pour consulter les signalements publics associés.</p>
            </div>
            <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">Tous les signalements <x-icon name="arrow" size="15" /></a>
        </div>

        @if ($categories->isNotEmpty())
            <div class="home-category-grid">
                @foreach ($categories as $category)
                    <a class="home-category-card" href="{{ route('public.reports.index', ['category_id' => $category->id]) }}">
                        <span class="home-category-icon"><x-icon :name="$category->icon" size="20" /></span>
                        <span class="home-category-copy">
                            <span class="home-category-name">{{ $category->name }}</span>
                            <span class="home-category-description">
                                {{ filled($category->description) ? \Illuminate\Support\Str::limit($category->description, 72) : 'Voir les signalements de cette catégorie.' }}
                            </span>
                        </span>
                        <span class="home-category-arrow"><x-icon name="arrow" size="15" /></span>
                    </a>
                @endforeach
            </div>
        @else
            <x-empty-state title="Aucune catégorie disponible" message="Les catégories de signalement seront affichées ici lorsqu’elles seront configurées." />
        @endif
    </div>
</section>

<section id="home-map-discovery" class="home-map-discovery section-block" aria-labelledby="home-map-title">
    <div class="container">
        <div class="home-map-discovery-header">
            <div>
                <span class="home-section-kicker">La ville en un coup d’œil</span>
                <h2 id="home-map-title">Découvrez les signalements près de chez vous.</h2>
                <p>Explorez les incidents publiés au Maroc, filtrez par ville ou catégorie et consultez leur état d’avancement.</p>
            </div>
            <a href="{{ route('public.map') }}" class="btn btn-primary">Explorer la carte du Maroc <x-icon name="arrow" size="16" /></a>
        </div>

        <div class="home-map-discovery-panel">
            <x-map-explorer
                scope="public"
                :categories="$categories"
                :cities="$cities"
                :statuses="\App\Enums\ReportStatus::publicVisible()"
                heightClass="uc-map-box-home-discovery"
            />
        </div>
    </div>
</section>

<section class="home-recent-reports section-block" aria-labelledby="home-recent-title">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <span class="home-section-kicker">Suivi public</span>
                <h2 id="home-recent-title">Les derniers signalements.</h2>
                <p>Consultez les dossiers partagés par les citoyens et suivez leur progression.</p>
            </div>
            <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">Voir tous les signalements <x-icon name="arrow" size="15" /></a>
        </div>

        @if ($recentReports->isEmpty())
            <x-empty-state title="Aucun signalement public" message="Aucun signalement public n’est encore publié." />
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
                <span class="home-section-kicker">Votre quartier compte</span>
                <h2 id="home-engagement-title">Votre ville mérite le meilleur. Chaque signalement compte.</h2>
                <p>En signalant les problèmes de votre quartier, vous contribuez à améliorer votre environnement et à rendre les services municipaux plus efficaces.</p>
            </div>
            <div class="home-engagement-action">
                @auth
                    <a href="{{ auth()->user()->isDeclarant() ? route('citizen.reports.create') : route(auth()->user()->role->dashboardRoute()) }}" class="btn btn-primary btn-lg">
                        {{ auth()->user()->isDeclarant() ? 'Participer maintenant' : 'Accéder à mon espace' }}
                        <x-icon name="arrow" size="17" />
                    </a>
                @else
                    <a href="{{ $registerEnabled ? route('register') : route('login') }}" class="btn btn-primary btn-lg">Participer maintenant <x-icon name="arrow" size="17" /></a>
                @endauth
            </div>
        </div>
    </div>
</section>
@endsection
