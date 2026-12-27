<?php

namespace App\Modules\Projects\Services;

use App\Modules\Projects\Models\ProjectTask;
use App\Modules\Projects\Models\TaskTimeEntry;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Aturan perpindahan status tugas + pencatatan waktu kerja.
 *
 *   proposed --approve--> approved --start--> in_progress <--start-- paused
 *                                   in_progress --pause--> paused
 *   (approved|in_progress|paused) --defer--> deferred      (ditunda, muncul lagi di rencana)
 *   (semua selain done/cancelled) --cancel--> cancelled     (tidak jadi dikerjakan)
 *   (approved|in_progress|paused) --complete--> done
 *   (deferred|cancelled|done)     --reopen--> approved
 *
 * Timer berjalan hanya saat status in_progress, dan hanya satu tugas pada satu waktu.
 */
class TaskWorkflowService
{
    public const STATUSES = ['proposed', 'approved', 'in_progress', 'paused', 'deferred', 'cancelled', 'done'];

    public const ACTIONS = [
        'approve' => ['from' => ['proposed'], 'to' => 'approved'],
        'start' => ['from' => ['approved', 'paused', 'deferred'], 'to' => 'in_progress'],
        'pause' => ['from' => ['in_progress'], 'to' => 'paused'],
        'defer' => ['from' => ['approved', 'in_progress', 'paused'], 'to' => 'deferred'],
        'cancel' => ['from' => ['proposed', 'approved', 'in_progress', 'paused', 'deferred'], 'to' => 'cancelled'],
        'complete' => ['from' => ['approved', 'in_progress', 'paused'], 'to' => 'done'],
        'reopen' => ['from' => ['deferred', 'cancelled', 'done'], 'to' => 'approved'],
    ];

    public function apply(ProjectTask $task, string $action, ?string $note = null): ProjectTask
    {
        if (! isset(self::ACTIONS[$action])) {
            throw new InvalidArgumentException("Aksi [{$action}] tidak dikenal.");
        }

        return DB::transaction(function () use ($task, $action, $note) {
            // Kunci baris agar dua klik beruntun tidak membuat dua sesi timer.
            $task = ProjectTask::query()->lockForUpdate()->findOrFail($task->id);
            $rule = self::ACTIONS[$action];

            if (! in_array($task->status, $rule['from'], true)) {
                throw new InvalidArgumentException(
                    "Aksi [{$action}] tidak bisa dilakukan pada tugas berstatus [{$task->status}]."
                );
            }

            $now = now();

            if ($action === 'start') {
                $this->pauseOtherRunningTasks($task->id, $now);
                $this->closeOpenEntries($task->id, $now); // jaga-jaga: sisa sesi terbuka milik tugas ini
                TaskTimeEntry::create(['project_task_id' => $task->id, 'started_at' => $now]);
            } else {
                $this->closeOpenEntries($task->id, $now);
            }

            $task->status = $rule['to'];
            $task->status_note = in_array($action, ['defer', 'cancel'], true) && filled($note) ? trim($note) : null;
            $task->completed_at = $action === 'complete' ? $now : ($action === 'reopen' ? null : $task->completed_at);
            $task->save();

            return $task->load('timeEntries');
        });
    }

    /**
     * Hanya satu timer aktif: tugas lain yang sedang berjalan otomatis dijeda.
     */
    protected function pauseOtherRunningTasks(int $exceptTaskId, $now): void
    {
        $open = TaskTimeEntry::query()
            ->whereNull('ended_at')
            ->where('project_task_id', '!=', $exceptTaskId)
            ->get();

        foreach ($open as $entry) {
            $entry->update(['ended_at' => $now]);
            ProjectTask::query()
                ->whereKey($entry->project_task_id)
                ->where('status', 'in_progress')
                ->update(['status' => 'paused']);
        }
    }

    protected function closeOpenEntries(int $taskId, $now): void
    {
        TaskTimeEntry::query()
            ->where('project_task_id', $taskId)
            ->whereNull('ended_at')
            ->update(['ended_at' => $now]);
    }
}
