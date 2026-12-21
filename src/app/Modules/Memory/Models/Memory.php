<?php

namespace App\Modules\Memory\Models;

use App\Modules\Projects\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Memory extends Model
{
    public const CATEGORIES = ['personal', 'competency', 'project', 'activity'];

    protected $table = 'memories';

    protected $fillable = [
        'category',
        'content',
        'project_id',
        'is_editable',
    ];

    protected $casts = [
        'is_editable' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
