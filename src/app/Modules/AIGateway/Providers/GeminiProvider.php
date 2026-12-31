<?php

namespace App\Modules\AIGateway\Providers;

use App\Modules\AIGateway\Contracts\AIProviderInterface;
use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\DTO\AIResponse;
use App\Modules\AIGateway\Exceptions\ProviderHttpException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiProvider implements AIProviderInterface
{
    public function __construct(
        protected array $config
    ) {}

    public function name(): string
    {
        return 'gemini';
    }

    public function supportsTools(): bool
    {
        return false;
    }

    public function generate(AIRequest $request): AIResponse
    {
        $apiKey = $this->config['api_key'] ?? null;

        if (! $apiKey) {
            throw new RuntimeException('GEMINI_API_KEY belum diset di file .env.');
        }

        $model = $request->model ?? $this->config['model'] ?? 'gemini-3.5-flash-lite';
        $baseUrl = rtrim($this->config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta', '/');
        $timeout = (int) ($this->config['timeout'] ?? 60);

        $contents = [];
        $systemInstruction = null;

        foreach ($request->messages as $message) {
            $role = $message['role'] ?? 'user';
            $content = $message['content'] ?? '';
            $parts = $this->contentParts($content);

            if ($role === 'system') {
                $systemInstruction = [
                    'parts' => $parts,
                ];

                continue;
            }

            $contents[] = [
                'role' => $role === 'assistant' ? 'model' : 'user',
                'parts' => $parts,
            ];
        }

        $payload = ['contents' => $contents];

        if ($systemInstruction) {
            $payload['systemInstruction'] = $systemInstruction;
        }

        if ($request->temperature !== null || $request->maxTokens !== null) {
            $payload['generationConfig'] = array_filter([
                'temperature' => $request->temperature,
                'maxOutputTokens' => $request->maxTokens,
            ], fn ($v) => $v !== null);
        }

        $url = "{$baseUrl}/models/{$model}:generateContent?key={$apiKey}";
        $start = hrtime(true);

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->post($url, $payload);

        $latencyMs = (int) round((hrtime(true) - $start) / 1_000_000);

        if ($response->failed()) {
            throw ProviderHttpException::fromResponse('Gemini', $response);
        }

        $data = $response->json();
        $usage = $data['usageMetadata'] ?? [];
        $hasActual = isset($usage['totalTokenCount']);

        return new AIResponse(
            provider: $this->name(),
            model: $model,
            content: $data['candidates'][0]['content']['parts'][0]['text'] ?? '',
            actualTokens: $hasActual ? (int) $usage['totalTokenCount'] : null,
            estimatedTokens: 0,
            sourceType: $hasActual ? 'actual' : 'estimated',
            promptTokens: (int) ($usage['promptTokenCount'] ?? 0),
            completionTokens: (int) ($usage['candidatesTokenCount'] ?? 0),
            latencyMs: $latencyMs,
            raw: $data,
        );
    }

    /**
     * Ubah konten pesan (string atau multimodal OpenAI-style) menjadi parts Gemini.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function contentParts(mixed $content): array
    {
        if (! is_array($content)) {
            return [['text' => (string) $content]];
        }

        $parts = [];
        foreach ($content as $part) {
            $type = $part['type'] ?? null;

            if ($type === 'text') {
                $parts[] = ['text' => (string) ($part['text'] ?? '')];
            } elseif ($type === 'image_url') {
                $url = (string) ($part['image_url']['url'] ?? $part['url'] ?? '');
                if (preg_match('#^data:([^;]+);base64,(.+)$#s', $url, $match)) {
                    $parts[] = [
                        'inline_data' => [
                            'mime_type' => $match[1],
                            'data' => $match[2],
                        ],
                    ];
                }
            }
        }

        return $parts !== [] ? $parts : [['text' => '']];
    }
}
