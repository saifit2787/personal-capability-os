<?php

namespace App\Modules\Chat\Services;

use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\Services\ModelRouter;
use App\Modules\AIGateway\Services\TokenEstimator;
use App\Modules\Chat\Models\Conversation;
use App\Modules\Chat\Models\Message;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ChatService
{
    private const HISTORY_FETCH_LIMIT = 200;

    public function __construct(
        protected ModelRouter $router,
        protected TokenEstimator $estimator,
        protected ContextBuilder $contextBuilder,
    ) {}

    /**
     * Simpan pesan user, minta jawaban lewat AI Gateway, simpan jawabannya.
     *
     * Konteks selalu dirakit ulang dari database dan dikirim utuh ke model yang
     * menjawab. Jika router berpindah provider (fallback), model baru menerima
     * riwayat yang sama, sehingga percakapan berlanjut tanpa putus.
     *
     * @return array{0: Message, 1: Message} [pesan user, pesan assistant]
     */
    public function send(
        Conversation $conversation,
        string $content,
        string $taskType = 'general',
        string $priority = 'normal',
        ?int $modelId = null,
    ): array {
        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $content,
            'estimated_tokens' => $this->estimator->estimateText($content),
        ]);

        try {
            $response = $this->router->dispatch(new AIRequest(
                messages: $this->buildContext($conversation),
                taskType: $taskType,
                priority: $priority,
                metadata: array_filter([
                    'conversation_id' => $conversation->id,
                    'pin_model_id' => $modelId, // null = otomatis (router memilih + fallback)
                ]),
            ));

            if (trim($response->content) === '') {
                throw new RuntimeException('Model mengembalikan jawaban kosong.');
            }
        } catch (Throwable $e) {
            // Jangan tinggalkan pesan user tanpa jawaban: dua pesan "user" berurutan
            // membuat sebagian provider menolak request berikutnya.
            $userMessage->delete();

            throw $e;
        }

        $assistantMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $response->content,
            'provider_name' => $response->provider,
            'model_key' => $response->model,
            'actual_tokens' => $response->actualTokens,
            'estimated_tokens' => $response->estimatedTokens > 0
                ? $response->estimatedTokens
                : $this->estimator->estimateText($response->content),
            'latency_ms' => $response->latencyMs,
        ]);

        if (blank($conversation->title)) {
            $conversation->title = Str::limit(trim(preg_replace('/\s+/', ' ', $content)), 60);
        }
        $conversation->touch(); // naikkan ke atas daftar (menyimpan title juga)

        return [$userMessage, $assistantMessage];
    }

    /**
     * Rakit daftar messages: system prompt + riwayat terbaru yang muat di anggaran token.
     */
    public function buildContext(Conversation $conversation): array
    {
        $memory = $this->contextBuilder->memoryContext($conversation);
        $systemText = (string) config('chat.system_prompt');

        if (! empty($memory['items'])) {
            $systemText .= "\n\n" . $this->contextBuilder->render($memory);
        }

        $system = ['role' => 'system', 'content' => $systemText];
        $budget = (int) config('chat.max_context_tokens', 6000);
        $used = $this->estimator->estimateText($system['content']) + 4;

        $history = Message::query()
            ->where('conversation_id', $conversation->id)
            ->orderByDesc('id')
            ->limit(self::HISTORY_FETCH_LIMIT)
            ->get(['role', 'content']);

        $selected = [];

        foreach ($history as $message) {
            $cost = $this->estimator->estimateText($message->content) + 4;

            // Pesan terbaru (pertanyaan saat ini) selalu ikut, walau panjang.
            if (! empty($selected) && $used + $cost > $budget) {
                break;
            }

            $selected[] = ['role' => $message->role, 'content' => $message->content];
            $used += $cost;
        }

        $selected = array_reverse($selected);

        // Beberapa provider (mis. Gemini) mewajibkan giliran pertama berasal dari user.
        while (! empty($selected) && $selected[0]['role'] !== 'user') {
            array_shift($selected);
        }

        return array_merge([$system], $selected);
    }
}
