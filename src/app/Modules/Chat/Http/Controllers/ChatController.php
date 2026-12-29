<?php

namespace App\Modules\Chat\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AIGateway\Services\ModelRouter;
use App\Modules\AIGateway\Services\ProjectFileTools;
use App\Modules\AIGateway\Services\TokenEstimator;
use App\Modules\Chat\Models\Conversation;
use App\Modules\Chat\Services\ChatService;
use App\Modules\Chat\Services\ContextBuilder;
use App\Modules\Chat\Services\OpenCodeCliService;
use App\Modules\Projects\Models\Project;
use App\Services\ProjectContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ChatController extends Controller
{
    private const TASK_TYPES = ['general', 'coding', 'summary', 'analysis', 'architecture', 'classification', 'tagging'];

    /**
     * GET /api/chat/models — model aktif yang provider-nya punya API key (bisa dipilih di UI chat).
     */
    public function models(ModelRouter $router): JsonResponse
    {
        $models = DB::table('ai_models')
            ->join('ai_providers', 'ai_models.provider_id', '=', 'ai_providers.id')
            ->where('ai_models.is_active', true)
            ->where('ai_providers.is_active', true)
            ->orderBy('ai_providers.priority')
            ->orderBy('ai_models.id')
            ->get([
                'ai_models.id',
                'ai_providers.id as provider_id',
                'ai_providers.name as provider',
                'ai_models.model_key',
                'ai_models.capability_tier',
                'ai_models.is_free',
            ])
            ->filter(fn ($m) => $router->hasUsableKey($m->provider, (int) $m->provider_id))
            ->map(function ($m) {
                unset($m->provider_id);

                return $m;
            })
            ->values();

        return response()->json(['data' => $models]);
    }

    /**
     * GET /api/chat/context — memori yang AKAN dikirim ke model (agar pengguna bisa melihat dan mengoreksinya).
     * Parameter: conversation_id (memakai pengaturan percakapan) atau include_personal (untuk percakapan baru).
     */
    public function context(Request $request, ContextBuilder $builder): JsonResponse
    {
        $request->validate([
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'include_personal' => ['nullable', 'boolean'],
        ]);

        $conversation = null;
        $include = $request->boolean('include_personal');

        if ($request->filled('conversation_id')) {
            // Percakapan tersimpan: ikuti pengaturannya sendiri (include_personal milik percakapan).
            $conversation = Conversation::find($request->integer('conversation_id'));
            $include = null;
        } elseif ($request->filled('project_id')) {
            // Percakapan baru di dalam proyek: pratinjau harus memakai pilihan kotak centang saat ini.
            $conversation = new Conversation(['project_id' => $request->integer('project_id')]);
        }

        $data = $builder->memoryContext($conversation, $include);

        // Blok proyek (tujuan, tugas, percakapan sebelumnya) juga dikirim ke model, jadi ditampilkan.
        if (! empty($data['project_id']) && $project = Project::find($data['project_id'])) {
            $data['project'] = [
                'id' => $project->id,
                'title' => $project->title,
                'tasks' => $project->tasks()->count(),
                // Persis yang dikirim ke model (urut lama ke baru, sama seperti di sidebar).
                'task_list' => $builder->projectTasks($project->id)->reverse()->values()
                    ->map(fn ($t) => ['status' => $t->status, 'title' => $t->title]),
            ];
        }

        return response()->json(['data' => $data]);
    }

    /**
     * GET /api/conversations
     */
    public function index(): JsonResponse
    {
        $conversations = Conversation::query()
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get(['id', 'title', 'project_id', 'mode', 'share_token', 'updated_at'])
            ->map(fn (Conversation $conversation) => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'project_id' => $conversation->project_id,
                'mode' => $conversation->mode,
                'is_shared' => filled($conversation->share_token),
                'updated_at' => $conversation->updated_at,
            ]);

        return response()->json(['data' => $conversations]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'include_personal' => ['nullable', 'boolean'],
        ]);

        $conversation = Conversation::create($validated);

        return response()->json(['status' => 'created', 'data' => $conversation->fresh()], 201);
    }

    /**
     * GET /api/conversations/{id} — percakapan beserta seluruh pesannya.
     */
    public function show(Conversation $conversation): JsonResponse
    {
        return response()->json([
            'data' => $conversation,
            'messages' => $conversation->messages()->get(),
        ]);
    }

    public function update(Request $request, Conversation $conversation): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'project_id' => ['sometimes', 'nullable', 'integer', 'exists:projects,id'],
            'include_personal' => ['sometimes', 'boolean'],
        ]);

        $conversation->update($validated);

        return response()->json(['status' => 'updated', 'data' => $conversation]);
    }

    public function destroy(Conversation $conversation): JsonResponse
    {
        if ($conversation->opencode_session_id) {
            app(OpenCodeCliService::class)->deleteSession($conversation);
        }

        $conversation->delete();

        return response()->json(['status' => 'deleted']);
    }

    public function share(Conversation $conversation): JsonResponse
    {
        if (! $conversation->share_token) {
            $conversation->share_token = Str::random(48);
            $conversation->save();
        }

        return response()->json([
            'status' => 'shared',
            'url' => route('chat.shared', ['token' => $conversation->share_token]),
        ]);
    }

    public function unshare(Conversation $conversation): JsonResponse
    {
        $conversation->share_token = null;
        $conversation->save();

        return response()->json(['status' => 'unshared']);
    }

    public function shared(string $token)
    {
        $conversation = Conversation::query()
            ->where('share_token', $token)
            ->with(['project', 'messages'])
            ->firstOrFail();

        return response()->view('chat.shared', compact('conversation'));
    }

    /**
     * POST /api/chat/preview — konteks lengkap yang AKAN dikirim. Tidak memanggil AI.
     * Data disimulasikan dalam transaksi lalu di-rollback.
     */
    public function preview(Request $request, ChatService $chat, ProjectContextService $files): JsonResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:20000'],
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
            'edit_message_id' => ['nullable', 'integer'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'include_personal' => ['nullable', 'boolean'],
            'file_path' => ['nullable', 'string', 'max:500'],
            'use_tools' => ['nullable', 'boolean'],
        ]);

        DB::beginTransaction();
        try {
            $fileContext = null;
            if (! empty($validated['file_path'])) {
                $fileContent = $files->getFileContent($validated['file_path']);
                if ($fileContent === null) {
                    return response()->json(['status' => 'not_found', 'message' => 'File konteks tidak ditemukan.'], 404);
                }
                $fileContext = ['path' => $validated['file_path'], 'content' => $fileContent, 'sha256' => hash('sha256', $fileContent)];
            }

            $conversation = ! empty($validated['conversation_id'])
                ? Conversation::findOrFail($validated['conversation_id'])
                : Conversation::create([
                    'project_id' => $validated['project_id'] ?? null,
                    'include_personal' => (bool) ($validated['include_personal'] ?? false),
                ])->fresh();

            if (! empty($validated['edit_message_id'])) {
                $message = $conversation->messages()->whereKey($validated['edit_message_id'])->firstOrFail();
                $message->content = $validated['content'];
                $message->save();
                $conversation->messages()->where('id', '>', $message->id)->delete();
            } else {
                $conversation->messages()->create(['role' => 'user', 'content' => $validated['content']]);
            }

            $tools = empty($validated['use_tools'])
                ? []
                : app(ProjectFileTools::class)->definitions();

            $messages = $chat->buildContext($conversation, $fileContext, $tools);

            // Riwayat utuh dibanding riwayat yang benar-benar dikirim, plus rincian token.
            $estimator = app(TokenEstimator::class);
            $tokens = fn ($items) => collect($items)->sum(fn ($m) => $estimator->estimateText((string) data_get($m, 'content')) + 4);
            $systemTokens = $tokens(collect($messages)->where('role', 'system'));
            $historyTokens = $tokens(collect($messages)->where('role', '!=', 'system'));
            $toolTokens = empty($tools) ? 0 : $estimator->estimateText(json_encode($tools, JSON_UNESCAPED_UNICODE) ?: '');
            $saved = max(0, $tokens($conversation->messages()->get(['content'])) - $historyTokens);

            return response()->json(['data' => [
                'messages' => $messages,
                'saved_tokens' => $saved,
                'tools' => $tools,
                'tokens' => [
                    'system' => $systemTokens,
                    'history' => $historyTokens,
                    'tools' => $toolTokens,
                    'total' => $systemTokens + $historyTokens + $toolTokens + 2,
                ],
            ]]);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['status' => 'failed', 'message' => $e->getMessage()], 422);
        } finally {
            DB::rollBack();
        }
    }

    /**
     * POST /api/conversations/{id}/messages
     */
    public function send(Request $request, Conversation $conversation, ChatService $chat): JsonResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:20000'],
            'task_type' => ['nullable', Rule::in(self::TASK_TYPES)],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high'])],
            'model_id' => ['nullable', 'integer', 'exists:ai_models,id'],
            'file_path' => ['nullable', 'string', 'max:500'],
            'use_tools' => ['nullable', 'boolean'],
            'opencode_cli' => ['nullable', 'boolean'],
            'context' => ['nullable', 'array', 'max:400'],
            'context.*.role' => ['required', Rule::in(['system', 'user', 'assistant'])],
            'context.*.content' => ['required', 'string'],
        ]);

        set_time_limit(1200);
        $modelId = $validated['model_id'] ?? null;
        $useOpencode = (bool) ($validated['opencode_cli'] ?? false);
        $autoMode = ! $useOpencode && $modelId === null;

        try {
            $fileContext = null;
            if (! empty($validated['file_path'])) {
                $fileContent = app(ProjectContextService::class)->getFileContent($validated['file_path']);
                if ($fileContent === null) {
                    return response()->json(['status' => 'not_found', 'message' => 'File konteks tidak ditemukan.'], 404);
                }
                $fileContext = [
                    'path' => $validated['file_path'],
                    'content' => $fileContent,
                    'sha256' => hash('sha256', $fileContent),
                ];
            }

            $sendWithRouter = fn () => $chat->send(
                $conversation,
                $validated['content'],
                $validated['task_type'] ?? 'general',
                $validated['priority'] ?? 'normal',
                $modelId,
                $fileContext,
                (bool) ($validated['use_tools'] ?? false),
                $validated['context'] ?? null,
            );

            if ($useOpencode) {
                [$userMessage, $assistantMessage] = app(OpenCodeCliService::class)->send(
                    $conversation,
                    $validated['content'],
                    $fileContext,
                );
            } elseif ($autoMode) {
                try {
                    // Pilihan utama mode Otomatis: OpenCode CLI.
                    [$userMessage, $assistantMessage] = app(OpenCodeCliService::class)->send(
                        $conversation,
                        $validated['content'],
                        $fileContext,
                    );
                } catch (Throwable) {
                    // OpenCode CLI gagal: fallback ke ModelRouter (perilaku Otomatis sebelumnya).
                    [$userMessage, $assistantMessage] = $sendWithRouter();
                }
            } else {
                [$userMessage, $assistantMessage] = $sendWithRouter();
            }
        } catch (Throwable $e) {
            $prefix = $useOpencode
                ? 'OpenCode CLI gagal menjawab. '
                : ($modelId
                    ? 'Model yang dipilih gagal menjawab. Pilih model lain atau mode Otomatis. '
                    : 'Semua provider AI gagal menjawab. ');

            return response()->json([
                'status' => 'failed',
                'message' => $prefix.($this->friendlyError($e) ?? $this->safeError($e)),
            ], 502);
        }

        return response()->json([
            'status' => 'ok',
            'conversation' => ['id' => $conversation->id, 'title' => $conversation->title],
            'messages' => [$userMessage, $assistantMessage],
        ]);
    }

    public function editMessage(Request $request, Conversation $conversation, int $message, ChatService $chat): JsonResponse
    {
        set_time_limit(1200);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:20000'],
            'task_type' => ['nullable', Rule::in(self::TASK_TYPES)],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high'])],
            'model_id' => ['nullable', 'integer', 'exists:ai_models,id'],
            'file_path' => ['nullable', 'string', 'max:500'],
            'use_tools' => ['nullable', 'boolean'],
            'opencode_cli' => ['nullable', 'boolean'],
            'context' => ['nullable', 'array', 'max:400'],
            'context.*.role' => ['required', Rule::in(['system', 'user', 'assistant'])],
            'context.*.content' => ['required', 'string'],
        ]);

        if ($request->boolean('opencode_cli') || filled($conversation->opencode_session_id)) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Percakapan OpenCode CLI belum mendukung edit pesan. Mulai percakapan baru.',
            ], 422);
        }

        $userMessage = $conversation->messages()->whereKey($message)->firstOrFail();

        try {
            $fileContext = null;
            if (! empty($validated['file_path'])) {
                $fileContent = app(ProjectContextService::class)->getFileContent($validated['file_path']);
                if ($fileContent === null) {
                    return response()->json(['status' => 'not_found', 'message' => 'File konteks tidak ditemukan.'], 404);
                }
                $fileContext = ['path' => $validated['file_path'], 'content' => $fileContent, 'sha256' => hash('sha256', $fileContent)];
            }
            [$editedMessage, $assistantMessage] = $chat->editAndReply(
                $conversation,
                $userMessage,
                $validated['content'],
                $validated['task_type'] ?? 'general',
                $validated['priority'] ?? 'normal',
                $validated['model_id'] ?? null,
                $fileContext,
                (bool) ($validated['use_tools'] ?? false),
                $validated['context'] ?? null,
            );
        } catch (Throwable $e) {
            return response()->json(['status' => 'failed', 'message' => 'Gagal membuat ulang jawaban. '.($this->friendlyError($e) ?? $this->safeError($e))], 502);
        }

        return response()->json(['status' => 'ok', 'messages' => [$editedMessage, $assistantMessage]]);
    }

    /**
     * Pesan error provider bisa memuat URL beserta ?key=..., jadi disamarkan.
     */
    /**
     * POST /api/chat/files/read — membaca file proyek sebagai konteks Chat.
     */
    public function readFile(Request $request, ProjectContextService $files): JsonResponse
    {
        $validated = $request->validate(['path' => ['required', 'string', 'max:500']]);

        try {
            $content = $files->getFileContent($validated['path']);
            if ($content === null) {
                return response()->json(['status' => 'not_found'], 404);
            }

            return response()->json(['status' => 'ok', 'data' => [
                'path' => $validated['path'],
                'content' => $content,
                'sha256' => hash('sha256', $content),
            ]]);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['status' => 'failed', 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * PUT /api/chat/files/apply — dipanggil hanya setelah pengguna menyetujui perubahan.
     */
    public function applyFile(Request $request, ProjectContextService $files): JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'expected_sha256' => ['required', 'regex:/^[a-f0-9]{64}$/i'],
        ]);

        try {
            $current = $files->getFileContent($validated['path']);
            if ($current === null) {
                return response()->json(['status' => 'not_found'], 404);
            }

            if (! hash_equals(hash('sha256', $current), strtolower($validated['expected_sha256']))) {
                return response()->json([
                    'status' => 'conflict',
                    'message' => 'File berubah sejak terakhir dibaca. Baca ulang sebelum menerapkan perubahan.',
                ], 409);
            }

            $files->putFileContent($validated['path'], $validated['content']);

            return response()->json(['status' => 'applied', 'data' => [
                'path' => $validated['path'],
                'sha256' => hash('sha256', $validated['content']),
            ]]);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['status' => 'failed', 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Ubah error rate limit (429) provider menjadi pesan singkat yang bisa ditindaklanjuti.
     */
    protected function friendlyError(Throwable $e): ?string
    {
        $message = $e->getMessage();

        if (! str_contains($message, '(429)') && stripos($message, 'rate limit') === false) {
            return null;
        }

        $wait = preg_match('/try again in ([0-9.]+)s/i', $message, $m)
            ? ' Coba lagi dalam sekitar '.(int) ceil((float) $m[1]).' detik.'
            : '';

        return 'Batas pemakaian (rate limit) provider tercapai.'.$wait;
    }

    protected function safeError(Throwable $e): string
    {
        $message = preg_replace('/([?&]key=)[^&\s"\']+/i', '$1***', $e->getMessage());

        // Batas pemakaian provider (HTTP 429): tampilkan pesan ringkas beserta lama menunggu.
        if (str_contains((string) $message, '(429)') || stripos((string) $message, 'rate limit') !== false) {
            $wait = preg_match('/try again in ([0-9.]+)\s*s/i', (string) $message, $m)
                ? ' Coba lagi dalam sekitar '.(int) ceil((float) $m[1]).' detik.'
                : '';

            return 'Batas pemakaian (rate limit) provider tercapai.'.$wait;
        }

        return Str::limit((string) $message, 300);
    }
}
