<?php

namespace App\Modules\AIGateway\Providers;

use App\Modules\AIGateway\Contracts\AIProviderInterface;
use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\DTO\AIResponse;
use App\Modules\AIGateway\Exceptions\ProviderHttpException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Adapter generik untuk semua layanan yang memakai format "OpenAI Chat Completions"
 * (POST {base_url}/chat/completions dengan header Bearer). Contoh: Groq, Cloudflare
 * Workers AI, NVIDIA NIM, Z.AI, Cohere (endpoint compat), Kilo, dan banyak lainnya.
 *
 * Menambah provider baru dengan format ini TIDAK perlu class baru: cukup entri
 * 'driver' => 'openai_compatible' di config/ai.php.
 */
class OpenAICompatibleProvider implements AIProviderInterface
{
    public function __construct(
        protected string $providerName,
        protected array $config,
    ) {}

    public function name(): string
    {
        return $this->providerName;
    }

    public function supportsTools(): bool
    {
        return true;
    }

    public function generate(AIRequest $request): AIResponse
    {
        $apiKey = $this->config['api_key'] ?? null;

        if (! $apiKey) {
            throw new RuntimeException(strtoupper($this->providerName).'_API_KEY belum diset di file .env.');
        }

        $baseUrl = rtrim($this->config['base_url'] ?? '', '/');

        if ($baseUrl === '') {
            throw new RuntimeException("base_url provider [{$this->providerName}] belum diset di config/ai.php.");
        }

        $model = $request->model ?? $this->config['model'] ?? null;

        if (! $model) {
            throw new RuntimeException("Model untuk provider [{$this->providerName}] belum diset.");
        }

        $payload = [
            'model' => $model,
            'messages' => $request->messages,
        ];

        if ($request->tools !== []) {
            $payload['tools'] = $request->tools;
            $payload['tool_choice'] = 'auto';
        }

        if ($request->temperature !== null) {
            $payload['temperature'] = $request->temperature;
        }

        if ($request->maxTokens !== null) {
            $payload['max_tokens'] = $request->maxTokens;
        }

        $start = hrtime(true);

        $response = Http::withToken($apiKey)
            ->timeout((int) ($this->config['timeout'] ?? 60))
            ->acceptJson()
            ->post("{$baseUrl}/chat/completions", $payload);

        $latencyMs = (int) round((hrtime(true) - $start) / 1_000_000);

        if ($response->failed()) {
            throw ProviderHttpException::fromResponse($this->providerName, $response);
        }

        $data = $response->json();
        $usage = $data['usage'] ?? [];
        $hasActual = isset($usage['total_tokens']);

        return new AIResponse(
            provider: $this->providerName,
            model: $data['model'] ?? $model,
            content: $data['choices'][0]['message']['content'] ?? '',
            actualTokens: $hasActual ? (int) $usage['total_tokens'] : null,
            estimatedTokens: 0,
            sourceType: $hasActual ? 'actual' : 'estimated',
            promptTokens: (int) ($usage['prompt_tokens'] ?? 0),
            completionTokens: (int) ($usage['completion_tokens'] ?? 0),
            latencyMs: $latencyMs,
            raw: $data,
            toolCalls: $data['choices'][0]['message']['tool_calls'] ?? [],
        );
    }
}
