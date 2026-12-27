<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AIGateway\Models\AIProviderKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesAIGatewayFixtures;
use Tests\TestCase;

class AISettingsApiTest extends TestCase
{
    use CreatesAIGatewayFixtures, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createApiUser(): User
    {
        return User::factory()->create([
            'email' => 'stage6-api@example.test',
        ]);
    }

    private function authenticate(): User
    {
        $user = $this->createApiUser();
        $this->withBasicAuth($user->email, 'password');
        // Test harness mempertahankan state guard antar-request dalam satu test;
        // header AJAX menjaga jalur ubah data tetap valid seperti browser.
        $this->withHeader('X-Requested-With', 'XMLHttpRequest');

        return $user;
    }

    public function test_ai_settings_endpoints_require_authentication(): void
    {
        $this->getJson('/api/ai-settings')
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);

        $this->postJson('/api/ai-settings/providers', [
            'name' => 'unauth',
            'driver' => 'openai_compatible',
            'timeout' => 5,
            'priority' => 10,
        ])->assertStatus(401);

        $provider = $this->makeProvider('stage6_auth');
        $this->makeModel($provider, 'auth-model');
        $key = $this->makeKey($provider, 'sk-stage6-auth-1234');

        $this->postJson("/api/ai-settings/keys/{$key->id}/test")->assertStatus(401);

        $this->withBasicAuth('tidak-ada@example.test', 'salah')
            ->getJson('/api/ai-settings')
            ->assertStatus(401);
    }

    public function test_settings_crud_with_basic_auth_masks_keys_and_preserves_secret(): void
    {
        $this->authenticate();

        $providerResponse = $this->postJson('/api/ai-settings/providers', [
            'name' => 'Stage6-CRUD',
            'driver' => 'openai_compatible',
            'base_url' => 'https://crud.stage6.test/v1',
            'timeout' => 15,
            'priority' => 5,
            'is_active' => true,
        ]);
        $providerResponse->assertCreated()
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.name', 'stage6-crud')
            ->assertJsonPath('data.driver', 'openai_compatible')
            ->assertJsonPath('data.timeout', 15);
        $providerId = $providerResponse->json('data.id');

        $modelResponse = $this->postJson("/api/ai-settings/providers/{$providerId}/models", [
            'model_key' => 'stage6-model-one',
            'capability_tier' => 'standard',
            'input_cost' => 1.5,
            'output_cost' => 2.25,
            'is_free' => false,
            'is_active' => true,
        ]);
        $modelResponse->assertCreated()
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.model_key', 'stage6-model-one')
            ->assertJsonPath('data.capability_tier', 'standard');
        $modelId = $modelResponse->json('data.id');

        $this->patchJson("/api/ai-settings/providers/{$providerId}", [
            'timeout' => 20,
            'priority' => 7,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('status', 'updated')
            ->assertJsonPath('data.timeout', 20)
            ->assertJsonPath('data.priority', 7)
            ->assertJsonPath('data.is_active', false);

        $this->patchJson("/api/ai-settings/models/{$modelId}", [
            'model_key' => 'stage6-model-two',
            'capability_tier' => 'coding',
        ])->assertOk()
            ->assertJsonPath('status', 'updated')
            ->assertJsonPath('data.model_key', 'stage6-model-two')
            ->assertJsonPath('data.capability_tier', 'coding');

        $secret = 'sk-stage6-crud-secret-1234';
        $keyResponse = $this->postJson("/api/ai-settings/providers/{$providerId}/keys", [
            'label' => 'Main Key',
            'api_key' => $secret,
            'priority' => 2,
            'is_active' => true,
        ]);
        $keyResponse->assertCreated()
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.masked_key', '••••1234')
            ->assertJsonPath('data.label', 'Main Key');
        $this->assertArrayNotHasKey('api_key', $keyResponse->json('data'));
        $this->assertStringNotContainsString($secret, $keyResponse->getContent());
        $keyId = $keyResponse->json('data.id');

        $key = AIProviderKey::findOrFail($keyId);
        $this->assertSame($secret, $key->api_key);
        $raw = DB::table('ai_provider_keys')->where('id', $keyId)->value('api_key');
        $this->assertIsString($raw);
        $this->assertNotSame($secret, $raw);
        $this->assertStringNotContainsString($secret, $raw);

        $indexResponse = $this->getJson('/api/ai-settings');
        $indexResponse->assertOk();
        $this->assertCount(1, $indexResponse->json('data'));
        $listedProvider = $indexResponse->json('data.0');
        $this->assertSame('stage6-crud', $listedProvider['name']);
        $this->assertCount(1, $listedProvider['keys']);
        $this->assertSame('••••1234', $listedProvider['keys'][0]['masked_key']);
        $this->assertArrayNotHasKey('api_key', $listedProvider['keys'][0]);
        $this->assertStringNotContainsString($secret, $indexResponse->getContent());

        $this->patchJson("/api/ai-settings/keys/{$keyId}", [
            'label' => 'Renamed Key',
            'priority' => 3,
        ])->assertOk()
            ->assertJsonPath('status', 'updated')
            ->assertJsonPath('data.label', 'Renamed Key')
            ->assertJsonPath('data.priority', 3)
            ->assertJsonPath('data.masked_key', '••••1234');
        $this->assertSame($secret, AIProviderKey::findOrFail($keyId)->api_key);

        $emptyUpdate = $this->patchJson("/api/ai-settings/keys/{$keyId}", [
            'api_key' => '',
        ]);
        $emptyUpdate->assertOk();
        $this->assertArrayNotHasKey('api_key', $emptyUpdate->json('data'));
        $this->assertStringNotContainsString($secret, $emptyUpdate->getContent());
        $this->assertSame($secret, AIProviderKey::findOrFail($keyId)->api_key);

        $rotated = 'sk-stage6-crud-rotated-5678';
        $rotateResponse = $this->patchJson("/api/ai-settings/keys/{$keyId}", [
            'api_key' => $rotated,
        ]);
        $rotateResponse->assertOk()
            ->assertJsonPath('data.masked_key', '••••5678');
        $this->assertStringNotContainsString($rotated, $rotateResponse->getContent());
        $this->assertSame($rotated, AIProviderKey::findOrFail($keyId)->api_key);
        $rawRotated = DB::table('ai_provider_keys')->where('id', $keyId)->value('api_key');
        $this->assertStringNotContainsString($rotated, (string) $rawRotated);

        $this->deleteJson("/api/ai-settings/keys/{$keyId}")
            ->assertOk()
            ->assertJsonPath('status', 'deleted');
        $this->assertDatabaseMissing('ai_provider_keys', ['id' => $keyId]);

        $this->deleteJson("/api/ai-settings/models/{$modelId}")
            ->assertOk()
            ->assertJsonPath('status', 'deleted');
        $this->assertDatabaseMissing('ai_models', ['id' => $modelId]);
    }

    public function test_deleting_provider_cascades_models_and_keys(): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6-cascade');
        $model = $this->makeModel($provider, 'cascade-model');
        $key = $this->makeKey($provider, 'sk-stage6-cascade-1234');

        $this->deleteJson("/api/ai-settings/providers/{$provider->id}")
            ->assertOk()
            ->assertJsonPath('status', 'deleted');

        $this->assertDatabaseMissing('ai_providers', ['id' => $provider->id]);
        $this->assertDatabaseMissing('ai_models', ['id' => $model->id]);
        $this->assertDatabaseMissing('ai_provider_keys', ['id' => $key->id]);
    }

    public function test_masked_api_key_value_is_rejected_on_store_and_update(): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_validate');
        $this->makeModel($provider, 'validate-model');
        $key = $this->makeKey($provider, 'sk-stage6-valid-1234');

        $this->postJson("/api/ai-settings/providers/{$provider->id}/keys", [
            'label' => 'Masked',
            'api_key' => '••••1234',
        ])->assertStatus(422)->assertJsonValidationErrors('api_key');

        $this->patchJson("/api/ai-settings/keys/{$key->id}", [
            'api_key' => '••••1234',
        ])->assertStatus(422)->assertJsonValidationErrors('api_key');

        $this->assertSame('sk-stage6-valid-1234', $key->fresh()->api_key);
    }

    public function test_connection_test_success_for_openai_compatible(): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_conn', baseUrl: 'https://conn.stage6.test/v1');
        $this->makeModel($provider, 'stage6-chat');
        $secret = 'sk-stage6-connect-1234';
        $key = $this->makeKey($provider, $secret);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response($this->chatSuccess('pong', 'stage6-chat'), 200);
        });

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'ok')
            ->assertJsonPath('test_status', 'ok')
            ->assertJsonPath('http_status', 200)
            ->assertJsonPath('model_key', 'stage6-chat')
            ->assertJsonPath('message', 'Koneksi berhasil (HTTP 200).')
            ->assertJsonPath('data.masked_key', '••••1234')
            ->assertJsonPath('data.last_test_status', 'ok');
        $this->assertArrayNotHasKey('api_key', $response->json('data'));
        $this->assertStringNotContainsString($secret, $response->getContent());

        $this->assertCount(1, $requests);
        $request = $requests[0];
        $this->assertSame('POST', $request->method());
        $this->assertSame('https://conn.stage6.test/v1/chat/completions', $request->url());
        $this->assertSame('Bearer '.$secret, $this->headerValue($request, 'Authorization'));
        $data = $request->data();
        $this->assertSame('stage6-chat', $data['model']);
        $this->assertSame(1, $data['max_tokens']);
        $this->assertSame([['role' => 'user', 'content' => 'ping']], $data['messages']);

        $fresh = $key->fresh();
        $this->assertSame('ok', $fresh->last_test_status);
        $this->assertNotNull($fresh->last_test_at);
        $this->assertNull($fresh->last_error);
    }

    public function test_connection_test_success_for_gemini(): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_gemini', driver: 'gemini', baseUrl: 'https://gemini-conn.stage6.test/v1beta');
        $this->makeModel($provider, 'gemini-stage6');
        $secret = 'AIzaStage6ConnectSecret1234';
        $key = $this->makeKey($provider, $secret);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'pong']]]]],
            ], 200);
        });

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'ok')
            ->assertJsonPath('test_status', 'ok')
            ->assertJsonPath('http_status', 200)
            ->assertJsonPath('model_key', 'gemini-stage6')
            ->assertJsonPath('data.masked_key', '••••1234');
        $this->assertStringNotContainsString($secret, $response->getContent());

        $this->assertCount(1, $requests);
        $request = $requests[0];
        $this->assertSame('POST', $request->method());
        $this->assertSame(
            'https://gemini-conn.stage6.test/v1beta/models/gemini-stage6:generateContent',
            $request->url(),
        );
        $this->assertNull(parse_url($request->url(), PHP_URL_QUERY));
        $this->assertStringNotContainsString($secret, $request->url());
        $this->assertSame($secret, $this->headerValue($request, 'x-goog-api-key'));
        $this->assertNull($this->headerValue($request, 'Authorization'));
        $data = $request->data();
        $this->assertSame([['role' => 'user', 'parts' => [['text' => 'ping']]]], $data['contents']);
        $this->assertSame(['maxOutputTokens' => 1], $data['generationConfig']);
    }

    #[DataProvider('httpErrorStatusProvider')]
    public function test_connection_test_maps_http_errors_and_never_sets_cooldown(
        int $httpStatus,
        string $expectedStatus,
        string $expectedLabel,
    ): void {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_err_'.$httpStatus);
        $this->makeModel($provider, 'error-model');
        $key = $this->makeKey($provider, 'sk-stage6-error-1234');

        $headers = $httpStatus === 429 ? ['Retry-After' => '120'] : [];

        $this->fakeHttp(fn () => Http::response(['error' => ['message' => 'provider detail']], $httpStatus, $headers));

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'failed')
            ->assertJsonPath('test_status', $expectedStatus)
            ->assertJsonPath('http_status', $httpStatus);

        $message = (string) $response->json('message');
        $this->assertStringContainsString($expectedLabel, $message);
        $this->assertStringContainsString('(HTTP '.$httpStatus.')', $message);
        $this->assertStringContainsString('provider detail', $message);

        if ($httpStatus === 429) {
            $this->assertStringContainsString('Retry-After: 120.', $message);
        }

        $fresh = $key->fresh();
        $this->assertSame($expectedStatus, $fresh->last_test_status);
        $this->assertSame($message, $fresh->last_error);
        $this->assertNull($fresh->cooldown_until);
    }

    public static function httpErrorStatusProvider(): array
    {
        return [
            '401 invalid key' => [401, 'invalid_key', 'API key ditolak atau izin kurang'],
            '403 invalid key' => [403, 'invalid_key', 'API key ditolak atau izin kurang'],
            '404 not found' => [404, 'not_found', 'Endpoint atau model tidak ditemukan'],
            '429 rate limited' => [429, 'rate_limited', 'Rate limit atau kuota terlampaui'],
            '400 bad request' => [400, 'bad_request', 'Permintaan ditolak provider'],
            '422 bad request' => [422, 'bad_request', 'Permintaan ditolak provider'],
            '500 server error' => [500, 'server_error', 'Provider mengalami gangguan server'],
            '503 server error' => [503, 'server_error', 'Provider mengalami gangguan server'],
            '418 other http error' => [418, 'http_error', 'Provider mengembalikan error HTTP'],
        ];
    }

    #[DataProvider('invalidResponseProvider')]
    public function test_connection_test_detects_invalid_provider_response(mixed $body, string $expectedDetail): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_invalid');
        $this->makeModel($provider, 'invalid-model');
        $key = $this->makeKey($provider, 'sk-stage6-invalid-1234');

        $this->fakeHttp(fn () => Http::response($body, 200));

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'failed')
            ->assertJsonPath('test_status', 'invalid_response')
            ->assertJsonPath('http_status', 200);

        $message = (string) $response->json('message');
        $this->assertStringContainsString('Respons provider tidak valid (HTTP 200).', $message);
        $this->assertStringContainsString($expectedDetail, $message);

        $fresh = $key->fresh();
        $this->assertSame('invalid_response', $fresh->last_test_status);
        $this->assertSame($message, $fresh->last_error);
        $this->assertNull($fresh->cooldown_until);
    }

    public static function invalidResponseProvider(): array
    {
        return [
            'body non-JSON' => ['bukan json sama sekali', 'bukan json sama sekali'],
            'JSON dengan error' => [['error' => ['message' => 'kuota habis']], 'kuota habis'],
        ];
    }

    #[DataProvider('connectionFailureProvider')]
    public function test_connection_test_handles_timeout_and_connection_error(
        string $failureMessage,
        string $expectedStatus,
        string $expectedMessageStart,
    ): void {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_conn_fail');
        $this->makeModel($provider, 'failure-model');
        $key = $this->makeKey($provider, 'sk-stage6-failure-1234');

        $this->fakeHttp(fn () => Http::failedConnection($failureMessage));

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'failed')
            ->assertJsonPath('test_status', $expectedStatus);

        $this->assertNull($response->json('http_status'));
        $message = (string) $response->json('message');
        $this->assertStringStartsWith($expectedMessageStart, $message);

        $fresh = $key->fresh();
        $this->assertSame($expectedStatus, $fresh->last_test_status);
        $this->assertSame($message, $fresh->last_error);
        $this->assertNull($fresh->cooldown_until);
    }

    public static function connectionFailureProvider(): array
    {
        return [
            'timeout' => [
                'cURL error 28: Operation timed out after 5001 milliseconds',
                'timeout',
                'Permintaan melewati batas waktu (5 detik).',
            ],
            'connection error' => [
                'cURL error 7: Failed to connect to conn.stage6.test port 443',
                'connection_error',
                'Gagal terhubung ke provider: cURL error 7',
            ],
        ];
    }

    public function test_connection_test_reports_config_error_for_empty_base_url_without_sending_request(): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_nobase', baseUrl: '');
        $this->makeModel($provider, 'nobase-model');
        $key = $this->makeKey($provider, 'sk-stage6-nobase-1234');

        $http = $this->fakeHttp();

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'failed')
            ->assertJsonPath('test_status', 'config_error')
            ->assertJsonPath('message', 'Base URL provider belum diatur.');
        $this->assertNull($response->json('http_status'));
        $this->assertSame('config_error', $key->fresh()->last_test_status);
        $http->assertNothingSent();
    }

    public function test_connection_test_reports_config_error_for_unsupported_driver(): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_baddriver', driver: 'driver_aneh');
        $this->makeModel($provider, 'baddriver-model');
        $key = $this->makeKey($provider, 'sk-stage6-baddriver-1234');

        $http = $this->fakeHttp();

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'failed')
            ->assertJsonPath('test_status', 'config_error')
            ->assertJsonPath('message', 'Driver [driver_aneh] belum didukung untuk tes koneksi.');
        $this->assertSame('config_error', $key->fresh()->last_test_status);
        $http->assertNothingSent();
    }

    public function test_connection_test_reports_config_error_for_undecryptable_key(): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_badkey');
        $this->makeModel($provider, 'badkey-model');
        $key = $this->makeKey($provider, 'sk-stage6-badkey-1234');

        DB::table('ai_provider_keys')
            ->where('id', $key->id)
            ->update(['api_key' => 'bukan-ciphertext-valid']);

        $http = $this->fakeHttp();

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'failed')
            ->assertJsonPath('test_status', 'config_error')
            ->assertJsonPath('message', 'API key tidak dapat didekripsi. Periksa APP_KEY.')
            ->assertJsonPath('data.masked_key', '••••????');
        $this->assertStringNotContainsString('bukan-ciphertext-valid', $response->getContent());
        $this->assertSame('config_error', AIProviderKey::findOrFail($key->id)->last_test_status);
        $http->assertNothingSent();
    }

    public function test_connection_test_redacts_secrets_and_caps_error_length(): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_redact', baseUrl: 'https://redact.stage6.test/v1');
        $this->makeModel($provider, 'redact-model');
        $secret = 'sk-stage6/secret+redact 9999';
        $key = $this->makeKey($provider, $secret);

        $encodedRaw = rawurlencode($secret);
        $encodedForm = urlencode($secret);
        $googleToken = 'AIzaStage6AnotherSecretToken1234';
        $bearerToken = 'sk-bearertoken12345';
        $standaloneToken = 'sk-standalone12345678';
        $querySecret = 'plainquerysecret123';

        $detail = 'Gagal '.$secret
            .' | encoded '.$encodedRaw
            .' | form '.$encodedForm
            .' | header Bearer '.$bearerToken
            .' | url https://provider.test/v1?key='.$querySecret
            .' | google '.$googleToken
            .' | standalone '.$standaloneToken
            .' | '.str_repeat('x', 800);

        $this->fakeHttp(fn () => Http::response(['error' => ['message' => $detail]], 401));

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'failed')
            ->assertJsonPath('test_status', 'invalid_key')
            ->assertJsonPath('http_status', 401);

        $message = (string) $response->json('message');
        $this->assertSame(500, mb_strlen($message));
        $this->assertStringEndsWith('…', $message);
        $this->assertStringContainsString('••••9999', $message);
        $this->assertStringContainsString('Bearer [REDACTED]', $message);
        $this->assertStringContainsString('key=[REDACTED]', $message);

        $content = (string) $response->getContent();
        foreach ([$secret, $encodedRaw, $encodedForm, $bearerToken, $standaloneToken, $querySecret, $googleToken] as $needle) {
            $this->assertStringNotContainsString($needle, $message);
            $this->assertStringNotContainsString($needle, $content);
        }

        $fresh = $key->fresh();
        $this->assertSame($message, $fresh->last_error);
        $this->assertSame(500, mb_strlen((string) $fresh->last_error));
        $this->assertArrayNotHasKey('api_key', $response->json('data'));
    }

    public function test_manual_429_test_does_not_change_existing_cooldown(): void
    {
        $now = Carbon::parse('2026-12-28 10:00:00');
        Carbon::setTestNow($now);

        $this->authenticate();

        $provider = $this->makeProvider('stage6_manual_429');
        $this->makeModel($provider, 'manual-model');
        $existingCooldown = $now->copy()->addMinutes(10);
        $key = $this->makeKey($provider, 'sk-stage6-manual-1234', 1, [
            'cooldown_until' => $existingCooldown,
        ]);

        $this->fakeHttp(fn () => Http::response(
            ['error' => ['message' => 'too many requests']],
            429,
            ['Retry-After' => '120'],
        ));

        $response = $this->postJson("/api/ai-settings/keys/{$key->id}/test");

        $response->assertOk()
            ->assertJsonPath('result', 'failed')
            ->assertJsonPath('test_status', 'rate_limited')
            ->assertJsonPath('http_status', 429);
        $this->assertStringContainsString('Retry-After: 120.', (string) $response->json('message'));

        $fresh = $key->fresh();
        $this->assertTrue($fresh->cooldown_until->equalTo($existingCooldown));
    }

    public function test_connection_test_validates_missing_active_model_and_foreign_model_id(): void
    {
        $this->authenticate();

        $providerA = $this->makeProvider('stage6_val_a');
        $inactiveModel = $this->makeModel($providerA, 'inactive-model');
        $inactiveModel->update(['is_active' => false]);
        $keyA = $this->makeKey($providerA, 'sk-stage6-val-a-1234');

        $http = $this->fakeHttp();

        $noActiveModel = $this->postJson("/api/ai-settings/keys/{$keyA->id}/test");
        $noActiveModel->assertStatus(422);
        $this->assertSame(
            ['Provider ini belum memiliki model aktif untuk diuji.'],
            $noActiveModel->json('errors.model_id'),
        );

        $providerB = $this->makeProvider('stage6_val_b');
        $this->makeModel($providerB, 'active-model-b');
        $keyB = $this->makeKey($providerB, 'sk-stage6-val-b-1234');

        $foreignModel = $this->postJson("/api/ai-settings/keys/{$keyB->id}/test", [
            'model_id' => $inactiveModel->id,
        ]);
        $foreignModel->assertStatus(422);
        $this->assertSame(
            ['Model tidak ditemukan pada provider key ini.'],
            $foreignModel->json('errors.model_id'),
        );

        $http->assertNothingSent();
    }

    public function test_connection_test_uses_explicit_model_id_and_defaults_to_first_active_model(): void
    {
        $this->authenticate();

        $provider = $this->makeProvider('stage6_model_choice');
        $firstModel = $this->makeModel($provider, 'stage6-first');
        $secondModel = $this->makeModel($provider, 'stage6-second');
        $key = $this->makeKey($provider, 'sk-stage6-choice-1234');

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response($this->chatSuccess('pong', 'stage6-second'), 200);
        });

        $this->postJson("/api/ai-settings/keys/{$key->id}/test", [
            'model_id' => $secondModel->id,
        ])->assertOk()
            ->assertJsonPath('result', 'ok')
            ->assertJsonPath('model_key', 'stage6-second');

        $this->assertCount(1, $requests);
        $this->assertSame('stage6-second', $requests[0]->data()['model']);

        $defaultRequests = [];
        $this->fakeHttp(function (Request $request) use (&$defaultRequests) {
            $defaultRequests[] = $request;

            return Http::response($this->chatSuccess('pong', 'stage6-first'), 200);
        });

        $this->postJson("/api/ai-settings/keys/{$key->id}/test")
            ->assertOk()
            ->assertJsonPath('result', 'ok')
            ->assertJsonPath('model_key', 'stage6-first');

        $this->assertCount(1, $defaultRequests);
        $this->assertSame('stage6-first', $defaultRequests[0]->data()['model']);
        $this->assertSame($firstModel->id, $firstModel->fresh()->id);
    }
}
