<?php

namespace App\Support;

final class Locales
{
    public const LABELS = [
        'fr' => 'Français',
        'ar' => 'العربية',
        'en' => 'English',
    ];

    public static function codes(): array
    {
        return array_keys(self::LABELS);
    }
}
