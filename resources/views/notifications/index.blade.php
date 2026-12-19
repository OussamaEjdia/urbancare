@extends('layouts.workspace')

@section('title', __('Centre de notifications | UrbanCare'))
@section('page_title', __('Centre de notifications'))
@section('page_subtitle', __('Suivez en temps réel l’évolution et la résolution de vos signalements'))

@section('topbar_actions')
    @if (auth()->user()->unreadNotifications()->count() > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}" style="margin:0;">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm">{{ __('Tout marquer comme lu') }}</button>
        </form>
    @endif
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title"> {{ __('Toutes mes notifications') }} ({{ $notifications->total() }})</h2>
    </div>

    @if ($notifications->isEmpty())
        <div class="card-body">
            <x-empty-state
                title="{{ __('Aucune notification') }}"
                message="{{ __('Vous recevrez ici une alerte automatique lors de chaque changement de statut ou lorsque votre signalement sera résolu.') }}"
            />
        </div>
    @else
        <div>
            @foreach ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $text = \App\Support\NotificationText::forDisplay($data);
                    $isUnread = $notification->read_at === null;
                @endphp
                <div class="notification-item {{ $isUnread ? 'is-unread' : '' }}">
                    <div>
                        <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.3rem;">
                            @if ($isUnread)
                                <span class="badge badge-validated">{{ __('Nouveau') }}</span>
                            @endif
                            @if (! empty($data['status']))
                                <x-status-badge :status="$data['status']" />
                            @endif
                            <strong style="color:var(--uc-navy);">{{ $text['subject'] }}</strong>
                        </div>
                        <p style="margin:0 0 0.35rem;font-size:0.9rem;color:var(--uc-text);">
                            {{ $text['message'] }}
                        </p>
                        @if (! empty($data['rejection_reason']))
                            <p style="margin:0 0 0.35rem;font-size:0.86rem;color:var(--uc-red);">
                                <strong>{{ __('Motif :') }}</strong> {{ $data['rejection_reason'] }}
                            </p>
                        @endif
                        <div style="font-size:0.78rem;color:var(--uc-text-subtle);">
                            {{ __('Reçue le :date', ['date' => $notification->created_at?->format('d/m/Y H:i')]) }}
                        </div>
                    </div>

                    <div style="display:flex;gap:0.45rem;flex-wrap:wrap;flex-shrink:0;">
                        <a href="{{ route('notifications.open', $notification->id) }}" class="btn btn-primary btn-sm">
                            {{ __('Consulter') }}
                        </a>
                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm">{{ __('Marquer lu') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card-body">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
