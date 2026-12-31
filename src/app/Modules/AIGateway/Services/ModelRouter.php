<?php

namespace App\Modules\AIGateway\Services;

use App\Modules\AIGateway\Contracts\AIProviderInterface;
use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\DTO\AIResponse;
use App\Modules\AIGateway\Exceptions\ProviderHttpException;
use App\Modules\AIGateway\Models\AIProviderKey;
use App\Modules\AIGateway\Providers\GeminiProvider;
use App\Modules\AIGateway\Providers\MockProvider;
use App\Modules\AIGateway\Providers\OpenAICompatibleProvider;
use App\Modules\AIGateway\Providers\OpenAIProvider;
use App\Modules\AIGateway\Providers\OpenCodeProvider;
use App\Modules\AIGateway\Providers\OpenRouterProvider;
use App\Modules\AIResourceManager\Services\BudgetAllocator;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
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
    public function resolve(string $taskType = 'general', string $priority = 'normal', int $estimatedTokens = 0, ?string $preferredProvider = null): array
    {
        // Mode mock: lewati DB & API eksternal (untuk dev tanpa API key)
        if (config('ai.default') === 'mock') {
            return [[
                'provider_id' => null,
                'provider_name' => 'mock',
                'provider_driver' => 'mock',
                'provider_base_url' => null,
                'provider_timeout' => null,
                'provider_priority' => 0,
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
                'ai_providers.driver as provider_driver',
                'ai_providers.base_url as provider_base_url',
                'ai_providers.timeout as provider_timeout',
                'ai_providers.priority as provider_priority',
                'ai_models.id as model_id',
                'ai_models.model_key',
                'ai_models.capability_tier',
                'ai_models.is_free',
            ])
            ->get()
            ->sortBy(function ($row) use ($preferredTiers, $mode, $preferredProvider) {
                $tierRank = array_search($row->capability_tier, $preferredTiers, true);
                $tierScore = $tierRank === false ? 99 : $tierRank;

                // Pada mode warning/restricted/critical, utamakan model gratis
                $costPenalty = ($mode !== BudgetAllocator::MODE_NORMAL && ! $row->is_free) ? 50 : 0;

                // Provider pilihan eksplisit (mis. evaluator kartu → Gemini) dicoba paling dulu.
                $preferredBonus = ($preferredProvider !== null && $row->provider_name === $preferredProvider) ? -20000 : 0;
                // Provider default (AI_DEFAULT_PROVIDER) selalu dicoba lebih dulu
                $defaultBonus = $row->provider_name === config('ai.default') ? -10000 : 0;
                // Model lokal CPU menjadi fallback terakhir supaya chat tidak tertahan lama.
                $localPenalty = $row->provider_name === 'mistral_local' ? 100000 : 0;

                return $preferredBonus + $defaultBonus + $localPenalty + ($tierScore * 100) + ($costPenalty * 10) + $row->provider_priority;
            })
            ->values()
            ->all();

        if (! empty($candidates)) {
            return array_map(fn ($row) => (array) $row, $candidates);
        }

        // Fallback ke config/.env HANYA jika tabel provider/model belum berisi data sama sekali
        // (mis. seeder belum dijalankan). Jika sudah berisi, hormati is_active & anggaran dari DB.
        if (DB::table('ai_providers')->exists() && DB::table('ai_models')->exists()) {
            return [];
        }

        // Fallback ke config/ai.php jika tabel ai_providers/ai_models belum diisi seeder.
        // Provider default (AI_DEFAULT_PROVIDER) dicoba pertama, lalu sisanya sesuai AI_FALLBACK_ORDER.
        $fallbackOrder = array_values(array_unique(array_merge(
            array_filter([$preferredProvider]),
            [config('ai.default')],
            config('ai.fallback_order', ['openrouter', 'gemini', 'opencode']),
        )));

        return array_map(fn (string $name) => [
            'provider_id' => null,
            'provider_name' => $name,
            'provider_driver' => config("ai.providers.{$name}.driver"),
            'provider_base_url' => config("ai.providers.{$name}.base_url"),
            'provider_timeout' => config("ai.providers.{$name}.timeout"),
            'provider_priority' => 100,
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
                'ai_providers.driver as provider_driver',
                'ai_providers.base_url as provider_base_url',
                'ai_providers.timeout as provider_timeout',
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
     * Pilih API key dari database: is_active = true, tidak sedang cooldown,
     * urut priority lalu id. Jika provider belum punya baris key sama sekali,
     * pakai api_key .env/config sebagai fallback cadangan sementara.
     */
    public function resolveApiKey(?int $providerId, string $providerName): ?string
    {
        return $this->resolveApiKeyWithRecord($providerId, $providerName)['secret'];
    }

    /**
     * Seperti resolveApiKey(), tetapi juga mengembalikan baris key yang dipakai
     * agar ModelRouter bisa menandai cooldown saat provider membalas HTTP 429.
     *
     * @return array{key: AIProviderKey|null, secret: string|null}
     */
    protected function resolveApiKeyWithRecord(?int $providerId, string $providerName): array
    {
        if ($providerId !== null) {
            $hasRows = AIProviderKey::query()
                ->where('provider_id', $providerId)
                ->exists();

            if ($hasRows) {
                $available = AIProviderKey::query()
                    ->where('provider_id', $providerId)
                    ->available()
                    ->orderBy('priority')
                    ->orderBy('id')
                    ->first();

                if (! $available) {
                    return ['key' => null, 'secret' => null];
                }

                try {
                    return ['key' => $available, 'secret' => $available->api_key];
                } catch (DecryptException) {
                    return ['key' => $available, 'secret' => null];
                }
            }
        }

        $envKey = config("ai.providers.{$providerName}.api_key");

        return [
            'key' => null,
            'secret' => filled($envKey) ? (string) $envKey : null,
        ];
    }

    /** Apakah provider punya key yang bisa dipakai (DB atau fallback .env). */
    public function hasUsableKey(string $providerName, ?int $providerId = null): bool
    {
        return filled($this->resolveApiKey($providerId, $providerName));
    }

    /**
     * Rakit konfigurasi adapter: kolom provider dari DB menang, kolom kosong
     * jatuh ke config/ai.php (.env).
     */
    protected function providerConfig(array $candidate, ?string $apiKey): array
    {
        $name = (string) $candidate['provider_name'];
        $config = (array) config("ai.providers.{$name}", []);

        if (filled($candidate['provider_driver'] ?? null)) {
            $config['driver'] = $candidate['provider_driver'];
        }

        if (filled($candidate['provider_base_url'] ?? null)) {
            $config['base_url'] = $candidate['provider_base_url'];
        }

        if (filled($candidate['provider_timeout'] ?? null)) {
            $config['timeout'] = (int) $candidate['provider_timeout'];
        }

        if (filled($candidate['model_key'] ?? null)) {
            $config['model'] = $candidate['model_key'];
        }

        // Key sudah ditentukan resolveApiKey(): DB, fallback .env, atau null.
        $config['api_key'] = $apiKey;

        return $config;
    }

    /**
     * Eksekusi AIRequest melalui kandidat terbaik + auto-fallback + pencatatan UsageTracker.
     */
    public function dispatch(AIRequest $request): AIResponse
    {
        $estimatedTokens = $this->tokenEstimator->estimateMessages($request->messages);

        // Model dipilih manual (mis. dari UI chat): tanpa fallback, supaya jawaban benar-benar dari model itu.
        $pinnedId = $request->metadata['pin_model_id'] ?? null;
        // Provider pilihan (mis. evaluator kartu → Gemini) diutamakan, tetap boleh fallback.
        $preferredProvider = $request->metadata['preferred_provider'] ?? null;
        $candidates = $pinnedId
            ? $this->resolvePinned((int) $pinnedId, $request->priority)
            : $this->resolve($request->taskType, $request->priority, $estimatedTokens, $preferredProvider);

        if (empty($candidates)) {
            throw new InvalidArgumentException('Tidak ada kandidat provider AI yang tersedia.');
        }

        // Tools (file proyek/browser) hanya dikirim ke provider yang adapter-nya mendukung
        // tool calling; kandidat lain dilewati agar tidak diam-diam menjawab tanpa tools.
        if ($request->tools !== []) {
            $toolCandidates = array_values(array_filter(
                $candidates,
                fn (array $candidate): bool => $this->adapterSupportsTools($candidate),
            ));

            if ($toolCandidates === []) {
                $label = $pinnedId
                    ? (string) ($candidates[0]['model_key'] ?? $candidates[0]['provider_name'])
                    : null;

                throw new InvalidArgumentException($label
                    ? "Model [{$label}] tidak mendukung tool calling. Pilih model lain atau matikan opsi tools."
                    : 'Tidak ada model AI yang mendukung tool calling. Pilih model lain atau matikan opsi tools.');
            }

            $candidates = $toolCandidates;
        }

        $lastException = null;

        foreach ($candidates as $index => $candidate) {
            $isFallback = $index > 0;
            $providerName = $candidate['provider_name'];
            $modelKey = $request->model ?? $candidate['model_key'];

            while (true) {
                $start = hrtime(true);
                $keyRecord = null;
                $apiKey = null;

                try {
                    $keyAttempt = $this->resolveApiKeyWithRecord($candidate['provider_id'] ?? null, $providerName);
                    $keyRecord = $keyAttempt['key'];
                    $apiKey = $keyAttempt['secret'];
                    $providerConfig = $this->providerConfig($candidate, $apiKey);

                    if (($providerConfig['driver'] ?? null) !== 'mock' && blank($apiKey)) {
                        throw new RuntimeException("API key untuk provider [{$providerName}] tidak tersedia (nonaktif, cooldown, atau belum diisi).");
                    }

                    $adapter = $this->makeProvider($providerName, $providerConfig);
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
                    $priorTurns = []; // respons putaran tool sebelumnya, ikut dihitung tokennya
                    $extraEstimated = 0;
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
                        if ($response->toolCalls === [] || $routedRequest->tools === []) {
                            break;
                        }
                        $priorTurns[] = $response;
                        $extraEstimated += $this->tokenEstimator->estimateMessages($messages)
                            + $this->tokenEstimator->estimateText((string) json_encode($response->toolCalls));
                        $messages[] = $response->raw['choices'][0]['message'] ?? ['role' => 'assistant', 'content' => $response->content];
                        foreach ($response->toolCalls as $call) {
                            $function = $call['function'] ?? [];
                            $arguments = json_decode($function['arguments'] ?? '{}', true);
                            $result = app(ChatTools::class)->execute((string) ($function['name'] ?? ''), is_array($arguments) ? $arguments : []);
                            $messages[] = ['role' => 'tool', 'tool_call_id' => $call['id'] ?? '', 'content' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
                        }
                    }

                    if ($response === null || $response->toolCalls !== []) {
                        throw new InvalidArgumentException('Model melampaui batas siklus tool call.');
                    }

                    $response = $this->sumToolTurns($priorTurns, $response);
                    $response = $this->continueIncompleteResponse($adapter, $routedRequest, $messages, $response);

                    $this->usageTracker->recordSuccess(
                        request: $routedRequest,
                        response: $response,
                        providerId: $candidate['provider_id'],
                        modelId: $candidate['model_id'],
                        isFallback: $isFallback,
                        extraEstimatedTokens: $extraEstimated,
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

                    // 429 = limit; 401/403 = key ditolak. Keduanya pindah ke key berikutnya.
                    if ($keyRecord !== null && $e instanceof ProviderHttpException && in_array($e->status, [401, 403, 429], true)) {
                        if ($e->status === 429) {
                            $this->coolDownKey($keyRecord, $e->retryAfterSeconds);
                        } else {
                            // Istirahat 1 jam, tidak dimatikan permanen.
                            $keyRecord->forceFill([
                                'cooldown_until' => now()->addHour(),
                                'last_test_status' => 'invalid_key',
                                'last_test_at' => now(),
                                'last_error' => "API key ditolak saat chat (HTTP {$e->status}).",
                            ])->save();
                        }

                        $nextAttempt = $this->resolveApiKeyWithRecord($candidate['provider_id'] ?? null, $providerName);

                        if ($nextAttempt['key'] !== null) {
                            continue;
                        }
                    }

                    break;
                }
            }
        }

        throw $lastException;
    }

    /**
     * Tandai key sedang cooldown setelah provider membalas HTTP 429.
     * Durasi memakai nilai terbesar antara default config dan Retry-After.
     */
    protected function coolDownKey(AIProviderKey $key, ?int $retryAfterSeconds): void
    {
        $defaultSeconds = max(1, (int) config('ai.key_cooldown_seconds', 60));
        $seconds = max($defaultSeconds, (int) ($retryAfterSeconds ?? 0));

        $key->forceFill([
            'cooldown_until' => now()->addSeconds($seconds),
        ])->save();
    }

    /** Jumlahkan pemakaian semua putaran tool ke respons terakhir. */
    protected function sumToolTurns(array $priorTurns, AIResponse $last): AIResponse
    {
        if ($priorTurns === []) {
            return $last;
        }

        $all = collect([...$priorTurns, $last]);
        // Angka resmi hanya dipakai jika SEMUA putaran mengembalikannya.
        $isActual = $all->every(fn (AIResponse $r) => $r->sourceType === 'actual' && $r->actualTokens !== null);

        return new AIResponse(
            provider: $last->provider,
            model: $last->model,
            content: $last->content,
            actualTokens: $isActual ? (int) $all->sum(fn (AIResponse $r) => $r->actualTokens) : null,
            estimatedTokens: (int) $all->sum(fn (AIResponse $r) => $r->estimatedTokens),
            sourceType: $isActual ? 'actual' : 'estimated',
            promptTokens: (int) $all->sum(fn (AIResponse $r) => $r->promptTokens),
            completionTokens: (int) $all->sum(fn (AIResponse $r) => $r->completionTokens),
            latencyMs: (int) $all->sum(fn (AIResponse $r) => $r->latencyMs),
            raw: $last->raw,
        );
    }

    /** Minta provider menyelesaikan jawaban yang berhenti di batas token atau tengah kalimat. */
    protected function continueIncompleteResponse(
        AIProviderInterface $adapter,
        AIRequest $request,
        array $messages,
        AIResponse $response,
    ): AIResponse {
        $content = trim($response->content);
        $actualTokens = $response->actualTokens;
        $estimatedTokens = $response->estimatedTokens;
        $promptTokens = $response->promptTokens;
        $completionTokens = $response->completionTokens;
        $latencyMs = $response->latencyMs;
        $wasActual = $response->sourceType === 'actual';

        for ($attempt = 0; $attempt < 2 && $this->responseLooksIncomplete($content, $response->raw); $attempt++) {
            $continuationMessages = [
                ...$messages,
                ['role' => 'assistant', 'content' => $content],
                ['role' => 'user', 'content' => 'Jawabanmu berhenti sebelum selesai. Lanjutkan tepat dari bagian terakhir tanpa mengulang isi yang sudah ditulis, lalu tuntaskan jawaban dengan lengkap.'],
            ];

            $continuation = $adapter->generate(new AIRequest(
                messages: $continuationMessages,
                taskType: $request->taskType,
                priority: $request->priority,
                model: $request->model,
                temperature: $request->temperature,
                maxTokens: $request->maxTokens,
                metadata: $request->metadata,
            ));

            if (trim($continuation->content) === '' || $continuation->toolCalls !== []) {
                break;
            }

            $content .= (preg_match('/\s$/u', $content) ? '' : ' ').ltrim($continuation->content);
            if ($actualTokens !== null && $continuation->actualTokens !== null) {
                $actualTokens += $continuation->actualTokens;
            } else {
                $actualTokens = null;
            }
            $estimatedTokens += $continuation->estimatedTokens;
            $promptTokens += $continuation->promptTokens;
            $completionTokens += $continuation->completionTokens;
            $latencyMs += $continuation->latencyMs;
            $wasActual = $wasActual && $continuation->sourceType === 'actual';
            $response = $continuation;
        }

        return new AIResponse(
            provider: $response->provider,
            model: $response->model,
            content: $content,
            actualTokens: $actualTokens,
            estimatedTokens: $estimatedTokens,
            sourceType: $wasActual ? 'actual' : 'estimated',
            promptTokens: $promptTokens,
            completionTokens: $completionTokens,
            latencyMs: $latencyMs,
            raw: $response->raw,
        );
    }

    protected function responseLooksIncomplete(string $content, array $raw): bool
    {
        $finishReason = strtoupper((string) (
            $raw['choices'][0]['finish_reason']
            ?? $raw['candidates'][0]['finishReason']
            ?? ''
        ));

        if (in_array($finishReason, ['LENGTH', 'MAX_TOKENS', 'MAX_OUTPUT_TOKENS'], true)) {
            return true;
        }

        $content = rtrim($content);
        if ($content === '' || preg_match('/(?:```|~~~)\s*$/u', $content)) {
            return false;
        }

        // Guard untuk provider yang menghentikan teks tanpa memberi finish reason.
        return mb_strlen($content) >= 80
            && preg_match('/[\pL\pN]$/u', $content) === 1;
    }

    /**
     * Apakah adapter provider mendukung tool calling (tools PCOS: file/browser).
     */
    protected function adapterSupportsTools(array $candidate): bool
    {
        $name = (string) ($candidate['provider_name'] ?? '');
        $config = (array) config("ai.providers.{$name}", []);

        if (filled($candidate['provider_driver'] ?? null)) {
            $config['driver'] = $candidate['provider_driver'];
        }

        try {
            return $this->makeProvider($name, $config)->supportsTools();
        } catch (Throwable) {
            return false;
        }
    }

    protected function makeProvider(string $name, array $config): AIProviderInterface
    {
        $driver = $config['driver'] ?? null;

        if ($driver === 'mock' || $name === 'mock') {
            return new MockProvider;
        }

        // Driver dari DB menentukan protokol; nama khusus tetap memakai adapter khususnya.
        if ($driver === 'gemini') {
            return new GeminiProvider($config);
        }

        return match ($name) {
            'openrouter' => new OpenRouterProvider($config),
            'openai' => new OpenAIProvider($config),
            'opencode' => new OpenCodeProvider($config),
            default => $driver === 'openai_compatible'
                ? new OpenAICompatibleProvider($name, $config)
                : throw new InvalidArgumentException("Adapter untuk [{$name}] belum tersedia. Gunakan driver 'openai_compatible' atau 'gemini'."),
        };
    }
}
