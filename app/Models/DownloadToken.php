<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DownloadToken extends Model
{
    protected $fillable = [
        'token', 'app_id', 'target_url', 'provider_name',
        'device_type', 'arch', 'android_version', 'language',
        'wait_seconds', 'ready_at', 'downloaded_at', 'expires_at', 'ip_address',
    ];

    protected $casts = [
        'wait_seconds' => 'integer',
        'ready_at' => 'datetime',
        'downloaded_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(AppRecord::class, 'app_id');
    }

    public function isReady(): bool
    {
        return now()->greaterThanOrEqualTo($this->ready_at);
    }

    public function secondsRemaining(): int
    {
        $diff = now()->diffInSeconds($this->ready_at, false);
        return $diff > 0 ? (int) ceil($diff) : 0;
    }
}
