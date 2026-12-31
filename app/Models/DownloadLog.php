<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DownloadLog extends Model
{
    protected $fillable = [
        'app_id', 'package_name', 'source_provider', 'device_type',
        'arch', 'android_version', 'language', 'status', 'ip_address', 'user_agent',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(AppRecord::class, 'app_id');
    }
}
