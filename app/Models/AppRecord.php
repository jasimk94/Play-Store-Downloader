<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppRecord extends Model
{
    protected $table = 'apps';

    protected $fillable = [
        'package_name', 'name', 'developer', 'developer_url', 'developer_icon', 'category', 'icon_url',
        'version_name', 'version_code', 'file_size_bytes', 'file_size_human',
        'rating', 'downloads_text', 'updated_date_text', 'content_rating',
        'is_free', 'is_featured', 'summary', 'description', 'screenshots_json',
        'download_url', 'download_provider', 'md5_checksum', 'sha1_checksum',
        'malware_status', 'has_obb', 'obb_url', 'manual_override_url',
        'search_count', 'download_count', 'last_searched_at', 'last_fetched_at',
        'is_hidden',
    ];

    protected $casts = [
        'is_free' => 'boolean',
        'is_featured' => 'boolean',
        'has_obb' => 'boolean',
        'is_hidden' => 'boolean',
        'screenshots_json' => 'array',
        'rating' => 'float',
        'file_size_bytes' => 'integer',
        'search_count' => 'integer',
        'download_count' => 'integer',
        'last_searched_at' => 'datetime',
        'last_fetched_at' => 'datetime',
    ];

    public function downloadLogs(): HasMany
    {
        return $this->hasMany(DownloadLog::class, 'app_id');
    }

    public function downloadTokens(): HasMany
    {
        return $this->hasMany(DownloadToken::class, 'app_id');
    }

    public function getEffectiveDownloadUrlAttribute(): ?string
    {
        return $this->manual_override_url ?: $this->download_url;
    }

    public function getEffectiveProviderAttribute(): string
    {
        if ($this->manual_override_url) {
            return 'Admin Verified Direct Link';
        }
        return $this->download_provider ?: 'External Provider';
    }

    public function getRouteKeyName(): string
    {
        return 'package_name';
    }
}
