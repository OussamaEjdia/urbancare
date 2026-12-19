@extends('layouts.public')

@section('title', __('500 — Erreur serveur | UrbanCare'))

@section('content')
<div class="container" style="padding-block:3.5rem;">
    <div class="card" style="max-width:560px;margin-inline:auto;text-align:center;padding:2rem;">
        <span class="badge badge-rejected" style="margin-bottom:1rem;">{{ __('Erreur 500') }}</span>
        <h1 style="margin-bottom:0.75rem;">{{ __('Incident technique temporaire') }}</h1>
        <p style="color:var(--uc-text-muted);margin-bottom:1.5rem;">
            {{ __('Une erreur inattendue est survenue. Nos services ont été informés. Veuillez réessayer ultérieurement.') }}
        </p>
        <a href="{{ route('home') }}" class="btn btn-primary">{{ __('Retour à l’accueil') }}</a>
    </div>
</div>
@endsection
