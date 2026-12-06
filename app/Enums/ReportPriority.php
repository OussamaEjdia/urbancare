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
            self::LOW => 'Faible',
            self::NORMAL => 'Normale',
            self::HIGH => 'Élevée',
            self::URGENT => 'Urgente',
        };
    }
}
