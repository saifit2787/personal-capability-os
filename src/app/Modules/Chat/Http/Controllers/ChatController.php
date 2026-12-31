<?php

namespace App\Modules\Chat\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AIGateway\Services\ChatTools;
use App\Modules\AIGateway\Services\ModelRouter;
use App\Modules\AIGateway\Services\TokenEstimator;
use App\Modules\Chat\Models\ChatAttachment;
use App\Modules\Chat\Models\Conversation;
use App\Modules\Chat\Services\AttachmentService;
use App\Modules\Chat\Services\ChatService;
use App\Modules\Chat\Services\ContextBuilder;
use App\Modules\Chat\Services\OpenCodeCliService;
use App\Modules\Projects\Models\Project;
use App\Services\ProjectContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ChatController extends Controller
{
    private const TASK_TYPES = ['general', 'coding', 'summary', 'analysis', 'architecture', 'classification', 'tagging'];

    public function __construct(protected AttachmentService $attachments) {}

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
            'messages' => $conversation->messages()->with('attachments')->get(),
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

        $this->attachments->deleteForConversation($conversation);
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
            'content' => ['nullable', 'string', 'max:20000'],
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
            'edit_message_id' => ['nullable', 'integer'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'include_personal' => ['nullable', 'boolean'],
            'file_path' => ['nullable', 'string', 'max:500'],
            'use_tools' => ['nullable', 'boolean'],
            'attachment_ids' => ['nullable', 'array', 'max:'.(int) config('chat.attachments.max_files', 5)],
            'attachment_ids.*' => ['integer'],
        ]);

        $content = (string) ($validated['content'] ?? '');
        $attachmentIds = $validated['attachment_ids'] ?? [];
        if (trim($content) === '' && $attachmentIds === []) {
            return response()->json(['status' => 'failed', 'message' => 'Tulis pesan atau lampirkan file terlebih dahulu.'], 422);
        }

        DB::beginTransaction();
        try {
            $conversation = ! empty($validated['conversation_id'])
                ? Conversation::findOrFail($validated['conversation_id'])
                : null;

            $attachments = $this->attachments->resolve(
                $attachmentIds,
                $conversation,
                ! empty($validated['edit_message_id']) ? (int) $validated['edit_message_id'] : null,
            );

            $fileContext = null;
            if (! empty($validated['file_path'])) {
                $fileContent = $files->getFileContent($validated['file_path']);
                if ($fileContent === null) {
                    return response()->json(['status' => 'not_found', 'message' => 'File konteks tidak ditemukan.'], 404);
                }
                $fileContext = ['path' => $validated['file_path'], 'content' => $fileContent, 'sha256' => hash('sha256', $fileContent)];
            }

            if ($conversation === null) {
                $conversation = Conversation::create([
                    'project_id' => $validated['project_id'] ?? null,
                    'include_personal' => (bool) ($validated['include_personal'] ?? false),
                ])->fresh();
            }

            if (! empty($validated['edit_message_id'])) {
                $message = $conversation->messages()->whereKey($validated['edit_message_id'])->firstOrFail();
                $message->content = $content;
                $message->save();
                $conversation->messages()->where('id', '>', $message->id)->delete();
            } else {
                $conversation->messages()->create(['role' => 'user', 'content' => $content]);
            }

            $tools = empty($validated['use_tools'])
                ? []
                : app(ChatTools::class)->definitions();

            $messages = $chat->buildContext($conversation, $fileContext, $tools, $attachments);

            // Riwayat utuh dibanding riwayat yang benar-benar dikirim, plus rincian token.
            $estimator = app(TokenEstimator::class);
            $tokens = function ($items) use ($estimator) {
                $total = 0;
                foreach ($items as $m) {
                    $itemContent = data_get($m, 'content');
                    if (is_array($itemContent)) {
                        foreach ($itemContent as $part) {
                            $total += ($part['type'] ?? null) === 'image_url'
                                ? 512
                                : $estimator->estimateText((string) ($part['text'] ?? ''));
                        }
                    } else {
                        $total += $estimator->estimateText((string) $itemContent);
                    }
                    $total += 4;
                }

                return $total;
            };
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
            'content' => ['nullable', 'string', 'max:20000'],
            'task_type' => ['nullable', Rule::in(self::TASK_TYPES)],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high'])],
            'model_id' => ['nullable', 'integer', 'exists:ai_models,id'],
            'file_path' => ['nullable', 'string', 'max:500'],
            'use_tools' => ['nullable', 'boolean'],
            'opencode_cli' => ['nullable', 'boolean'],
            'attachment_ids' => ['nullable', 'array', 'max:'.(int) config('chat.attachments.max_files', 5)],
            'attachment_ids.*' => ['integer'],
            'context' => ['nullable', 'array', 'max:400'],
            'context.*.role' => ['required', Rule::in(['system', 'user', 'assistant'])],
            'context.*.content' => ['required', 'string'],
        ]);

        set_time_limit(1200);
        $content = (string) ($validated['content'] ?? '');
        $modelId = $validated['model_id'] ?? null;
        $useOpencode = (bool) ($validated['opencode_cli'] ?? false);
        $useTools = (bool) ($validated['use_tools'] ?? false);
        $autoMode = ! $useOpencode && $modelId === null;

        try {
            $attachments = $this->attachments->resolve($validated['attachment_ids'] ?? [], $conversation);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'failed', 'message' => $e->getMessage()], 422);
        }

        if (trim($content) === '' && $attachments === []) {
            return response()->json(['status' => 'failed', 'message' => 'Tulis pesan atau lampirkan file terlebih dahulu.'], 422);
        }

        $hasImages = collect($attachments)->contains(fn (ChatAttachment $a) => $a->isImage());

        if ($useOpencode && $hasImages) {
            return response()->json([
                'status' => 'failed',
                'message' => 'OpenCode CLI belum mendukung lampiran gambar. Pilih model lain atau mode Otomatis.',
            ], 422);
        }

        $attachmentsText = $hasImages ? '' : $this->attachments->contextBlock($attachments);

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
                $content,
                $validated['task_type'] ?? 'general',
                $validated['priority'] ?? 'normal',
                $modelId,
                $fileContext,
                $useTools,
                $validated['context'] ?? null,
                $attachments,
            );

            if ($useOpencode) {
                [$userMessage, $assistantMessage] = app(OpenCodeCliService::class)->send(
                    $conversation,
                    $content,
                    $fileContext,
                    $attachmentsText,
                );
            } elseif ($autoMode && ! $useTools && ! $hasImages) {
                try {
                    // Pilihan utama mode Otomatis: OpenCode CLI.
                    [$userMessage, $assistantMessage] = app(OpenCodeCliService::class)->send(
                        $conversation,
                        $content,
                        $fileContext,
                        $attachmentsText,
                    );
                } catch (Throwable) {
                    // OpenCode CLI gagal: fallback ke ModelRouter (perilaku Otomatis sebelumnya).
                    [$userMessage, $assistantMessage] = $sendWithRouter();
                }
            } else {
                // Model spesifik, mode Otomatis dengan tools, atau ada gambar: OpenCode CLI tidak
                // menerima tool PCOS/gambar, jadi langsung ke ModelRouter.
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

        $this->attachments->syncForMessage($userMessage, $conversation, $attachments);
        $userMessage->load('attachments');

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
            'content' => ['nullable', 'string', 'max:20000'],
            'task_type' => ['nullable', Rule::in(self::TASK_TYPES)],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high'])],
            'model_id' => ['nullable', 'integer', 'exists:ai_models,id'],
            'file_path' => ['nullable', 'string', 'max:500'],
            'use_tools' => ['nullable', 'boolean'],
            'opencode_cli' => ['nullable', 'boolean'],
            'attachment_ids' => ['nullable', 'array', 'max:'.(int) config('chat.attachments.max_files', 5)],
            'attachment_ids.*' => ['integer'],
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

        $content = (string) ($validated['content'] ?? '');
        $userMessage = $conversation->messages()->whereKey($message)->firstOrFail();

        try {
            $attachments = $this->attachments->resolve(
                $validated['attachment_ids'] ?? [],
                $conversation,
                $userMessage->id,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'failed', 'message' => $e->getMessage()], 422);
        }

        if (trim($content) === '' && $attachments === []) {
            return response()->json(['status' => 'failed', 'message' => 'Tulis pesan atau lampirkan file terlebih dahulu.'], 422);
        }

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
                $content,
                $validated['task_type'] ?? 'general',
                $validated['priority'] ?? 'normal',
                $validated['model_id'] ?? null,
                $fileContext,
                (bool) ($validated['use_tools'] ?? false),
                $validated['context'] ?? null,
                $attachments,
            );
        } catch (Throwable $e) {
            return response()->json(['status' => 'failed', 'message' => 'Gagal membuat ulang jawaban. '.($this->friendlyError($e) ?? $this->safeError($e))], 502);
        }

        $this->attachments->syncForMessage($editedMessage, $conversation, $attachments);
        $editedMessage->load('attachments');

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
     * POST /api/chat/attachments — unggah lampiran (gambar atau dokumen) untuk pesan chat.
     */
    public function uploadAttachment(Request $request): JsonResponse
    {
        $maxKb = (int) config('chat.attachments.max_size_kb', 10240);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:'.$maxKb],
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
        ], [
            'file.required' => 'Pilih file yang akan dilampirkan.',
            'file.max' => 'Ukuran file melebihi batas '.$maxKb.' KB.',
        ]);

        try {
            $attachment = $this->attachments->store(
                $request->file('file'),
                isset($validated['conversation_id']) ? (int) $validated['conversation_id'] : null,
            );
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json(['status' => 'failed', 'message' => $e->getMessage()], 422);
        }

        return response()->json(['status' => 'ok', 'data' => $attachment], 201);
    }

    /**
     * DELETE /api/chat/attachments/{attachment} — batalkan lampiran yang belum dikirim.
     */
    public function deleteAttachment(ChatAttachment $attachment): JsonResponse
    {
        if ($attachment->message_id !== null) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Lampiran sudah terkirim. Hapus lewat edit pesan.',
            ], 422);
        }

        $attachment->delete();

        return response()->json(['status' => 'deleted']);
    }

    /**
     * GET /chat/attachments/{attachment} — tampilkan/unduh lampiran (wajib login).
     */
    public function downloadAttachment(ChatAttachment $attachment)
    {
        $disk = Storage::disk($this->attachments->disk());

        if (! $disk->exists($attachment->path)) {
            abort(404);
        }

        $mime = $attachment->mime ?: 'application/octet-stream';
        $inline = $attachment->isImage() || in_array($mime, ['application/pdf', 'text/plain'], true);
        $filename = str_replace(['"', "\r", "\n"], '', $attachment->original_name);

        return response()->file($disk->path($attachment->path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment')
                .'; filename="'.$filename.'"; filename*=UTF-8\'\''.rawurlencode($attachment->original_name),
        ]);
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
