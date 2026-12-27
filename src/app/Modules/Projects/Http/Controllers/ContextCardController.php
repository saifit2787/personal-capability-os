<?php

namespace App\Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContextCardController extends Controller
{
    private const FIELDS = ['goal', 'done', 'doing', 'next', 'decisions'];

    /**
     * GET /api/projects/{project}/context-card
     * Kartu belum pernah disimpan: kembalikan draf dari tujuan dan tugas proyek.
     */
    public function show(Project $project): JsonResponse
    {
        return response()->json([
            'data' => $project->context_card ?: $this->draft($project),
            'saved' => (bool) $project->context_card,
            'previous' => $project->context_card_previous,
        ]);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        $rules = [];
        foreach (self::FIELDS as $field) {
            $rules[$field] = ['present', 'nullable', 'string', 'max:2000'];
        }

        $project->context_card = array_map('strval', $request->validate($rules));
        $project->context_card_previous = null;
        $project->save();

        return response()->json(['data' => $project->context_card, 'saved' => true]);
    }

    /** POST /api/projects/{project}/context-card/undo — batalkan perubahan otomatis terakhir. */
    public function undo(Project $project): JsonResponse
    {
        if (! $project->context_card_previous) {
            return response()->json(['message' => 'Tidak ada perubahan untuk dibatalkan.'], 422);
        }

        $project->context_card = $project->context_card_previous;
        $project->context_card_previous = null;
        $project->save();

        return response()->json(['data' => $project->context_card, 'saved' => true]);
    }

    /** GET /api/projects/{project}/context-card/status */
    public function status(Project $project): JsonResponse
    {
        return response()->json(['status' => \Illuminate\Support\Facades\Cache::get("card_eval:{$project->id}")]);
    }

    private function draft(Project $project): array
    {
        $tasks = $project->tasks()->orderBy('id')->get();
        $list = fn (array $statuses) => $tasks->whereIn('status', $statuses)
            ->map(fn ($task) => '- ' . $task->title)
            ->implode("\n");

        return [
            'goal' => (string) $project->goal,
            'done' => $list(['done']),
            'doing' => $list(['in_progress']),
            'next' => $list(['approved', 'paused']),
            'decisions' => '',
        ];
    }
}
