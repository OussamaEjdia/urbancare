<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
        'label',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $settings = Cache::remember('urbancare.system_settings', 300, function () {
                return static::query()->pluck('value', 'key')->all();
            });

            return $settings[$key] ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function isEnabled(string $key, bool $default = true): bool
    {
        return filter_var(self::getValue($key, $default ? '1' : '0'), FILTER_VALIDATE_BOOLEAN);
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', string $type = 'string', ?string $label = null): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
                'group' => $group,
                'type' => $type,
                'label' => $label,
            ]
        );

        Cache::forget('urbancare.system_settings');
    }
}
