<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateAIRequest;
use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\Services\ModelRouter;
use App\Modules\AIResourceManager\Services\BudgetAllocator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

use App\Jobs\ProcessAIRequestJob; 
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

use App\Modules\AIResourceManager\Models\AIUsageLog;

class AIResourceController extends Controller
{

/**
     * GET /api/ai/summary
     * Ringkasan Resource Manager dari tabel ai_usage_logs v1.0
     * (memisahkan actual_tokens vs estimated_tokens sesuai aturan Kejujuran Data).
     */
    public function summary(Request $request): JsonResponse
    {
        $days = $request->integer('days');

        $baseQuery = AIUsageLog::query()
            ->when($days > 0, fn ($q) => $q->where('created_at', '>=', now()->subDays($days)));

        $overall = (clone $baseQuery)
            ->select([
                DB::raw('COUNT(*) as total_requests'),
                DB::raw("SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_requests"),
                DB::raw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_requests"),
                DB::raw('SUM(CASE WHEN is_fallback = 1 THEN 1 ELSE 0 END) as fallback_requests'),
                DB::raw("SUM(CASE WHEN source_type = 'actual' THEN 1 ELSE 0 END) as actual_source_requests"),
                DB::raw("SUM(CASE WHEN source_type = 'estimated' THEN 1 ELSE 0 END) as estimated_source_requests"),
                DB::raw('COALESCE(SUM(actual_tokens), 0) as actual_tokens'),
                DB::raw('COALESCE(SUM(estimated_tokens), 0) as estimated_tokens'),
                DB::raw('COALESCE(SUM(COALESCE(actual_tokens, estimated_tokens)), 0) as effective_tokens'),
                DB::raw('COALESCE(ROUND(AVG(latency_ms)), 0) as avg_latency_ms'),
            ])
            ->first();

        $totalRequests = (int) ($overall->total_requests ?? 0);
        $successRequests = (int) ($overall->success_requests ?? 0);

        $byProvider = (clone $baseQuery)
            ->select([
                'provider_name',
                DB::raw('COUNT(*) as total_requests'),
                DB::raw("SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_requests"),
                DB::raw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_requests"),
                DB::raw('SUM(CASE WHEN is_fallback = 1 THEN 1 ELSE 0 END) as fallback_requests'),
                DB::raw("SUM(CASE WHEN source_type = 'actual' THEN 1 ELSE 0 END) as actual_source_requests"),
                DB::raw("SUM(CASE WHEN source_type = 'estimated' THEN 1 ELSE 0 END) as estimated_source_requests"),
                DB::raw('COALESCE(SUM(prompt_tokens), 0) as prompt_tokens'),
                DB::raw('COALESCE(SUM(completion_tokens), 0) as completion_tokens'),
                DB::raw('COALESCE(SUM(actual_tokens), 0) as actual_tokens'),
                DB::raw('COALESCE(SUM(estimated_tokens), 0) as estimated_tokens'),
                DB::raw('COALESCE(SUM(COALESCE(actual_tokens, estimated_tokens)), 0) as effective_tokens'),
                DB::raw('COALESCE(ROUND(AVG(latency_ms)), 0) as avg_latency_ms'),
            ])
            ->groupBy('provider_name')
            ->orderByDesc('total_requests')
            ->get()
            ->map(function ($row) {
                $total = (int) $row->total_requests;
                $success = (int) $row->success_requests;

                return [
                    'provider' => $row->provider_name,
                    'total_requests' => $total,
                    'success_requests' => $success,
                    'failed_requests' => (int) $row->failed_requests,
                    'fallback_requests' => (int) $row->fallback_requests,
                    'success_rate' => $total > 0 ? round(($success / $total) * 100, 2) : 0.0,
                    'sources' => [
                        'actual_requests' => (int) $row->actual_source_requests,
                        'estimated_requests' => (int) $row->estimated_source_requests,
                    ],
                    'tokens' => [
                        'prompt' => (int) $row->prompt_tokens,
                        'completion' => (int) $row->completion_tokens,
                        'actual' => (int) $row->actual_tokens,
                        'estimated' => (int) $row->estimated_tokens,
                        'total' => (int) $row->effective_tokens,
                    ],
                    'avg_latency_ms' => (int) $row->avg_latency_ms,
                ];
            });

        return response()->json([
            'period_days' => $days > 0 ? $days : null,
            'overall' => [
                'total_requests' => $totalRequests,
                'success_requests' => $successRequests,
                'failed_requests' => (int) ($overall->failed_requests ?? 0),
                'fallback_requests' => (int) ($overall->fallback_requests ?? 0),
                'success_rate' => $totalRequests > 0 ? round(($successRequests / $totalRequests) * 100, 2) : 0.0,
                'sources' => [
                    'actual_requests' => (int) ($overall->actual_source_requests ?? 0),
                    'estimated_requests' => (int) ($overall->estimated_source_requests ?? 0),
                ],
                'actual_tokens' => (int) ($overall->actual_tokens ?? 0),
                'estimated_tokens' => (int) ($overall->estimated_tokens ?? 0),
                'total_tokens' => (int) ($overall->effective_tokens ?? 0),
                'avg_latency_ms' => (int) ($overall->avg_latency_ms ?? 0),
            ],
            'providers' => $byProvider,
        ]);
    }

    /**
     * GET /api/ai/budget
     * Memantau mode anggaran adaptif dan pemakaian token hari ini.
     */
    public function budget(BudgetAllocator $budgetAllocator): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'budget' => $budgetAllocator->status(),
        ]);
    }

    /**
     * POST /api/ai/generate
     * Mengirim prompt melalui ModelRouter v1.0 (routing adaptif + fallback + UsageTracker).
     */
    public function generate(GenerateAIRequest $request, ModelRouter $router): JsonResponse
    {
        $validated = $request->validated();

        $aiRequest = new AIRequest(
            messages: $request->normalizedMessages(),
            taskType: $validated['task_type'] ?? 'general',
            priority: $validated['priority'] ?? 'normal',
            model: $validated['model'] ?? null,
            temperature: isset($validated['temperature']) ? (float) $validated['temperature'] : null,
            maxTokens: $validated['max_tokens'] ?? null,
        );

        try {
            $response = $router->dispatch($aiRequest);

            return response()->json([
                'status' => 'success',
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
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    public function generateAsync(GenerateAIRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $jobId = (string) Str::uuid();

        Cache::put("ai_job:{$jobId}", [
            'job_id' => $jobId,
            'status' => 'queued',
            'updated_at' => now()->toIso8601String(),
        ], now()->addHours(2));

        ProcessAIRequestJob::dispatch(
            jobId: $jobId,
            messages: $request->normalizedMessages(),
            taskType: $validated['task_type'] ?? 'general',
            priority: $validated['priority'] ?? 'normal',
            model: $validated['model'] ?? null,
            temperature: isset($validated['temperature']) ? (float) $validated['temperature'] : null,
            maxTokens: $validated['max_tokens'] ?? null,
        );

        return response()->json([
            'status' => 'queued',
            'job_id' => $jobId,
            'check_url' => url("/api/ai/jobs/{$jobId}"),
        ], 202);
    }

    /**
     * GET /api/ai/jobs/{jobId}
     * Mengecek status dan hasil eksekusi job AI dari Redis Cache.
     */
    public function jobStatus(string $jobId): JsonResponse
    {
        $data = Cache::get("ai_job:{$jobId}");

        if (! $data) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Job ID tidak ditemukan atau sudah kedaluwarsa.',
            ], 404);
        }

        return response()->json($data);
    }


}