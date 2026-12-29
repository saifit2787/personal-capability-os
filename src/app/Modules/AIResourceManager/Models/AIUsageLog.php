<?php

namespace App\Modules\AIResourceManager\Models;

use Illuminate\Database\Eloquent\Model;

class AIUsageLog extends Model
{
    protected $table = 'ai_usage_logs';

    protected $fillable = [
        'provider_id',
        'model_id',
        'provider_name',
        'model_key',
        'task_type',
        'priority',
        'actual_tokens',
        'estimated_tokens',
        'source_type',
        'prompt_tokens',
        'completion_tokens',
        'latency_ms',
        'is_fallback',
        'status',
        'error_message',
        'conversation_id',
    ];

    protected $casts = [
        'actual_tokens' => 'integer',
        'estimated_tokens' => 'integer',
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
        'latency_ms' => 'integer',
        'is_fallback' => 'boolean',
    ];
}