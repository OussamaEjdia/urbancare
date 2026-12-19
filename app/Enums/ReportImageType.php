<?php

namespace App\Enums;

enum ReportImageType: string
{
    case INITIAL = 'initial';
    case RESOLUTION = 'resolution';

    public function label(): string
    {
        return match ($this) {
            self::INITIAL => __('Photo initiale'),
            self::RESOLUTION => __('Photo après intervention'),
        };
    }
}
