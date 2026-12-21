<?php

namespace App\Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $projects = Project::query()
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($q) => $q->where('status', 'done'),
            ])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->get();

        return response()->json(['data' => $projects]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'goal' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,paused,completed,archived'],
            'priority' => ['nullable', 'string', 'in:low,medium,high'],
            'target_date' => ['nullable', 'date'],
        ]);

        $project = Project::create($validated);

        return response()->json([
            'status' => 'created',
            'data' => $project,
        ], 201);
    }

    public function show(Project $project): JsonResponse
    {
        $project->load(['tasks' => fn ($q) => $q->latest()]);

        return response()->json(['data' => $project]);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'goal' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,paused,completed,archived'],
            'priority' => ['nullable', 'string', 'in:low,medium,high'],
            'target_date' => ['nullable', 'date'],
        ]);

        $project->update($validated);

        return response()->json([
            'status' => 'updated',
            'data' => $project->fresh(),
        ]);
    }

    public function destroy(Project $project): JsonResponse
    {
        $project->delete();

        return response()->json(['status' => 'deleted']);
    }
}