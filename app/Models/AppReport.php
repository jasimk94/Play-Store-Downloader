<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppReport extends Model
{
    protected $fillable = [
        'app_id', 'package_name', 'reason', 'message', 'status', 'ip_address',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(AppRecord::class, 'app_id');
    }
}
