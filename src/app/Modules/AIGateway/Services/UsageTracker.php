<?php

namespace App\Modules\AIGateway\Services;

use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\DTO\AIResponse;
use App\Modules\AIResourceManager\Models\AIUsageLog;

class UsageTracker
{
    public function __construct(
        protected TokenEstimator $estimator
    ) {}

    /**
     * Catat hasil eksekusi AI yang berhasil.
     * Kejujuran Data:
     * - actual_tokens hanya diisi jika provider mengembalikan data resmi (source_type = 'actual').
     * - estimated_tokens selalu dihitung sebagai pembanding / fallback.
     */
    public function recordSuccess(
        AIRequest $request,
        AIResponse $response,
        ?int $providerId = null,
        ?int $modelId = null,
        bool $isFallback = false,
        int $extraEstimatedTokens = 0
    ): AIUsageLog {
        $estimatedPrompt = $this->estimator->estimateMessages($request->messages);
        $estimatedCompletion = $this->estimator->estimateText($response->content);
        $estimatedTotal = $estimatedPrompt + $estimatedCompletion + $extraEstimatedTokens;

        $hasActual = $response->actualTokens !== null && $response->sourceType === 'actual';

        return AIUsageLog::create([
            'provider_id' => $providerId,
            'model_id' => $modelId,
            'provider_name' => $response->provider,
            'model_key' => $response->model,
            'task_type' => $request->taskType,
            'priority' => $request->priority,
            'actual_tokens' => $hasActual ? $response->actualTokens : null,
            'estimated_tokens' => $estimatedTotal,
            'source_type' => $hasActual ? 'actual' : 'estimated',
            'prompt_tokens' => $hasActual ? $response->promptTokens : null,
            'completion_tokens' => $hasActual ? $response->completionTokens : null,
            'latency_ms' => $response->latencyMs,
            'is_fallback' => $isFallback,
            'status' => 'success',
            'error_message' => null,
            'conversation_id' => $request->metadata['conversation_id'] ?? null,
        ]);
    }

    /**
     * Catat kegagalan request AI (actual_tokens selalu null karena provider tidak merespons sukses).
     */
    public function recordFailure(
        AIRequest $request,
        string $providerName,
        ?string $modelKey,
        int $latencyMs,
        string $errorMessage,
        ?int $providerId = null,
        ?int $modelId = null,
        bool $isFallback = false
    ): AIUsageLog {
        $estimatedPrompt = $this->estimator->estimateMessages($request->messages);

        return AIUsageLog::create([
            'provider_id' => $providerId,
            'model_id' => $modelId,
            'provider_name' => $providerName,
            'model_key' => $modelKey,
            'task_type' => $request->taskType,
            'priority' => $request->priority,
            'actual_tokens' => null,
            'estimated_tokens' => $estimatedPrompt,
            'source_type' => 'estimated',
            'prompt_tokens' => null,
            'completion_tokens' => null,
            'latency_ms' => $latencyMs,
            'is_fallback' => $isFallback,
            'status' => 'failed',
            'error_message' => $this->redact($errorMessage),
            'conversation_id' => $request->metadata['conversation_id'] ?? null,
        ]);
    }

    /**
     * Samarkan kredensial yang bisa ikut tercetak di pesan error provider
     * (mis. URL Gemini memakai ?key=..., atau header Bearer) sebelum disimpan ke database.
     */
    protected function redact(string $message): string
    {
        $patterns = [
            '/([?&]key=)[^&\s"\']+/i' => '$1***',
            '/(Bearer\s+)[A-Za-z0-9._\-]+/i' => '$1***',
            '/\b(?:sk-[A-Za-z0-9_\-]{8,}|oc_sk_[A-Za-z0-9_\-]+|AIza[A-Za-z0-9_\-]{10,}|gsk_[A-Za-z0-9_\-]{8,})/' => '***',
        ];

        $clean = preg_replace(array_keys($patterns), array_values($patterns), $message) ?? $message;

        return mb_substr($clean, 0, 2000);
    }
}