<?php

namespace App\Modules\AIGateway\Contracts;

use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\DTO\AIResponse;

interface AIProviderInterface
{
    public function generate(AIRequest $request): AIResponse;

    public function supportsTools(): bool;

    public function name(): string;
}
