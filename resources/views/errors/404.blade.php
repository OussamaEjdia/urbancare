@extends('layouts.public')

@section('title', __('404 — Page introuvable | UrbanCare'))

@section('content')
<div class="container" style="padding-block:3.5rem;">
    <div class="card" style="max-width:560px;margin-inline:auto;text-align:center;padding:2rem;">
        <span class="badge badge-in-progress" style="margin-bottom:1rem;">{{ __('Erreur 404') }}</span>
        <h1 style="margin-bottom:0.75rem;">{{ __('Ressource introuvable') }}</h1>
        <p style="color:var(--uc-text-muted);margin-bottom:1.5rem;">
            {{ __('La page ou le signalement demandé est introuvable ou a été déplacé.') }}
        </p>
        <div style="display:flex;justify-content:center;gap:0.75rem;flex-wrap:wrap;">
            <a href="{{ route('home') }}" class="btn btn-primary">{{ __('Accueil UrbanCare') }}</a>
            <a href="{{ route('public.map') }}" class="btn btn-outline">{{ __('Explorer la carte') }}</a>
        </div>
    </div>
</div>
@endsection
