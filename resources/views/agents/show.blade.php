@extends('layouts.public')

@section('title', $user->name.' | UrbanCare')

@section('content')
<div class="container public-content-page profile-public">
    <section class="card profile-hero">
        <x-profile-avatar :user="$user" size="profile-avatar-lg" />
        <div>
            <span class="profile-eyebrow">{{ __('Profil municipal') }}</span>
            <h1>{{ $user->name }}</h1>
            <p class="profile-muted"> {{ __('Agent municipal') }} · {{ \App\Support\CatalogText::label($user->department?->name) ?? __('Service municipal') }}</p>
            <x-rating-stars :value="$summary['average'] ?? 0" />
        </div>
    </section>
    <section class="card profile-panel">
        <h2>{{ __('Évaluations') }}</h2>
        <x-rating-summary :summary="$summary" />
    </section>
    <section class="card profile-panel">
        <h2>{{ __('Retours récents') }}</h2>
        @forelse ($reviews as $review)
            <article class="review-entry">
                <div class="review-entry-head">
                    <strong>{{ __('Citoyen') }}</strong>
                    <time>{{ $review->created_at->format('d/m/Y') }}</time>
                </div>
                <x-rating-stars :value="$review->overall_rating" />
                @if ($review->comment && ! $review->review_hidden_at)
                    <p dir="auto">{{ $review->comment }}</p>
                @endif
            </article>
        @empty
            <p class="profile-muted">{{ __('Aucune évaluation pour le moment.') }}</p>
        @endforelse
        {{ $reviews->links() }}
    </section>
</div>
@endsection
