<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'group', 'key', 'value', 'type', 'label', 'description',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();
        if (! array_key_exists($key, $all)) {
            return $default;
        }
        return $all[$key] ?? $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::where('key', $key)->update(['value' => is_bool($value) ? ($value ? '1' : '0') : $value]);
        static::flushCache();
    }

    public static function allCached(): array
    {
        try {
            return Cache::remember('site_settings_map', 3600, function () {
                return static::query()->pluck('value', 'key')->toArray();
            });
        } catch (\Throwable) {
            return [];
        }
    }

    public static function flushCache(): void
    {
        Cache::forget('site_settings_map');
    }
}
