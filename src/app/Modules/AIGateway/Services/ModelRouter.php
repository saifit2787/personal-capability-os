<?php

namespace App\Modules\AIGateway\Services;

use App\Modules\AIGateway\Contracts\AIProviderInterface;
use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\DTO\AIResponse;
use App\Modules\AIGateway\Providers\GeminiProvider;
use App\Modules\AIGateway\Providers\MockProvider;
use App\Modules\AIGateway\Providers\OpenAICompatibleProvider;
use App\Modules\AIGateway\Providers\OpenAIProvider;
use App\Modules\AIGateway\Providers\OpenCodeProvider;
use App\Modules\AIGateway\Providers\OpenRouterProvider;
use App\Modules\AIResourceManager\Services\BudgetAllocator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class ModelRouter
{
    public function __construct(
        protected BudgetAllocator $budgetAllocator,
        protected UsageTracker $usageTracker,
        protected TokenEstimator $tokenEstimator,
    ) {}

    /**
     * Tentukan daftar kandidat provider/model terurut sesuai taskType, priority, dan mode anggaran.
     */
    public function resolve(string $taskType = 'general', string $priority = 'normal', int $estimatedTokens = 0): array
    {
        // Mode mock: lewati DB & API eksternal (untuk dev tanpa API key)
        if (config('ai.default') === 'mock') {
            return [[
                'provider_id' => null,
                'provider_name' => 'mock',
                'model_id' => null,
                'model_key' => 'mock-model',
                'capability_tier' => 'standard',
                'is_free' => true,
            ]];
        }

        $mode = $this->budgetAllocator->currentMode();
        $allowPaid = $this->budgetAllocator->allowPaidModels($priority, $mode);

        $preferredTiers = match ($taskType) {
            'summary', 'classification', 'tagging' => ['lightweight', 'standard'],
            'coding', 'architecture', 'analysis' => ['coding', 'reasoning', 'standard'],
            default => ['standard', 'lightweight'],
        };

        $candidates = DB::table('ai_models')
            ->join('ai_providers', 'ai_models.provider_id', '=', 'ai_providers.id')
            ->where('ai_providers.is_active', true)
            ->where('ai_models.is_active', true)
            ->where('ai_providers.type', 'api')
            ->when(! $allowPaid, fn ($q) => $q->where('ai_models.is_free', true))
            ->select([
                'ai_providers.id as provider_id',
                'ai_providers.name as provider_name',
                'ai_providers.priority as provider_priority',
                'ai_models.id as model_id',
                'ai_models.model_key',
                'ai_models.capability_tier',
                'ai_models.is_free',
            ])
            ->get()
            ->sortBy(function ($row) use ($preferredTiers, $mode) {
                $tierRank = array_search($row->capability_tier, $preferredTiers, true);
                $tierScore = $tierRank === false ? 99 : $tierRank;

                // Pada mode warning/restricted/critical, utamakan model gratis
                $costPenalty = ($mode !== BudgetAllocator::MODE_NORMAL && ! $row->is_free) ? 50 : 0;

                // Provider default (AI_DEFAULT_PROVIDER) selalu dicoba lebih dulu
                $defaultBonus = $row->provider_name === config('ai.default') ? -10000 : 0;

                return $defaultBonus + ($tierScore * 100) + ($costPenalty * 10) + $row->provider_priority;
            })
            ->values()
            ->all();

        if (! empty($candidates)) {
            return array_map(fn ($row) => (array) $row, $candidates);
        }

        // Fallback ke config/ai.php jika tabel ai_providers/ai_models belum diisi seeder.
        // Provider default (AI_DEFAULT_PROVIDER) dicoba pertama, lalu sisanya sesuai AI_FALLBACK_ORDER.
        $fallbackOrder = array_values(array_unique(array_merge(
            [config('ai.default')],
            config('ai.fallback_order', ['openrouter', 'gemini', 'opencode']),
        )));

        return array_map(fn (string $name) => [
            'provider_id' => null,
            'provider_name' => $name,
            'model_id' => null,
            'model_key' => config("ai.providers.{$name}.model"),
            'capability_tier' => 'standard',
            'is_free' => true,
        ], array_filter(array_map('trim', $fallbackOrder)));
    }

    /**
     * Kandidat tunggal untuk model yang dipilih manual. Anggaran harian tetap dihormati.
     */
    protected function resolvePinned(int $modelId, string $priority): array
    {
        $row = DB::table('ai_models')
            ->join('ai_providers', 'ai_models.provider_id', '=', 'ai_providers.id')
            ->where('ai_models.id', $modelId)
            ->where('ai_models.is_active', true)
            ->where('ai_providers.is_active', true)
            ->select([
                'ai_providers.id as provider_id',
                'ai_providers.name as provider_name',
                'ai_providers.priority as provider_priority',
                'ai_models.id as model_id',
                'ai_models.model_key',
                'ai_models.capability_tier',
                'ai_models.is_free',
            ])
            ->first();

        if (! $row) {
            throw new InvalidArgumentException('Model yang dipilih tidak ditemukan atau tidak aktif.');
        }

        $mode = $this->budgetAllocator->currentMode();

        if (! $row->is_free && ! $this->budgetAllocator->allowPaidModels($priority, $mode)) {
            throw new InvalidArgumentException('Anggaran token harian sedang membatasi model berbayar. Pilih model gratis atau mode Otomatis.');
        }

        return [(array) $row];
    }

    /**
     * Eksekusi AIRequest melalui kandidat terbaik + auto-fallback + pencatatan UsageTracker.
     */
    public function dispatch(AIRequest $request): AIResponse
    {
        $estimatedTokens = $this->tokenEstimator->estimateMessages($request->messages);

        // Model dipilih manual (mis. dari UI chat): tanpa fallback, supaya jawaban benar-benar dari model itu.
        $pinnedId = $request->metadata['pin_model_id'] ?? null;
        $candidates = $pinnedId
            ? $this->resolvePinned((int) $pinnedId, $request->priority)
            : $this->resolve($request->taskType, $request->priority, $estimatedTokens);

        if (empty($candidates)) {
            throw new InvalidArgumentException('Tidak ada kandidat provider AI yang tersedia.');
        }

        $lastException = null;

        foreach ($candidates as $index => $candidate) {
            $isFallback = $index > 0;
            $providerName = $candidate['provider_name'];
            $modelKey = $request->model ?? $candidate['model_key'];
            $start = hrtime(true);

            try {
                $adapter = $this->makeProvider($providerName);
                $providerTools = $adapter->supportsTools() ? $request->tools : [];

                $routedRequest = new AIRequest(
                    messages: $request->messages,
                    taskType: $request->taskType,
                    priority: $request->priority,
                    model: $modelKey,
                    temperature: $request->temperature,
                    maxTokens: $request->maxTokens,
                    metadata: $request->metadata,
                    tools: $providerTools,
                );

                $messages = $routedRequest->messages;
                $response = null;
                for ($turn = 0; $turn < 6; $turn++) {
                    $turnRequest = new AIRequest(
                        messages: $messages,
                        taskType: $routedRequest->taskType,
                        priority: $routedRequest->priority,
                        model: $routedRequest->model,
                        temperature: $routedRequest->temperature,
                        maxTokens: $routedRequest->maxTokens,
                        metadata: $routedRequest->metadata,
                        tools: $routedRequest->tools,
                    );
                    $response = $adapter->generate($turnRequest);
                    if ($response->toolCalls === [] || $routedRequest->tools === []) break;
                    $messages[] = $response->raw['choices'][0]['message'] ?? ['role' => 'assistant', 'content' => $response->content];
                    foreach ($response->toolCalls as $call) {
                        $function = $call['function'] ?? [];
                        $arguments = json_decode($function['arguments'] ?? '{}', true);
                        $result = app(ProjectFileTools::class)->execute((string) ($function['name'] ?? ''), is_array($arguments) ? $arguments : []);
                        $messages[] = ['role' => 'tool', 'tool_call_id' => $call['id'] ?? '', 'content' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
                    }
                }

                if ($response === null || $response->toolCalls !== []) {
                    throw new InvalidArgumentException('Model melampaui batas siklus tool call.');
                }

                $this->usageTracker->recordSuccess(
                    request: $routedRequest,
                    response: $response,
                    providerId: $candidate['provider_id'],
                    modelId: $candidate['model_id'],
                    isFallback: $isFallback,
                );

                return $response;
            } catch (Throwable $e) {
                $latencyMs = (int) round((hrtime(true) - $start) / 1_000_000);

                $this->usageTracker->recordFailure(
                    request: $request,
                    providerName: $providerName,
                    modelKey: $modelKey,
                    latencyMs: $latencyMs,
                    errorMessage: $e->getMessage(),
                    providerId: $candidate['provider_id'],
                    modelId: $candidate['model_id'],
                    isFallback: $isFallback,
                );

                $lastException = $e;
            }
        }

        throw $lastException;
    }

    protected function makeProvider(string $name): AIProviderInterface
    {
        $config = config("ai.providers.{$name}");

        if (! $config) {
            throw new InvalidArgumentException("Konfigurasi provider [{$name}] tidak ditemukan di config/ai.php.");
        }

        return match ($name) {
            'mock' => new MockProvider(),
            'openrouter' => new OpenRouterProvider($config),
            'gemini' => new GeminiProvider($config),
            'openai' => new OpenAIProvider($config),
            'opencode' => new OpenCodeProvider($config),
            default => ($config['driver'] ?? null) === 'openai_compatible'
                ? new OpenAICompatibleProvider($name, $config)
                : throw new InvalidArgumentException("Adapter untuk [{$name}] belum tersedia. Pakai 'driver' => 'openai_compatible' di config/ai.php jika API-nya berformat OpenAI."),
        };
    }
}
