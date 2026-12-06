@extends('layouts.public')

@section('title', 'À propos d’UrbanCare | Plateforme Smart City Maroc')

@section('content')
<div class="container" style="padding-block:2rem;">
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-body">
            <span class="badge badge-validated" style="margin-bottom:0.75rem;">Initiative Smart City Maroc</span>
            <h1 style="margin-bottom:0.75rem;">À propos de la plateforme UrbanCare</h1>
            <p style="color:var(--uc-text-muted);max-width:75ch;">
                UrbanCare est une solution numérique dédiée aux collectivités territoriales et aux citoyens du Maroc. Elle modernise la gestion de l’espace public grâce à la géolocalisation OpenStreetMap, à la traçabilité complète des interventions municipales et à la notification automatique des déclarants.
            </p>
        </div>
    </div>

    <div class="workflow-steps-grid" style="margin-bottom:1.5rem;">
        <div class="card">
            <div class="card-body">
                <h3>Déclarant (Citoyen)</h3>
                <p style="color:var(--uc-text-muted);font-size:0.9rem;margin:0;">
                    Signale les anomalies urbaines avec photographies et localisation GPS précise, suit l’historique de traitement et reçoit automatiquement une confirmation lors de la résolution.
                </p>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h3>Agent municipal</h3>
                <p style="color:var(--uc-text-muted);font-size:0.9rem;margin:0;">
                    Consulte ses interventions affectées, démarre les réparations sur le terrain, publie des notes internes ou publiques et téléverse les photos justificatives avant clôture.
                </p>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h3>Administrateur</h3>
                <p style="color:var(--uc-text-muted);font-size:0.9rem;margin:0;">
                    Valide ou rejette (avec motif obligatoire) les signalements, affecte les services et agents, pilote les statistiques temps réel et exporte les rapports en CSV ou PDF.
                </p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
            <div>
                <h3 style="margin-bottom:0.25rem;">Couverture territoriale et thématique</h3>
                <p style="margin:0;color:var(--uc-text-muted);">
                    Actuellement configurée pour <strong>{{ $citiesCount }} villes marocaines</strong> et <strong>{{ $categoriesCount }} catégories d’incidents</strong>, avec architecture multilingue prête pour l’arabe et le mode RTL.
                </p>
            </div>
            <a href="{{ route('public.map') }}" class="btn btn-primary">Voir la carte du Maroc</a>
        </div>
    </div>
</div>
@endsection
