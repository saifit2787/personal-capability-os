<?php

namespace App\Modules\AIGateway\DTO;

readonly class AIRequest
{
    public function __construct(
        public array $messages,
        public string $taskType = 'general',
        public string $priority = 'normal', // low | normal | high
        public ?string $model = null,
        public ?float $temperature = null,
        public ?int $maxTokens = null,
        public array $metadata = [],
        public array $tools = [],
    ) {}
}
