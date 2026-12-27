<?php

namespace App\Modules\AIGateway\Providers;

use App\Modules\AIGateway\Contracts\AIProviderInterface;
use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\DTO\AIResponse;
use App\Modules\AIGateway\Exceptions\ProviderHttpException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenRouterProvider implements AIProviderInterface
{
    public function __construct(
        protected array $config
    ) {}

    public function name(): string
    {
        return 'openrouter';
    }

    public function supportsTools(): bool
    {
        return true;
    }

    public function generate(AIRequest $request): AIResponse
    {
        $apiKey = $this->config['api_key'] ?? null;

        if (! $apiKey) {
            throw new RuntimeException('OPENROUTER_API_KEY belum diset di file .env.');
        }

        $model = $request->model ?? $this->config['model'] ?? 'nvidia/nemotron-3.5-lightning:free';
        $baseUrl = rtrim($this->config['base_url'] ?? 'https://openrouter.ai/api/v1', '/');
        $timeout = (int) ($this->config['timeout'] ?? 60);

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
            ->timeout($timeout)
            ->acceptJson()
            ->post("{$baseUrl}/chat/completions", $payload);

        $latencyMs = (int) round((hrtime(true) - $start) / 1_000_000);

        if ($response->failed()) {
            throw ProviderHttpException::fromResponse('OpenRouter', $response);
        }

        $data = $response->json();
        $usage = $data['usage'] ?? [];
        $hasActual = isset($usage['total_tokens']);

        return new AIResponse(
            provider: $this->name(),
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
