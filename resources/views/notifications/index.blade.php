@extends('layouts.workspace')

@section('title', __('Centre de notifications | UrbanCare'))
@section('page_title', __('Centre de notifications'))
@section('page_subtitle', __('Suivez en temps réel l’évolution et la résolution de vos signalements'))

@push('styles')
    @vite(['resources/css/notification-center.css'])
@endpush

@section('topbar_actions')
    @if (auth()->user()->unreadNotifications()->count() > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}" class="notification-mark-all" data-loading-submit>
            @csrf
            <button type="submit" class="btn btn-outline btn-sm">
                <x-icon name="check" size="16" />
                {{ __('Tout marquer comme lu') }}
            </button>
        </form>
    @endif
@endsection

@section('content')
<section class="notification-center" aria-labelledby="notification-center-title">
    <header class="notification-center-header">
        <div class="notification-center-heading">
            <span class="notification-center-mark" aria-hidden="true"><x-icon name="notifications" size="21" /></span>
            <h2 id="notification-center-title">{{ __('Toutes mes notifications') }}</h2>
        </div>
        <span class="notification-total"><strong>{{ $notifications->total() }}</strong> {{ __('Total') }}</span>
    </header>

    @if ($notifications->isEmpty())
        <div class="notification-empty">
            <x-empty-state
                title="{{ __('Aucune notification') }}"
                message="{{ __('Vous recevrez ici une alerte automatique lors de chaque changement de statut ou lorsque votre signalement sera résolu.') }}"
            />
        </div>
    @else
        <div class="notification-list">
            @foreach ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $text = \App\Support\NotificationText::forDisplay($data);
                    $isUnread = $notification->read_at === null;
                @endphp
                <article class="notification-item {{ $isUnread ? 'is-unread' : '' }}">
                    <span class="notification-item-mark {{ $isUnread ? 'is-unread' : '' }}" aria-hidden="true"><x-icon name="notifications" size="18" /></span>
                    <div class="notification-item-copy">
                        <div class="notification-item-meta">
                            <div class="notification-item-tags">
                            @if ($isUnread)
                                <span class="badge badge-validated">{{ __('Nouveau') }}</span>
                            @endif
                            @if (! empty($data['status']))
                                <x-status-badge :status="$data['status']" />
                            @endif
                            </div>
                            <time class="notification-item-date" datetime="{{ $notification->created_at?->toIso8601String() }}">
                                {{ __('Reçue le :date', ['date' => $notification->created_at?->format('d/m/Y H:i')]) }}
                            </time>
                        </div>
                        <h3 class="notification-item-title">{{ $text['subject'] }}</h3>
                        <p class="notification-item-message">{{ $text['message'] }}</p>
                        @if (! empty($data['rejection_reason']))
                            <p class="notification-item-reason">
                                <strong>{{ __('Motif :') }}</strong> {{ $data['rejection_reason'] }}
                            </p>
                        @endif
                    </div>

                    <div class="notification-item-actions">
                        <a href="{{ route('notifications.open', $notification->id) }}" class="btn btn-primary btn-sm">
                            {{ __('Consulter') }}
                            <x-icon name="arrow" size="15" />
                        </a>
                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}" data-loading-submit>
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm">{{ __('Marquer lu') }}</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="notification-pagination">
            {{ $notifications->links() }}
        </div>
    @endif
</section>
@endsection
