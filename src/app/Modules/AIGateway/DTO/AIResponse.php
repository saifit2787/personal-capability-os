<?php

namespace App\Modules\AIGateway\DTO;

readonly class AIResponse
{
    public function __construct(
        public string $provider,
        public string $model,
        public string $content,
        public ?int $actualTokens = null,     // null jika provider tidak mengembalikan data resmi
        public int $estimatedTokens = 0,      // diisi oleh TokenEstimator
        public string $sourceType = 'estimated', // actual | estimated
        public int $promptTokens = 0,
        public int $completionTokens = 0,
        public int $latencyMs = 0,
        public array $raw = [],
        public array $toolCalls = [],
    ) {}
}
