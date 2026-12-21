<?php

namespace App\Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectTaskController extends Controller
{
    public function index(Project $project): JsonResponse
    {
        return response()->json([
            'data' => $project->tasks()->latest()->get(),
        ]);
    }

    public function store(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:todo,in_progress,done,blocked'],
            'priority' => ['nullable', 'string', 'in:low,medium,high'],
            'due_date' => ['nullable', 'date'],
        ]);

        if (($validated['status'] ?? null) === 'done') {
            $validated['completed_at'] = now();
        }

        $task = $project->tasks()->create($validated);

        return response()->json([
            'status' => 'created',
            'data' => $task,
        ], 201);
    }

    public function update(Request $request, ProjectTask $task): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:todo,in_progress,done,blocked'],
            'priority' => ['nullable', 'string', 'in:low,medium,high'],
            'due_date' => ['nullable', 'date'],
        ]);

        if (array_key_exists('status', $validated)) {
            $validated['completed_at'] = $validated['status'] === 'done'
                ? ($task->completed_at ?? now())
                : null;
        }

        $task->update($validated);

        return response()->json([
            'status' => 'updated',
            'data' => $task->fresh(),
        ]);
    }

    public function destroy(ProjectTask $task): JsonResponse
    {
        $task->delete();

        return response()->json(['status' => 'deleted']);
    }
}