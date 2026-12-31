<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AdSlot extends Model
{
    protected $fillable = [
        'slot_key', 'name', 'placement_description', 'code',
        'is_active', 'display_delay_seconds', 'device_target', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'display_delay_seconds' => 'integer',
        'sort_order' => 'integer',
    ];

    public static function allActiveMap(): array
    {
        try {
            return Cache::remember('active_ad_slots_map', 1800, function () {
                return static::query()
                    ->where('is_active', true)
                    ->whereNotNull('code')
                    ->where('code', '!=', '')
                    ->get()
                    ->keyBy('slot_key')
                    ->toArray();
            });
        } catch (\Throwable) {
            return [];
        }
    }

    public static function getSlot(string $key): ?array
    {
        $map = static::allActiveMap();
        return $map[$key] ?? null;
    }

    public static function flushCache(): void
    {
        Cache::forget('active_ad_slots_map');
    }
}
