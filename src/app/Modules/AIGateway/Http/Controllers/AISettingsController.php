<?php

namespace App\Modules\AIGateway\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AIGateway\Http\Requests\StoreAIModelRequest;
use App\Modules\AIGateway\Http\Requests\StoreAIProviderKeyRequest;
use App\Modules\AIGateway\Http\Requests\StoreAIProviderRequest;
use App\Modules\AIGateway\Http\Requests\TestAIProviderKeyRequest;
use App\Modules\AIGateway\Http\Requests\UpdateAIModelRequest;
use App\Modules\AIGateway\Http\Requests\UpdateAIProviderKeyRequest;
use App\Modules\AIGateway\Http\Requests\UpdateAIProviderRequest;
use App\Modules\AIGateway\Models\AIModel;
use App\Modules\AIGateway\Models\AIProvider;
use App\Modules\AIGateway\Models\AIProviderKey;
use App\Modules\AIGateway\Services\ConnectionTester;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class AISettingsController extends Controller
{
    /**
     * GET /api/ai-settings
     * Semua provider beserta model dan key (key hanya berupa masked_key).
     */
    public function index(): JsonResponse
    {
        $providers = AIProvider::query()
            ->with(['keys', 'models'])
            ->orderBy('priority')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $providers]);
    }

    /**
     * POST /api/ai-settings/providers
     */
    public function storeProvider(StoreAIProviderRequest $request): JsonResponse
    {
        $provider = AIProvider::create($request->validated() + [
            'type' => 'api',
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'created',
            'data' => $provider->load(['keys', 'models']),
        ], 201);
    }

    /**
     * PATCH /api/ai-settings/providers/{provider}
     */
    public function updateProvider(UpdateAIProviderRequest $request, AIProvider $provider): JsonResponse
    {
        $provider->update($request->validated());

        return response()->json([
            'status' => 'updated',
            'data' => $provider->fresh(['keys', 'models']),
        ]);
    }

    /**
     * DELETE /api/ai-settings/providers/{provider}
     * Model dan key ikut terhapus lewat foreign key cascade.
     */
    public function destroyProvider(AIProvider $provider): JsonResponse
    {
        $provider->delete();

        return response()->json(['status' => 'deleted']);
    }

    /**
     * POST /api/ai-settings/providers/{provider}/models
     */
    public function storeModel(StoreAIModelRequest $request, AIProvider $provider): JsonResponse
    {
        $data = $request->validated();
        $data['input_cost'] = $data['input_cost'] ?? 0;
        $data['output_cost'] = $data['output_cost'] ?? 0;
        $data['is_free'] = $data['is_free'] ?? false;
        $data['is_active'] = $data['is_active'] ?? true;

        $model = $provider->models()->create($data);

        return response()->json([
            'status' => 'created',
            'data' => $model->fresh(),
        ], 201);
    }

    /**
     * PATCH /api/ai-settings/models/{model}
     */
    public function updateModel(UpdateAIModelRequest $request, AIModel $model): JsonResponse
    {
        $data = $request->validated();

        foreach (['input_cost', 'output_cost'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === null) {
                $data[$field] = 0;
            }
        }

        $model->update($data);

        return response()->json([
            'status' => 'updated',
            'data' => $model->fresh(),
        ]);
    }

    /**
     * DELETE /api/ai-settings/models/{model}
     */
    public function destroyModel(AIModel $model): JsonResponse
    {
        $model->delete();

        return response()->json(['status' => 'deleted']);
    }

    /**
     * POST /api/ai-settings/providers/{provider}/keys
     */
    public function storeKey(StoreAIProviderKeyRequest $request, AIProvider $provider): JsonResponse
    {
        $data = $request->validated();
        $data['api_key'] = trim($data['api_key']);
        $data['priority'] = $data['priority'] ?? 1;
        $data['is_active'] = $data['is_active'] ?? true;

        $key = $provider->keys()->create($data);

        return response()->json([
            'status' => 'created',
            'data' => $key->fresh(),
        ], 201);
    }

    /**
     * PATCH /api/ai-settings/keys/{key}
     * api_key kosong/tidak dikirim berarti key lama dipertahankan.
     */
    public function updateKey(UpdateAIProviderKeyRequest $request, AIProviderKey $key): JsonResponse
    {
        $data = $request->validated();

        if (! filled($data['api_key'] ?? null)) {
            unset($data['api_key']);
        } else {
            $data['api_key'] = trim($data['api_key']);
            $data['cooldown_until'] = null; // key baru tidak mewarisi cooldown key lama
        }

        $key->update($data);

        return response()->json([
            'status' => 'updated',
            'data' => $key->fresh(),
        ]);
    }

    /**
     * DELETE /api/ai-settings/keys/{key}
     */
    public function destroyKey(AIProviderKey $key): JsonResponse
    {
        $key->delete();

        return response()->json(['status' => 'deleted']);
    }

    /**
     * POST /api/ai-settings/keys/{key}/test
     * Uji koneksi satu key dengan request minimal dan simpan hasilnya ke last_test_*.
     */
    public function testKey(TestAIProviderKeyRequest $request, AIProviderKey $key, ConnectionTester $tester): JsonResponse
    {
        if ($request->filled('model_id')) {
            $model = AIModel::query()
                ->where('provider_id', $key->provider_id)
                ->find($request->integer('model_id'));

            if (! $model) {
                throw ValidationException::withMessages([
                    'model_id' => 'Model tidak ditemukan pada provider key ini.',
                ]);
            }
        } else {
            $model = AIModel::query()
                ->where('provider_id', $key->provider_id)
                ->where('is_active', true)
                ->orderBy('id')
                ->first();

            if (! $model) {
                throw ValidationException::withMessages([
                    'model_id' => 'Provider ini belum memiliki model aktif untuk diuji.',
                ]);
            }
        }

        $result = $tester->test($key, $model);

        return response()->json([
            'result' => $result['result'],
            'test_status' => $result['test_status'],
            'message' => $result['message'],
            'http_status' => $result['http_status'],
            'latency_ms' => $result['latency_ms'],
            'model_key' => $result['model_key'],
            'data' => $result['key'],
        ]);
    }
}
