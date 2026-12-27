<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use App\Http\Controllers\Api\AIResourceController;
use Illuminate\Support\Facades\Route;

use App\Modules\Projects\Http\Controllers\ProjectController;
use App\Modules\Memory\Http\Controllers\MemoryController;
use App\Modules\Chat\Http\Controllers\ChatController;
use App\Modules\Projects\Http\Controllers\ProjectTaskController;

use App\Http\Controllers\AIBridgeController;

// Route::get('/ai/summary', [AIResourceController::class, 'summary']);
Route::get('/health', function () {
    $check = function (callable $fn): string {
        try {
            $fn();
            return 'ok';
        } catch (\Throwable $e) {
            return 'error';
        }
    };

    $checks = [
        'database' => $check(fn () => DB::select('select 1')),
        'redis' => $check(fn () => Redis::connection()->ping()),
        'cache' => $check(function () {
            Cache::put('health_check', 'ok', 10);
            if (Cache::get('health_check') !== 'ok') {
                throw new \RuntimeException('cache read failed');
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
});

Route::middleware('pcos')->group(function () {
    Route::apiResource('projects', ProjectController::class);
    Route::get('/projects/{project}/context-card', [\App\Modules\Projects\Http\Controllers\ContextCardController::class, 'show']);
    Route::put('/projects/{project}/context-card', [\App\Modules\Projects\Http\Controllers\ContextCardController::class, 'update']);
    Route::post('/projects/{project}/context-card/undo', [\App\Modules\Projects\Http\Controllers\ContextCardController::class, 'undo']);
    Route::get('/projects/{project}/context-card/status', [\App\Modules\Projects\Http\Controllers\ContextCardController::class, 'status']);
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
