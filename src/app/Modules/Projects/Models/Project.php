<?php

namespace App\Modules\Projects\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $table = 'projects';

    protected $fillable = [
        'title',
        'description',
        'goal',
        'status',
        'priority',
        // 'due_date',
        'target_date',
    ];

    protected $casts = [
        // 'due_date',
        'target_date',
        'context_card' => 'array',
        'context_card_previous' => 'array',
    ];

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'project_id');
    }
}