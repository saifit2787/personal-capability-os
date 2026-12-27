<?php

namespace App\Modules\AIGateway\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIModel extends Model
{
    protected $table = 'ai_models';

    protected $fillable = [
        'provider_id',
        'model_key',
        'capability_tier',
        'input_cost',
        'output_cost',
        'is_free',
        'is_active',
    ];

    protected $casts = [
        'provider_id' => 'integer',
        'input_cost' => 'decimal:6',
        'output_cost' => 'decimal:6',
        'is_free' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AIProvider::class, 'provider_id');
    }
}
