@extends('layouts.workspace')

@section('title', __('Mon profil | UrbanCare'))
@section('page_title', __('Mon profil'))
@section('page_subtitle', __('Votre compte et votre activité UrbanCare'))

@section('content')
<div class="profile-stack">
    <section class="card profile-hero">
        <x-profile-avatar :user="$user" size="profile-avatar-lg" />
        <div class="profile-hero-text">
            <span class="profile-eyebrow">{{ __('Espace personnel') }}</span>
            <h1>{{ $user->name }}</h1>
            <div class="profile-meta">
                <span class="profile-role">{{ $user->role->label() }}</span>
                <span class="profile-status">{{ $user->is_active ? __('Compte actif') : __('Compte inactif') }}</span>
                @if ($user->department)<span>{{ \App\Support\CatalogText::label($user->department->name) }}</span>@endif
            </div>
            <p class="profile-muted">{{ $user->email }}</p>
        </div>
        <a href="#account" class="btn btn-primary">{{ __('Modifier le profil') }}</a>
    </section>

    @if ($user->isAgent() || $user->isDeclarant())
        <section class="profile-stat-grid" aria-label="{{ __('Activité du compte') }}">
            @if ($user->isAgent())
                <div class="card profile-stat"><span>{{ __('Note moyenne') }}</span><strong>{{ $summary['average'] === null ? '—' : number_format($summary['average'], 1, ',', ' ') }} / 5</strong></div>
                <div class="card profile-stat"><span>{{ __('Évaluations reçues') }}</span><strong>{{ $summary['count'] }}</strong></div>
                <div class="card profile-stat"><span>{{ __('Interventions affectées') }}</span><strong>{{ $stats['handled'] }}</strong></div>
                <div class="card profile-stat"><span>{{ __('Signalements résolus') }}</span><strong>{{ $stats['resolved'] }}</strong></div>
            @else
                <div class="card profile-stat"><span>{{ __('Signalements envoyés') }}</span><strong>{{ $stats['submitted'] }}</strong></div>
                <div class="card profile-stat"><span>{{ __('Signalements résolus') }}</span><strong>{{ $stats['resolved'] }}</strong></div>
                <div class="card profile-stat"><span>{{ __('Agents évalués') }}</span><strong>{{ $stats['rated'] }}</strong></div>
            @endif
        </section>
    @endif

    @if ($user->isAgent())
        <section class="card profile-panel">
            <div class="profile-section-heading">
                <h2>{{ __('Vue des évaluations') }}</h2>
                <a class="btn btn-outline btn-sm" href="{{ route('public.agents.show', $user) }}">{{ __('Voir mon profil public') }}</a>
            </div>
            <x-rating-summary :summary="$summary" />
            @if ($summary['trends']->isNotEmpty())
                <h3 class="profile-subheading">{{ __('Évolution sur 12 mois') }}</h3>
                <div class="rating-trends">
                    @foreach ($summary['trends'] as $trend)
                        <span>{{ $trend->month }} · {{ number_format($trend->average, 1, ',', ' ') }}/5 ({{ $trend->total }})</span>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if ($reviews !== null)
        <section class="card profile-panel">
            <h2>{{ $user->isAgent() ? __('Retours des citoyens') : __('Mes évaluations') }}</h2>
            @forelse ($reviews as $review)
                <article class="review-entry">
                    <div class="review-entry-head">
                        <strong>{{ $user->isAgent() ? __('Citoyen') : $review->agent->name }}</strong>
                        <time>{{ $review->updated_at->format('d/m/Y H:i') }}</time>
                    </div>
                    <x-rating-stars :value="$review->overall_rating" />
                    <a href="{{ $user->isAgent() ? route('agent.reports.show', $review->report) : route('citizen.reports.show', $review->report).'#evaluation' }}">#{{ $review->report->reference }}</a>
                    @if ($review->review_hidden_at && $user->isAgent())
                        <p class="profile-muted">{{ __('Commentaire masqué par la modération.') }}</p>
                    @elseif ($review->comment)
                        <p dir="auto">{{ $review->comment }}</p>
                    @endif
                </article>
            @empty
                <p class="profile-muted">{{ __('Aucune évaluation pour le moment.') }}</p>
            @endforelse
            {{ $reviews->links() }}
        </section>
    @endif

    <section class="card profile-panel">
        <div class="profile-section-heading">
            <div>
                <span class="profile-eyebrow">{{ __('Votre identité') }}</span>
                <h2>{{ __('Photo de profil') }}</h2>
            </div>
        </div>
        <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data" class="profile-photo-form">
            @csrf
            <label for="profile-photo">{{ __('Image JPEG, PNG ou WebP, jusqu’à 2 Mo') }}</label>
            <input id="profile-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
            @error('photo') <span class="field-error">{{ $message }}</span> @enderror
            <button class="btn btn-outline" type="submit">{{ __('Mettre à jour la photo') }}</button>
        </form>
    </section>

    @include('profile.account-form')
</div>
@endsection
