@extends('layouts.public')

@section('title', 'UrbanCare Maroc — Portail Smart City de Signalement Urbain')

@section('content')
<section class="hero-section">
    <div class="container hero-grid">
        <div>
            <span class="hero-eyebrow">Smart City Maroc &bull; Signalement géolocalisé</span>
            <h1 class="hero-title">Améliorez votre ville, signalez les incidents publics en un clic.</h1>
            <p class="hero-subtitle">
                UrbanCare connecte les citoyens marocains aux services municipaux. Localisez un problème sur la carte interactive du Maroc, suivez chaque étape de son traitement et recevez une notification automatique dès sa résolution.
            </p>
            <div class="hero-cta-row">
                @auth
                    <a href="{{ auth()->user()->isDeclarant() ? route('citizen.reports.create') : route(auth()->user()->role->dashboardRoute()) }}" class="btn btn-primary btn-lg">
                        {{ auth()->user()->isDeclarant() ? 'Déclarer un problème' : 'Accéder à mon espace' }}
                    </a>
                @else
                    @if (\App\Models\SystemSetting::isEnabled('allow_public_registration'))
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Créer un compte citoyen</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-lg">Se connecter pour signaler</a>
                    @endif
                @endauth
                <a href="{{ route('public.map') }}" class="btn btn-hero-outline btn-lg">
                    Explorer la carte du Maroc
                </a>
            </div>
        </div>

        <div class="hero-stats-panel">
            <div class="hero-stat-box">
                <div class="hero-stat-number">{{ $stats['total'] }}</div>
                <div class="hero-stat-label">Signalements publics</div>
            </div>
            <div class="hero-stat-box">
                <div class="hero-stat-number">{{ $stats['resolved'] }}</div>
                <div class="hero-stat-label">Problèmes résolus</div>
            </div>
            <div class="hero-stat-box">
                <div class="hero-stat-number">{{ $stats['in_progress'] }}</div>
                <div class="hero-stat-label">Interventions en cours</div>
            </div>
            <div class="hero-stat-box">
                <div class="hero-stat-number">{{ $stats['cities'] }}</div>
                <div class="hero-stat-label">Villes marocaines couvertes</div>
            </div>
        </div>
    </div>
</section>

<section class="section-block">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Comment fonctionne UrbanCare ?</h2>
                <p style="color:var(--uc-text-muted);margin:0;">Un circuit municipal transparent, traçable et automatisé.</p>
            </div>
            <a href="{{ route('public.about') }}" class="btn btn-outline btn-sm">En savoir plus</a>
        </div>

        <div class="workflow-steps-grid">
            <div class="workflow-step-card">
                <span class="step-number">1</span>
                <h3 style="font-size:1rem;">Signaler et géolocaliser</h3>
                <p style="font-size:0.88rem;color:var(--uc-text-muted);margin:0;">Décrivez l’anomalie, ajoutez des photos et pointez l’emplacement exact sur la carte OpenStreetMap du Maroc.</p>
            </div>
            <div class="workflow-step-card">
                <span class="step-number">2</span>
                <h3 style="font-size:1rem;">Validation & Affectation</h3>
                <p style="font-size:0.88rem;color:var(--uc-text-muted);margin:0;">L’administration vérifie la demande et l’affecte au service technique compétent (voirie, éclairage, propreté...).</p>
            </div>
            <div class="workflow-step-card">
                <span class="step-number">3</span>
                <h3 style="font-size:1rem;">Intervention sur le terrain</h3>
                <p style="font-size:0.88rem;color:var(--uc-text-muted);margin:0;">Les agents municipaux interviennent sur site et publient des photos après réparation.</p>
            </div>
            <div class="workflow-step-card">
                <span class="step-number">4</span>
                <h3 style="font-size:1rem;">Notification automatique</h3>
                <p style="font-size:0.88rem;color:var(--uc-text-muted);margin:0;">Dès que le dossier passe au statut « Résolu », le déclarant reçoit automatiquement une notification et un e-mail.</p>
            </div>
        </div>
    </div>
</section>

<section class="section-block home-categories" aria-labelledby="home-categories-title">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 id="home-categories-title">Les problèmes que vous pouvez signaler</h2>
                <p>Choisissez une catégorie pour voir les signalements publics associés.</p>
            </div>
            <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">Parcourir les signalements</a>
        </div>

        @if ($categories->isNotEmpty())
            <div class="home-category-grid">
                @foreach ($categories as $category)
                    <a class="home-category-card" href="{{ route('public.reports.index', ['category_id' => $category->id]) }}">
                        <span class="home-category-icon"><x-icon :name="$category->icon" /></span>
                        <span>
                            <span class="home-category-name">{{ $category->name }}</span>
                            <span class="home-category-meta">Voir les signalements</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @else
            <x-empty-state title="Aucune catégorie disponible" message="Les catégories de signalement seront affichées ici lorsqu’elles seront configurées." />
        @endif
    </div>
</section>

<section class="section-block section-block-map">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Carte interactive des signalements au Maroc</h2>
                <p style="color:var(--uc-text-muted);margin:0;">Données dynamiques issues de la base municipale (y compris les données de démonstration identifiées).</p>
            </div>
            <a href="{{ route('public.map') }}" class="btn btn-primary btn-sm">Ouvrir la carte plein écran</a>
        </div>

        <x-map-explorer
            scope="public"
            :categories="$categories"
            :cities="$cities"
            :statuses="\App\Enums\ReportStatus::publicVisible()"
        />
    </div>
</section>

<section class="section-block">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Derniers signalements publics</h2>
                <p style="color:var(--uc-text-muted);margin:0;">Consultez l’état d’avancement des incidents dans les villes marocaines.</p>
            </div>
            <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">Voir tous les signalements</a>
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

<section class="section-block">
    <div class="container">
        <div class="home-cta-panel">
            <div>
                <span class="home-cta-eyebrow">Votre quartier compte</span>
                <h2>Un problème dans votre rue ? Aidez votre ville à le résoudre.</h2>
                <p>Partagez son emplacement et suivez les étapes de prise en charge depuis votre espace citoyen.</p>
            </div>
            @auth
                <a href="{{ auth()->user()->isDeclarant() ? route('citizen.reports.create') : route(auth()->user()->role->dashboardRoute()) }}" class="btn btn-primary btn-lg">
                    {{ auth()->user()->isDeclarant() ? 'Signaler un problème' : 'Accéder à mon espace' }}
                </a>
            @else
                @if (\App\Models\SystemSetting::isEnabled('allow_public_registration'))
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Créer un compte citoyen</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary btn-lg">Se connecter pour signaler</a>
                @endif
            @endauth
        </div>
    </div>
</section>
@endsection
