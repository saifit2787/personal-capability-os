<?php

namespace App\Modules\Projects\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectTask extends Model
{
    protected $table = 'project_tasks';

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'status',
        'status_note',
        'priority',
        'due_date',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TaskTimeEntry::class, 'project_task_id');
    }

    /**
     * Total detik kerja: sesi yang sudah selesai + sesi yang sedang berjalan (jika ada).
     */
    public function timeSpentSeconds(): int
    {
        $now = now()->getTimestamp();

        return (int) $this->timeEntries->sum(function (TaskTimeEntry $entry) use ($now) {
            $end = $entry->ended_at ? $entry->ended_at->getTimestamp() : $now;

            return max(0, $end - $entry->started_at->getTimestamp());
        });
    }

    /**
     * Waktu mulai sesi yang sedang berjalan (null jika timer tidak berjalan).
     */
    public function runningSince(): ?string
    {
        $open = $this->timeEntries->first(fn (TaskTimeEntry $e) => $e->ended_at === null);

        return $open?->started_at->toIso8601String();
    }

    /**
     * Bentuk standar untuk API/UI. Panggil dengan relasi timeEntries sudah dimuat.
     */
    public function toApiArray(): array
    {
        $this->loadMissing('timeEntries');

        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'project_title' => $this->relationLoaded('project') ? $this->project?->title : null,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'status_note' => $this->status_note,
            'priority' => $this->priority,
            'due_date' => $this->due_date?->toDateString(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'time_spent_seconds' => $this->timeSpentSeconds(),
            'running_since' => $this->runningSince(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
