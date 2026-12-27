<?php

namespace App\Modules\AIGateway\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AIProvider extends Model
{
    public const DRIVER_OPENAI_COMPATIBLE = 'openai_compatible';

    public const DRIVER_GEMINI = 'gemini';

    public const DRIVERS = [
        self::DRIVER_OPENAI_COMPATIBLE,
        self::DRIVER_GEMINI,
    ];

    protected $table = 'ai_providers';

    protected $fillable = ['name', 'driver', 'base_url', 'timeout', 'is_active', 'priority', 'type'];

    protected $attributes = [
        'driver' => self::DRIVER_OPENAI_COMPATIBLE,
        'timeout' => 30,
        'is_active' => true,
        'priority' => 100,
        'type' => 'api',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'priority' => 'integer',
        'timeout' => 'integer',
    ];

    public function keys(): HasMany
    {
        return $this->hasMany(AIProviderKey::class, 'provider_id')
            ->orderBy('priority')
            ->orderBy('id');
    }

    public function models(): HasMany
    {
        return $this->hasMany(AIModel::class, 'provider_id')
            ->orderBy('capability_tier')
            ->orderBy('model_key');
    }
}
