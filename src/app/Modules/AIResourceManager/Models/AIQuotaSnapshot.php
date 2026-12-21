<?php

namespace App\Modules\AIResourceManager\Models;

use Illuminate\Database\Eloquent\Model;

class AIQuotaSnapshot extends Model
{
    protected $table = 'ai_quota_snapshots';

    protected $fillable = [
        'provider_id',
        'observed_remaining',
        'reset_at',
        'source',
        'notes',
    ];

    protected $casts = [
        'observed_remaining' => 'integer',
        'reset_at' => 'datetime',
    ];
}