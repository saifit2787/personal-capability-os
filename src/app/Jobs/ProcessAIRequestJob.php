<?php

namespace App\Jobs;

use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\Services\ModelRouter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ProcessAIRequestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(
        public string $jobId,
        public array $messages,
        public string $taskType = 'general',
        public string $priority = 'normal',
        public ?string $model = null,
        public ?float $temperature = null,
        public ?int $maxTokens = null,
    ) {}

    public function handle(ModelRouter $router): void
    {
        $cacheKey = $this->cacheKey();

        // Tandai sedang diproses
        Cache::put($cacheKey, [
            'job_id' => $this->jobId,
            'status' => 'processing',
            'updated_at' => now()->toIso8601String(),
        ], now()->addHours(2));

        try {
            $aiRequest = new AIRequest(
                messages: $this->messages,
                taskType: $this->taskType,
                priority: $this->priority,
                model: $this->model,
                temperature: $this->temperature,
                maxTokens: $this->maxTokens,
            );

            $response = $router->dispatch($aiRequest);

            Cache::put($cacheKey, [
                'job_id' => $this->jobId,
                'status' => 'completed',
                'provider' => $response->provider,
                'model' => $response->model,
                'content' => $response->content,
                'usage' => [
                    'source_type' => $response->sourceType,
                    'actual_tokens' => $response->actualTokens,
                    'prompt_tokens' => $response->promptTokens,
                    'completion_tokens' => $response->completionTokens,
                ],
                'latency_ms' => $response->latencyMs,
                'updated_at' => now()->toIso8601String(),
            ], now()->addHours(2));
        } catch (Throwable $e) {
            Cache::put($cacheKey, [
                'job_id' => $this->jobId,
                'status' => 'failed',
                'message' => $e->getMessage(),
                'updated_at' => now()->toIso8601String(),
            ], now()->addHours(2));

            throw $e;
        }
    }

    protected function cacheKey(): string
    {
        return "ai_job:{$this->jobId}";
    }
}