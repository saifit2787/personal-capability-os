<?php

namespace App\Modules\Memory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Memory\Models\Memory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemoryController extends Controller
{
    /**
     * GET /api/memories?category=&project_id=
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'category' => ['nullable', Rule::in(Memory::CATEGORIES)],
            'project_id' => ['nullable', 'integer'],
        ]);

        $memories = Memory::query()
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('project_id'), fn ($q) => $q->where('project_id', $request->integer('project_id')))
            ->latest()
            ->get();

        return response()->json(['data' => $memories]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(Memory::CATEGORIES)],
            'content' => ['required', 'string', 'max:2000'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'is_editable' => ['nullable', 'boolean'],
        ]);

        $memory = Memory::create($validated);

        return response()->json([
            'status' => 'created',
            'data' => $memory,
        ], 201);
    }

    public function show(Memory $memory): JsonResponse
    {
        return response()->json(['data' => $memory->load('project:id,title')]);
    }

    public function update(Request $request, Memory $memory): JsonResponse
    {
        // Memori terkunci hanya boleh diubah status kuncinya (agar bisa dibuka lagi).
        $lockToggleOnly = $request->has('is_editable') && count($request->except('is_editable')) === 0;

        if (! $memory->is_editable && ! $lockToggleOnly) {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Memori ini terkunci. Buka kuncinya dulu untuk mengubah.',
            ], 403);
        }

        $validated = $request->validate([
            'category' => ['sometimes', 'required', Rule::in(Memory::CATEGORIES)],
            'content' => ['sometimes', 'required', 'string', 'max:2000'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'is_editable' => ['nullable', 'boolean'],
        ]);

        $memory->update($validated);

        return response()->json([
            'status' => 'updated',
            'data' => $memory->fresh(),
        ]);
    }

    public function destroy(Memory $memory): JsonResponse
    {
        if (! $memory->is_editable) {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Memory ini terkunci (is_editable=false).',
            ], 403);
        }

        $memory->delete();

        return response()->json(['status' => 'deleted']);
    }
}
