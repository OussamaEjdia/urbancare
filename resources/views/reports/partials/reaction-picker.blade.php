@php
    $summary = $reactionSummaries[$targetType.':'.$targetId] ?? [
        'counts' => [],
        'selected' => null,
    ];
@endphp
<div class="reaction-picker" data-reaction-picker data-target-type="{{ $targetType }}" data-target-id="{{ $targetId }}"
     data-reaction-url="{{ route('reactions.store') }}" role="group"
     aria-label="{{ $targetType === 'report' ? __('Réactions au signalement') : __('Réactions au commentaire') }}">
    <div class="reaction-options">
        @foreach (\App\Enums\ReactionType::cases() as $reaction)
            <button type="button" class="reaction-option {{ $summary['selected'] === $reaction->value ? 'is-selected' : '' }}"
                    data-reaction-type="{{ $reaction->value }}" data-reaction-label="{{ $reaction->label() }}"
                    title="{{ $reaction->label() }}"
                    aria-label="{{ $reaction->label() }} ({{ $summary['counts'][$reaction->value] ?? 0 }})"
                    aria-pressed="{{ $summary['selected'] === $reaction->value ? 'true' : 'false' }}"
                    @guest disabled @endguest>
                <x-reaction-icon :type="$reaction->value" />
                <span data-reaction-count>{{ $summary['counts'][$reaction->value] ?? 0 }}</span>
            </button>
        @endforeach
    </div>
    <span class="reaction-message" data-reaction-message role="status" aria-live="polite"></span>
    @guest
        <a class="reaction-sign-in" href="{{ route('login') }}">{{ __('Connectez-vous pour réagir') }}</a>
    @endguest
</div>
