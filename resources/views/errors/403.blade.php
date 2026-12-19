@extends('layouts.public')

@section('title', __('403 — Accès refusé | UrbanCare'))

@section('content')
<div class="container" style="padding-block:3.5rem;">
    <div class="card" style="max-width:560px;margin-inline:auto;text-align:center;padding:2rem;">
        <span class="badge badge-rejected" style="margin-bottom:1rem;">{{ __('Erreur 403') }}</span>
        <h1 style="margin-bottom:0.75rem;">{{ __('Accès non autorisé') }}</h1>
        <p style="color:var(--uc-text-muted);margin-bottom:1.5rem;">
            {{ $exception->getMessage() ?: 'Vous ne disposez pas des autorisations nécessaires pour accéder à cette ressource.' }}
        </p>
        <a href="{{ route('home') }}" class="btn btn-primary">{{ __('Retour à l’accueil') }}</a>
    </div>
</div>
@endsection
