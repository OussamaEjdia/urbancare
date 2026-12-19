<?php

namespace App\Enums;

enum ReportStatus: string
{
    case RECEIVED = 'RECEIVED';
    case VALIDATED = 'VALIDATED';
    case IN_PROGRESS = 'IN_PROGRESS';
    case RESOLVED = 'RESOLVED';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::RECEIVED => __('Reçu'),
            self::VALIDATED => __('Validé'),
            self::IN_PROGRESS => __('En cours'),
            self::RESOLVED => __('Résolu'),
            self::REJECTED => __('Rejeté'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::RECEIVED => '#0284C7',
            self::VALIDATED => '#087F8C',
            self::IN_PROGRESS => '#D97706',
            self::RESOLVED => '#15803D',
            self::REJECTED => '#DC2626',
        };
    }

    public function cssClass(): string
    {
        return match ($this) {
            self::RECEIVED => 'badge-received',
            self::VALIDATED => 'badge-validated',
            self::IN_PROGRESS => 'badge-in-progress',
            self::RESOLVED => 'badge-resolved',
            self::REJECTED => 'badge-rejected',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::RECEIVED => [self::VALIDATED, self::REJECTED],
            self::VALIDATED => [self::IN_PROGRESS, self::REJECTED],
            self::IN_PROGRESS => [self::RESOLVED, self::REJECTED],
            self::RESOLVED => [],
            self::REJECTED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /** @return list<self> */
    public static function agentQueue(): array
    {
        return [self::VALIDATED, self::IN_PROGRESS];
    }

    /** @return list<self> */
    public static function closed(): array
    {
        return [self::RESOLVED, self::REJECTED];
    }

    /**
     * @return list<self>
     */
    public static function publicVisible(): array
    {
        return [
            self::VALIDATED,
            self::IN_PROGRESS,
            self::RESOLVED,
        ];
    }
}
