@extends('layouts.workspace')

@php
    $notificationUnreadCount = auth()->user()->unreadNotifications()->count();
@endphp

@section('title', __('Centre de notifications | UrbanCare'))
@section('page_title', __('Notifications'))
@section('page_subtitle', __('Suivez en temps réel l’évolution et la résolution de vos signalements'))

@section('topbar_actions')
    @if ($notificationUnreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}" class="notifications-mark-all-form">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm notifications-mark-all">
                <x-icon name="check" size="16" />
                {{ __('Tout marquer comme lu') }}
            </button>
        </form>
    @endif
@endsection

@section('content')
    <section class="notification-center" aria-labelledby="notifications-heading">
        <header class="notification-center-header">
            <div class="notification-center-copy">
                <span class="notification-center-kicker">{{ __('Votre espace de suivi') }}</span>
                <h2 id="notifications-heading">{{ __('Toutes mes notifications') }}</h2>
                <p>{{ __('Retrouvez ici les nouvelles de vos signalements et les réponses de la ville.') }}</p>
            </div>
            <div class="notification-center-stats" aria-label="{{ __('Résumé des notifications') }}">
                <div class="notification-center-stat">
                    <span>{{ __('Au total') }}</span>
                    <strong>{{ $notifications->total() }}</strong>
                </div>
                <div class="notification-center-stat is-unread">
                    <span>{{ __('À consulter') }}</span>
                    <strong>{{ $notificationUnreadCount }}</strong>
                </div>
            </div>
        </header>

        @if ($notifications->isEmpty())
            <div class="notification-empty-card">
                <span class="notification-empty-icon"><x-icon name="notifications" size="23" /></span>
                <x-empty-state
                    title="{{ __('Aucune notification') }}"
                    message="{{ __('Vous recevrez ici une alerte automatique lors de chaque changement de statut ou lorsque votre signalement sera résolu.') }}"
                />
                <a href="{{ route('public.reports.index') }}" class="btn btn-outline btn-sm">
                    {{ __('Parcourir les signalements') }}
                    <x-icon name="arrow" size="16" />
                </a>
            </div>
        @else
            <div class="notification-list" aria-label="{{ __('Liste des notifications') }}">
                @foreach ($notifications as $notification)
                    @php
                        $data = $notification->data;
                        $text = \App\Support\NotificationText::forDisplay($data);
                        $isUnread = $notification->read_at === null;
                        $notificationIcon = match ($data['type'] ?? '') {
                            'report_resolved' => 'check',
                            'report_status', 'report_assigned' => 'reports',
                            'new_rating' => 'star',
                            'new_comment' => 'info',
                            default => 'notifications',
                        };
                    @endphp

                    <article class="notification-card {{ $isUnread ? 'is-unread' : '' }}">
                        <span class="notification-card-icon" aria-hidden="true">
                            <x-icon :name="$notificationIcon" size="20" />
                        </span>

                        <div class="notification-card-content">
                            <div class="notification-card-heading">
                                <div class="notification-card-labels">
                                    @if ($isUnread)
                                        <span class="notification-new-label"><span></span>{{ __('Nouveau') }}</span>
                                    @endif
                                    @if (! empty($data['status']))
                                        <x-status-badge :status="$data['status']" />
                                    @endif
                                </div>
                                <h3>{{ $text['subject'] }}</h3>
                            </div>

                            @if (! empty($text['message']))
                                <p class="notification-card-message">{{ $text['message'] }}</p>
                            @endif

                            @if (! empty($data['rejection_reason']))
                                <div class="notification-rejection-note">
                                    <strong>{{ __('Motif du rejet') }}</strong>
                                    <p>{{ $data['rejection_reason'] }}</p>
                                </div>
                            @endif

                            <time class="notification-card-time" datetime="{{ $notification->created_at?->toIso8601String() }}">
                                <x-icon name="calendar" size="15" />
                                {{ __('Reçue le :date', ['date' => $notification->created_at?->format('d/m/Y H:i')]) }}
                            </time>
                        </div>

                        <div class="notification-card-actions">
                            <a href="{{ route('notifications.open', $notification->id) }}" class="btn btn-primary btn-sm">
                                {{ __('Consulter') }}
                                <x-icon name="arrow" size="15" />
                            </a>
                            @if ($isUnread)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline btn-sm">{{ __('Marquer lu') }}</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($notifications->hasPages())
                <nav class="notification-pagination" aria-label="{{ __('Pagination des notifications') }}">
                    {{ $notifications->links() }}
                </nav>
            @endif
        @endif
    </section>
@endsection
