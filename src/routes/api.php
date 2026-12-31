<?php

use App\Http\Controllers\AIBridgeController;
use App\Http\Controllers\Api\AIResourceController;
use App\Modules\AIGateway\Http\Controllers\AISettingsController;
use App\Modules\Chat\Http\Controllers\ChatController;
use App\Modules\Memory\Http\Controllers\MemoryController;
use App\Modules\Projects\Http\Controllers\ContextCardController;
use App\Modules\Projects\Http\Controllers\ProjectController;
use App\Modules\Projects\Http\Controllers\ProjectTaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;

// Route::get('/ai/summary', [AIResourceController::class, 'summary']);
Route::get('/health', function () {
    $check = function (callable $fn): string {
        try {
            $fn();

            return 'ok';
        } catch (Throwable $e) {
            return 'error';
        }
    };

    $checks = [
        'database' => $check(fn () => DB::select('select 1')),
        'redis' => $check(fn () => Redis::connection()->ping()),
        'cache' => $check(function () {
            Cache::put('health_check', 'ok', 10);
            if (Cache::get('health_check') !== 'ok') {
                throw new RuntimeException('cache read failed');
            }
        }),
    ];

    $ok = ! in_array('error', $checks, true);

    return response()->json([
        'status' => $ok ? 'ok' : 'degraded',
        'app' => 'Personal Capability OS',
        'checks' => $checks,
    ], $ok ? 200 : 503);
});
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('pcos')->group(function () {
    Route::get('/ai/summary', [AIResourceController::class, 'summary']);
    Route::get('/ai/budget', [AIResourceController::class, 'budget']);
    Route::post('/ai/generate', [AIResourceController::class, 'generate']);

    Route::post('/ai/generate-async', [AIResourceController::class, 'generateAsync']);
    Route::get('/ai/jobs/{jobId}', [AIResourceController::class, 'jobStatus']);

    Route::prefix('ai-settings')->group(function () {
        Route::get('/', [AISettingsController::class, 'index']);
        Route::post('/providers', [AISettingsController::class, 'storeProvider']);
        Route::patch('/providers/{provider}', [AISettingsController::class, 'updateProvider']);
        Route::delete('/providers/{provider}', [AISettingsController::class, 'destroyProvider']);
        Route::post('/providers/{provider}/models', [AISettingsController::class, 'storeModel']);
        Route::patch('/models/{model}', [AISettingsController::class, 'updateModel']);
        Route::delete('/models/{model}', [AISettingsController::class, 'destroyModel']);
        Route::post('/providers/{provider}/keys', [AISettingsController::class, 'storeKey']);
        Route::patch('/keys/{key}', [AISettingsController::class, 'updateKey']);
        Route::delete('/keys/{key}', [AISettingsController::class, 'destroyKey']);
        Route::post('/keys/{key}/test', [AISettingsController::class, 'testKey']);
    });
});

Route::middleware('pcos')->group(function () {
    Route::apiResource('projects', ProjectController::class);
    Route::get('/projects/{project}/context-card', [ContextCardController::class, 'show']);
    Route::put('/projects/{project}/context-card', [ContextCardController::class, 'update']);
    Route::post('/projects/{project}/context-card/undo', [ContextCardController::class, 'undo']);
    Route::get('/projects/{project}/context-card/status', [ContextCardController::class, 'status']);
    Route::get('/projects/{project}/tasks', [ProjectTaskController::class, 'index']);
    Route::post('/projects/{project}/tasks', [ProjectTaskController::class, 'store']);
    Route::patch('/tasks/{task}', [ProjectTaskController::class, 'update']);
    Route::delete('/tasks/{task}', [ProjectTaskController::class, 'destroy']);
    Route::get('/tasks', [ProjectTaskController::class, 'all']);
    Route::post('/tasks/{task}/{action}', [ProjectTaskController::class, 'transition'])
        ->where('action', 'approve|start|pause|defer|cancel|complete|reopen');

    Route::apiResource('memories', MemoryController::class);

    Route::get('/chat/models', [ChatController::class, 'models']);
    Route::get('/chat/context', [ChatController::class, 'context']);
    Route::post('/chat/preview', [ChatController::class, 'preview']);
    Route::post('/chat/attachments', [ChatController::class, 'uploadAttachment']);
    Route::delete('/chat/attachments/{attachment}', [ChatController::class, 'deleteAttachment']);
    Route::post('/chat/files/read', [ChatController::class, 'readFile']);
    Route::put('/chat/files/apply', [ChatController::class, 'applyFile']);
    Route::apiResource('conversations', ChatController::class);
    Route::post('/conversations/{conversation}/share', [ChatController::class, 'share']);
    Route::delete('/conversations/{conversation}/share', [ChatController::class, 'unshare']);
    Route::post('/conversations/{conversation}/messages', [ChatController::class, 'send']);
    Route::patch('/conversations/{conversation}/messages/{message}', [ChatController::class, 'editMessage']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/ai/read', [AIBridgeController::class, 'readCode']);
    Route::post('/ai/write', [AIBridgeController::class, 'writeCode']);
});
