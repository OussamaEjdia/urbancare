<?php

namespace App\Enums;

enum ReportPriority: string
{
    case LOW = 'low';
    case NORMAL = 'normal';
    case HIGH = 'high';
    case URGENT = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::LOW => __('Faible'),
            self::NORMAL => __('Normale'),
            self::HIGH => __('Élevée'),
            self::URGENT => __('Urgente'),
        };
    }
}
