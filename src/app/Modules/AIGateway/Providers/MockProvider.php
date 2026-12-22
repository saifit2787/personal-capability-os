<?php

namespace App\Modules\AIGateway\Providers;

use App\Modules\AIGateway\Contracts\AIProviderInterface;
use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\DTO\AIResponse;

class MockProvider implements AIProviderInterface
{
    public function supportsTools(): bool { return false; }

    public function name(): string
    {
        return 'mock';
    }

    public function generate(AIRequest $request): AIResponse
    {
        $last = collect($request->messages)->where('role', 'user')->last();
        $prompt = $last['content'] ?? '';

        return new AIResponse(
            provider: $this->name(),
            model: $request->model ?? 'mock-model',
            content: '[MOCK] Echo: ' . mb_substr($prompt, 0, 200),
            actualTokens: null,
            sourceType: 'estimated',
            latencyMs: 1,
        );
    }
}
