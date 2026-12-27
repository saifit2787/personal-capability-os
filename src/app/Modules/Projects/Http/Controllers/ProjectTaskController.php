<?php

namespace App\Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectTask;
use App\Modules\Projects\Services\TaskWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ProjectTaskController extends Controller
{
    /**
     * GET /api/tasks — semua tugas lintas proyek (untuk halaman Tugas).
     */
    public function all(Request $request): JsonResponse
    {
        $tasks = ProjectTask::query()
            ->with(['project:id,title', 'timeEntries'])
            ->when($request->filled('project_id'), fn ($q) => $q->where('project_id', $request->integer('project_id')))
            ->orderBy('id')
            ->limit(500)
            ->get();

        return response()->json(['data' => $tasks->map->toApiArray()->values()]);
    }

    public function index(Project $project): JsonResponse
    {
        $tasks = $project->tasks()->with('timeEntries')->orderBy('id')->get();

        return response()->json(['data' => $tasks->map->toApiArray()->values()]);
    }

    public function store(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            // Dibuat pengguna = langsung 'approved'. 'proposed' dipakai agent (menunggu ACC).
            'status' => ['nullable', 'string', 'in:proposed,approved'],
            'priority' => ['nullable', 'string', 'in:low,normal,medium,high'],
            'due_date' => ['nullable', 'date'],
        ]);

        $validated['status'] = $validated['status'] ?? 'approved';
        $task = $project->tasks()->create($validated);

        return response()->json([
            'status' => 'created',
            'data' => $task->load('timeEntries')->toApiArray(),
        ], 201);
    }

    public function update(Request $request, ProjectTask $task): JsonResponse
    {
        // Status berubah lewat aksi (mulai, jeda, selesai, ...) agar timer dan catatan waktu selalu konsisten.
        if ($request->has('status')) {
            return response()->json([
                'status' => 'invalid',
                'message' => 'Status diubah lewat aksi (mulai, jeda, selesai, tunda, batal), bukan langsung.',
            ], 422);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'priority' => ['nullable', 'string', 'in:low,normal,medium,high'],
            'due_date' => ['nullable', 'date'],
        ]);

        $task->update($validated);

        return response()->json([
            'status' => 'updated',
            'data' => $task->fresh('timeEntries')->toApiArray(),
        ]);
    }

    /**
     * POST /api/tasks/{task}/{action} — approve|start|pause|defer|cancel|complete|reopen
     */
    public function transition(Request $request, ProjectTask $task, string $action, TaskWorkflowService $workflow): JsonResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $task = $workflow->apply($task, $action, $validated['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'invalid', 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'ok',
            'data' => $task->load('project:id,title')->toApiArray(),
        ]);
    }

    public function destroy(ProjectTask $task): JsonResponse
    {
        $task->delete();

        return response()->json(['status' => 'deleted']);
    }
}
