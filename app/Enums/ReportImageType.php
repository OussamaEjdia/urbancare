<?php

namespace App\Enums;

enum ReportImageType: string
{
    case INITIAL = 'initial';
    case RESOLUTION = 'resolution';

    public function label(): string
    {
        return match ($this) {
            self::INITIAL => 'Photo initiale',
            self::RESOLUTION => 'Photo après intervention',
        };
    }
}
