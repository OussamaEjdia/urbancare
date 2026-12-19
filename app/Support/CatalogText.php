<?php

namespace App\Support;

final class CatalogText
{
    public static function label(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $labels = trans('catalog.labels');

        return is_array($labels) ? ($labels[$value] ?? $value) : $value;
    }
}
