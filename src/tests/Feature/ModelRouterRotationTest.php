<?php

namespace Tests\Feature;

use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\DTO\AIResponse;
use App\Modules\AIGateway\Exceptions\ProviderHttpException;
use App\Modules\AIGateway\Services\ModelRouter;
use App\Modules\AIResourceManager\Models\AIUsageLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesAIGatewayFixtures;
use Tests\TestCase;

class ModelRouterRotationTest extends TestCase
{
    use CreatesAIGatewayFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Hindari bonus provider default dari .env yang bisa mengubah urutan kandidat.
        config(['ai.default' => 'stage6_no_default_provider']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function dispatchRequest(array $metadata = []): AIResponse
    {
        return app(ModelRouter::class)->dispatch(new AIRequest(
            messages: [['role' => 'user', 'content' => 'ping']],
            metadata: $metadata,
        ));
    }

    public function test_429_rotates_to_next_key_and_marks_cooldown_from_retry_after(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);

        $provider = $this->makeProvider('primary', 10);
        $model = $this->makeModel($provider, 'primary-model');
        $keyOne = $this->makeKey($provider, 'sk-stage6-key-one-1111', 1, [
            'last_test_status' => 'ok',
            'last_test_at' => $now->copy()->subHour(),
        ]);
        $keyTwo = $this->makeKey($provider, 'sk-stage6-key-two-2222', 2);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            if ($this->headerValue($request, 'Authorization') === 'Bearer sk-stage6-key-one-1111') {
                return Http::response(['error' => 'rate limited'], 429, ['Retry-After' => '120']);
            }

            return Http::response($this->chatSuccess('from-key-two', 'primary-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-key-two', $response->content);
        $this->assertSame('primary', $response->provider);

        $freshOne = $keyOne->fresh();
        $this->assertTrue($freshOne->cooldown_until->equalTo($now->copy()->addSeconds(120)));
        $this->assertSame('ok', $freshOne->last_test_status);
        $this->assertTrue($freshOne->last_test_at->equalTo($now->copy()->subHour()));
        $this->assertNull($keyTwo->fresh()->cooldown_until);

        $this->assertCount(2, $requests);
        $this->assertSame('https://stage6.test/primary/v1/chat/completions', $requests[0]->url());
        $this->assertSame('Bearer sk-stage6-key-one-1111', $this->headerValue($requests[0], 'Authorization'));
        $this->assertSame('https://stage6.test/primary/v1/chat/completions', $requests[1]->url());
        $this->assertSame('Bearer sk-stage6-key-two-2222', $this->headerValue($requests[1], 'Authorization'));

        $logs = AIUsageLog::query()->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame('failed', $logs[0]->status);
        $this->assertStringContainsString('429', (string) $logs[0]->error_message);
        $this->assertSame('success', $logs[1]->status);
        $this->assertSame($provider->id, $logs[1]->provider_id);
        $this->assertSame($model->id, $logs[1]->model_id);
    }

    #[DataProvider('cooldownProvider')]
    public function test_cooldown_duration_uses_config_floor_and_retry_after(
        ?int $retryAfter,
        int $configSeconds,
        int $expectedSeconds,
    ): void {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);
        config(['ai.key_cooldown_seconds' => $configSeconds]);

        $provider = $this->makeProvider('primary', 10);
        $this->makeModel($provider, 'primary-model');
        $keyOne = $this->makeKey($provider, 'sk-stage6-key-one-1111', 1);
        $this->makeKey($provider, 'sk-stage6-key-two-2222', 2);

        $headers = $retryAfter === null ? [] : ['Retry-After' => (string) $retryAfter];

        $this->fakeHttp(function (Request $request) use ($headers) {
            if ($this->headerValue($request, 'Authorization') === 'Bearer sk-stage6-key-one-1111') {
                return Http::response(['error' => 'rate limited'], 429, $headers);
            }

            return Http::response($this->chatSuccess('from-key-two', 'primary-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-key-two', $response->content);
        $this->assertTrue($keyOne->fresh()->cooldown_until->equalTo($now->copy()->addSeconds($expectedSeconds)));
    }

    public static function cooldownProvider(): array
    {
        return [
            'default 60 detik tanpa Retry-After' => [null, 60, 60],
            'default 60 menang atas Retry-After lebih kecil' => [10, 60, 60],
            'Retry-After lebih besar dipakai' => [120, 60, 120],
            'override config 30 dihormati' => [10, 30, 30],
            'Retry-After tetap menang atas override config' => [90, 30, 90],
        ];
    }

    public function test_all_keys_429_falls_back_to_second_provider(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);
        config(['ai.key_cooldown_seconds' => 60]);

        $primary = $this->makeProvider('primary', 10);
        $primaryModel = $this->makeModel($primary, 'primary-model');
        $keyOne = $this->makeKey($primary, 'sk-stage6-primary-1111', 1);
        $keyTwo = $this->makeKey($primary, 'sk-stage6-primary-2222', 2);

        $backup = $this->makeProvider('backup', 20);
        $backupModel = $this->makeModel($backup, 'backup-model');
        $backupKey = $this->makeKey($backup, 'sk-stage6-backup-3333', 1);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            if (str_contains($request->url(), '/primary/')) {
                return Http::response(['error' => 'rate limited'], 429);
            }

            return Http::response($this->chatSuccess('from-backup', 'backup-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-backup', $response->content);
        $this->assertSame('backup', $response->provider);
        $this->assertTrue($keyOne->fresh()->cooldown_until->equalTo($now->copy()->addSeconds(60)));
        $this->assertTrue($keyTwo->fresh()->cooldown_until->equalTo($now->copy()->addSeconds(60)));
        $this->assertNull($backupKey->fresh()->cooldown_until);

        $this->assertCount(3, $requests);
        $this->assertSame('Bearer sk-stage6-primary-1111', $this->headerValue($requests[0], 'Authorization'));
        $this->assertSame('Bearer sk-stage6-primary-2222', $this->headerValue($requests[1], 'Authorization'));
        $this->assertSame('Bearer sk-stage6-backup-3333', $this->headerValue($requests[2], 'Authorization'));

        $logs = AIUsageLog::query()->orderBy('id')->get();
        $this->assertCount(3, $logs);
        $this->assertSame(['failed', 'failed', 'success'], $logs->pluck('status')->all());
        $this->assertSame($primary->id, $logs[0]->provider_id);
        $this->assertSame($primaryModel->id, $logs[0]->model_id);
        $this->assertFalse($logs[0]->is_fallback);
        $this->assertFalse($logs[1]->is_fallback);
        $this->assertTrue($logs[2]->is_fallback);
        $this->assertSame($backup->id, $logs[2]->provider_id);
        $this->assertSame($backupModel->id, $logs[2]->model_id);
    }

    public function test_next_dispatch_skips_provider_when_all_keys_are_in_cooldown(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);

        $primary = $this->makeProvider('primary', 10);
        $this->makeModel($primary, 'primary-model');
        $coolingKey = $this->makeKey($primary, 'sk-stage6-cooling-1111', 1, [
            'cooldown_until' => $now->copy()->addSeconds(60),
        ]);

        $backup = $this->makeProvider('backup', 20);
        $this->makeModel($backup, 'backup-model');
        $this->makeKey($backup, 'sk-stage6-backup-3333', 1);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response($this->chatSuccess('from-backup', 'backup-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-backup', $response->content);
        $this->assertCount(1, $requests);
        $this->assertStringContainsString('/backup/', $requests[0]->url());
        $this->assertSame('Bearer sk-stage6-backup-3333', $this->headerValue($requests[0], 'Authorization'));
        $this->assertTrue($coolingKey->fresh()->cooldown_until->equalTo($now->copy()->addSeconds(60)));

        $logs = AIUsageLog::query()->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame('failed', $logs[0]->status);
        $this->assertStringContainsString('tidak tersedia', (string) $logs[0]->error_message);
        $this->assertSame('success', $logs[1]->status);
    }

    public function test_all_keys_429_without_backup_throws_last_429_exception(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);
        config(['ai.key_cooldown_seconds' => 60]);

        $provider = $this->makeProvider('primary', 10);
        $this->makeModel($provider, 'primary-model');
        $keyOne = $this->makeKey($provider, 'sk-stage6-primary-1111', 1);
        $keyTwo = $this->makeKey($provider, 'sk-stage6-primary-2222', 2);

        $this->fakeHttp(function (Request $request) {
            if ($this->headerValue($request, 'Authorization') === 'Bearer sk-stage6-primary-1111') {
                return Http::response(['error' => 'first limit'], 429);
            }

            return Http::response(['error' => 'second limit'], 429);
        });

        $caught = null;
        try {
            $this->dispatchRequest();
        } catch (ProviderHttpException $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(ProviderHttpException::class, $caught);
        $this->assertSame(429, $caught->status);
        $this->assertStringContainsString('second limit', $caught->getMessage());
        $this->assertTrue($keyOne->fresh()->cooldown_until->equalTo($now->copy()->addSeconds(60)));
        $this->assertTrue($keyTwo->fresh()->cooldown_until->equalTo($now->copy()->addSeconds(60)));

        $logs = AIUsageLog::query()->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame(['failed', 'failed'], $logs->pluck('status')->all());
    }

    public function test_pinned_model_rotates_keys_within_same_provider_without_cross_provider_fallback(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);
        config(['ai.key_cooldown_seconds' => 60]);

        $primary = $this->makeProvider('primary', 10);
        $pinnedModel = $this->makeModel($primary, 'pinned-model');
        $keyOne = $this->makeKey($primary, 'sk-stage6-primary-1111', 1);
        $this->makeKey($primary, 'sk-stage6-primary-2222', 2);

        $backup = $this->makeProvider('backup', 20);
        $this->makeModel($backup, 'backup-model');
        $this->makeKey($backup, 'sk-stage6-backup-3333', 1);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            if ($this->headerValue($request, 'Authorization') === 'Bearer sk-stage6-primary-1111') {
                return Http::response(['error' => 'rate limited'], 429, ['Retry-After' => '30']);
            }

            return Http::response($this->chatSuccess('from-pinned-key-two', 'pinned-model'), 200);
        });

        $response = $this->dispatchRequest(['pin_model_id' => $pinnedModel->id]);

        $this->assertSame('from-pinned-key-two', $response->content);
        $this->assertSame('primary', $response->provider);
        $this->assertTrue($keyOne->fresh()->cooldown_until->equalTo($now->copy()->addSeconds(60)));
        $this->assertCount(2, $requests);
        $this->assertSame('https://stage6.test/primary/v1/chat/completions', $requests[0]->url());
        $this->assertSame('https://stage6.test/primary/v1/chat/completions', $requests[1]->url());
        $this->assertSame('Bearer sk-stage6-primary-2222', $this->headerValue($requests[1], 'Authorization'));
    }

    public function test_pinned_model_does_not_fall_back_to_other_provider_when_all_keys_fail(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);
        config(['ai.key_cooldown_seconds' => 60]);

        $primary = $this->makeProvider('primary', 10);
        $pinnedModel = $this->makeModel($primary, 'pinned-model');
        $primaryKey = $this->makeKey($primary, 'sk-stage6-primary-1111', 1);

        $backup = $this->makeProvider('backup', 20);
        $this->makeModel($backup, 'backup-model');
        $backupKey = $this->makeKey($backup, 'sk-stage6-backup-3333', 1);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response(['error' => 'rate limited'], 429, ['Retry-After' => '20']);
        });

        $caught = null;
        try {
            $this->dispatchRequest(['pin_model_id' => $pinnedModel->id]);
        } catch (ProviderHttpException $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(ProviderHttpException::class, $caught);
        $this->assertSame(429, $caught->status);
        $this->assertCount(1, $requests);
        $this->assertStringContainsString('/primary/', $requests[0]->url());
        $this->assertTrue($primaryKey->fresh()->cooldown_until->equalTo($now->copy()->addSeconds(60)));
        $this->assertNull($backupKey->fresh()->cooldown_until);
        $this->assertSame(1, AIUsageLog::query()->count());
    }

    #[DataProvider('non429StatusProvider')]
    public function test_non_429_error_does_not_rotate_key_or_set_cooldown(int $status): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);

        $primary = $this->makeProvider('primary', 10);
        $this->makeModel($primary, 'primary-model');
        $keyOne = $this->makeKey($primary, 'sk-stage6-primary-1111', 1);
        $keyTwo = $this->makeKey($primary, 'sk-stage6-primary-2222', 2);

        $backup = $this->makeProvider('backup', 20);
        $this->makeModel($backup, 'backup-model');
        $this->makeKey($backup, 'sk-stage6-backup-3333', 1);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests, $status) {
            $requests[] = $request;

            if (str_contains($request->url(), '/primary/')) {
                return Http::response(['error' => 'provider failure'], $status);
            }

            return Http::response($this->chatSuccess('from-backup', 'backup-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-backup', $response->content);
        $this->assertNull($keyOne->fresh()->cooldown_until);
        $this->assertNull($keyTwo->fresh()->cooldown_until);

        $this->assertCount(2, $requests);
        $this->assertSame('Bearer sk-stage6-primary-1111', $this->headerValue($requests[0], 'Authorization'));
        $this->assertStringContainsString('/backup/', $requests[1]->url());
        $this->assertSame('Bearer sk-stage6-backup-3333', $this->headerValue($requests[1], 'Authorization'));

        $logs = AIUsageLog::query()->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame('failed', $logs[0]->status);
        $this->assertStringContainsString((string) $status, (string) $logs[0]->error_message);
        $this->assertSame('success', $logs[1]->status);
        $this->assertTrue($logs[1]->is_fallback);
    }

    public static function non429StatusProvider(): array
    {
        return [
            '400 bad request' => [400],
            '500 server error' => [500],
        ];
    }

    #[DataProvider('rejectedKeyProvider')]
    public function test_rejected_key_rests_one_hour_and_rotates_to_next_key(int $status): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);

        $provider = $this->makeProvider('primary', 10);
        $this->makeModel($provider, 'primary-model');
        $keyOne = $this->makeKey($provider, 'sk-stage6-primary-1111', 1);
        $keyTwo = $this->makeKey($provider, 'sk-stage6-primary-2222', 2);

        $this->fakeHttp(function (Request $request) use ($status) {
            if ($this->headerValue($request, 'Authorization') === 'Bearer sk-stage6-primary-1111') {
                return Http::response(['error' => 'rejected'], $status);
            }

            return Http::response($this->chatSuccess('from-key-two', 'primary-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-key-two', $response->content);
        $this->assertTrue($keyOne->fresh()->cooldown_until->equalTo($now->copy()->addHour()));
        $this->assertSame('invalid_key', $keyOne->fresh()->last_test_status);
        $this->assertNull($keyTwo->fresh()->cooldown_until);
    }

    public static function rejectedKeyProvider(): array
    {
        return [
            '401 unauthorized' => [401],
            '403 forbidden' => [403],
        ];
    }

    public function test_cooldown_key_becomes_available_again_after_expiry(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);
        config(['ai.key_cooldown_seconds' => 60]);

        $provider = $this->makeProvider('primary', 10);
        $this->makeModel($provider, 'primary-model');
        $keyOne = $this->makeKey($provider, 'sk-stage6-primary-1111', 1);
        $keyTwo = $this->makeKey($provider, 'sk-stage6-primary-2222', 2);

        $this->fakeHttp(function (Request $request) {
            if ($this->headerValue($request, 'Authorization') === 'Bearer sk-stage6-primary-1111') {
                return Http::response(['error' => 'rate limited'], 429, ['Retry-After' => '60']);
            }

            return Http::response($this->chatSuccess('from-key-two', 'primary-model'), 200);
        });

        $first = $this->dispatchRequest();
        $this->assertSame('from-key-two', $first->content);
        $this->assertTrue($keyOne->fresh()->cooldown_until->equalTo($now->copy()->addSeconds(60)));
        $this->assertNull($keyTwo->fresh()->cooldown_until);

        Carbon::setTestNow($now->copy()->addSeconds(61));

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response($this->chatSuccess('from-key-one-again', 'primary-model'), 200);
        });

        $second = $this->dispatchRequest();
        $this->assertSame('from-key-one-again', $second->content);
        $this->assertCount(1, $requests);
        $this->assertSame('Bearer sk-stage6-primary-1111', $this->headerValue($requests[0], 'Authorization'));
    }

    public function test_key_in_future_cooldown_is_skipped(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);

        $provider = $this->makeProvider('primary', 10);
        $this->makeModel($provider, 'primary-model');
        $coolingKey = $this->makeKey($provider, 'sk-stage6-primary-1111', 1, [
            'cooldown_until' => $now->copy()->addSeconds(60),
        ]);
        $availableKey = $this->makeKey($provider, 'sk-stage6-primary-2222', 2);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response($this->chatSuccess('from-key-two', 'primary-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-key-two', $response->content);
        $this->assertCount(1, $requests);
        $this->assertSame('Bearer sk-stage6-primary-2222', $this->headerValue($requests[0], 'Authorization'));
        $this->assertTrue($coolingKey->fresh()->cooldown_until->equalTo($now->copy()->addSeconds(60)));
        $this->assertNull($availableKey->fresh()->cooldown_until);
    }

    public function test_provider_without_db_keys_falls_back_to_env_config(): void
    {
        $envSecret = 'sk-stage6-env-fallback-7777';
        config(['ai.providers.stage6_env_only' => [
            'driver' => 'openai_compatible',
            'api_key' => $envSecret,
            'base_url' => 'https://stage6.test/stage6_env_only/v1',
            'model' => 'stage6-env-model',
            'timeout' => 5,
        ]]);

        $provider = $this->makeProvider('stage6_env_only', 10);
        $this->makeModel($provider, 'stage6-env-model');

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response($this->chatSuccess('from-env-key', 'stage6-env-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-env-key', $response->content);
        $this->assertCount(1, $requests);
        $this->assertSame('Bearer '.$envSecret, $this->headerValue($requests[0], 'Authorization'));
        $this->assertSame(0, $provider->keys()->count());
        $this->assertSame('success', AIUsageLog::query()->firstOrFail()->status);
    }

    public function test_429_on_env_fallback_key_does_not_crash_and_falls_back_to_next_provider(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);
        $envSecret = 'sk-stage6-env-primary-7777';

        config(['ai.providers.stage6_env_primary' => [
            'driver' => 'openai_compatible',
            'api_key' => $envSecret,
            'base_url' => 'https://stage6.test/stage6_env_primary/v1',
            'model' => 'env-primary-model',
            'timeout' => 5,
        ]]);

        $envProvider = $this->makeProvider('stage6_env_primary', 10);
        $this->makeModel($envProvider, 'env-primary-model');

        $backup = $this->makeProvider('backup', 20);
        $this->makeModel($backup, 'backup-model');
        $backupKey = $this->makeKey($backup, 'sk-stage6-backup-3333', 1);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            if (str_contains($request->url(), '/stage6_env_primary/')) {
                return Http::response(['error' => 'env rate limited'], 429);
            }

            return Http::response($this->chatSuccess('from-backup', 'backup-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-backup', $response->content);
        $this->assertNull($backupKey->fresh()->cooldown_until);
        $this->assertCount(2, $requests);
        $this->assertSame('Bearer '.$envSecret, $this->headerValue($requests[0], 'Authorization'));
        $this->assertSame('Bearer sk-stage6-backup-3333', $this->headerValue($requests[1], 'Authorization'));
        $this->assertSame(0, $envProvider->keys()->count());

        $logs = AIUsageLog::query()->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame(['failed', 'success'], $logs->pluck('status')->all());
        $this->assertStringContainsString('429', (string) $logs[0]->error_message);
        $this->assertTrue($logs[1]->is_fallback);
    }

    #[DataProvider('blockedEnvFallbackProvider')]
    public function test_existing_db_keys_block_env_fallback_when_inactive_or_cooldown(array $keyExtra): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);
        $envSecret = 'sk-stage6-env-should-not-use-8888';

        config(['ai.providers.stage6_blocked' => [
            'driver' => 'openai_compatible',
            'api_key' => $envSecret,
            'base_url' => 'https://stage6.test/stage6_blocked/v1',
            'model' => 'blocked-model',
            'timeout' => 5,
        ]]);

        $provider = $this->makeProvider('stage6_blocked', 10);
        $this->makeModel($provider, 'blocked-model');
        $this->makeKey($provider, 'sk-stage6-db-blocked-3333', 1, $keyExtra);

        $backup = $this->makeProvider('backup', 20);
        $this->makeModel($backup, 'backup-model');
        $this->makeKey($backup, 'sk-stage6-backup-4444', 1);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            if (str_contains($request->url(), '/stage6_blocked/')) {
                return Http::response($this->chatSuccess('from-blocked-env', 'blocked-model'), 200);
            }

            return Http::response($this->chatSuccess('from-backup', 'backup-model'), 200);
        });

        $response = $this->dispatchRequest();

        $this->assertSame('from-backup', $response->content);
        $this->assertCount(1, $requests);
        $this->assertStringContainsString('/backup/', $requests[0]->url());
        $this->assertSame('Bearer sk-stage6-backup-4444', $this->headerValue($requests[0], 'Authorization'));
        $this->assertStringNotContainsString($envSecret, (string) $this->headerValue($requests[0], 'Authorization'));

        $logs = AIUsageLog::query()->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame('failed', $logs[0]->status);
        $this->assertStringContainsString('tidak tersedia', (string) $logs[0]->error_message);
        $this->assertSame('success', $logs[1]->status);
    }

    public static function blockedEnvFallbackProvider(): array
    {
        return [
            'baris key nonaktif' => [['is_active' => false]],
            'baris key sedang cooldown' => [['cooldown_until' => '2026-12-28 10:05:00']],
        ];
    }
}
