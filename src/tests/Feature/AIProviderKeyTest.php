<?php

namespace Tests\Feature;

use App\Modules\AIGateway\Models\AIProviderKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesAIGatewayFixtures;
use Tests\TestCase;

class AIProviderKeyTest extends TestCase
{
    use CreatesAIGatewayFixtures, RefreshDatabase;

    public function test_api_key_is_encrypted_hidden_and_masked(): void
    {
        $provider = $this->makeProvider('stage6_encryption');
        $secret = 'sk-stage6-encryption-abcd';
        $key = $this->makeKey($provider, $secret);

        $raw = DB::table('ai_provider_keys')->where('id', $key->id)->value('api_key');

        $this->assertIsString($raw);
        $this->assertNotSame($secret, $raw);
        $this->assertStringNotContainsString($secret, $raw);

        $fresh = $key->fresh();
        $this->assertSame($secret, $fresh->api_key);
        $this->assertSame('••••abcd', $fresh->masked_key);
        $this->assertSame('••••', AIProviderKey::maskString(''));

        $array = $fresh->toArray();
        $this->assertArrayNotHasKey('api_key', $array);
        $this->assertSame('••••abcd', $array['masked_key']);
        $this->assertStringNotContainsString($secret, (string) json_encode($array));
    }

    public function test_import_env_keys_command_is_dry_run_safe_and_idempotent(): void
    {
        $secret = 'sk-stage6-import-secret-1234';

        config(['ai.providers' => [
            'testprov' => [
                'driver' => 'openai_compatible',
                'api_key' => $secret,
                'base_url' => 'https://import.stage6.test/v1',
                'model' => 'import-model',
                'timeout' => 5,
            ],
        ]]);

        $this->artisan('ai:import-env-keys', ['--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseCount('ai_providers', 0);
        $this->assertDatabaseCount('ai_provider_keys', 0);

        $this->artisan('ai:import-env-keys')->assertSuccessful();
        $this->assertDatabaseHas('ai_providers', [
            'name' => 'testprov',
            'driver' => 'openai_compatible',
            'base_url' => 'https://import.stage6.test/v1',
            'timeout' => 5,
        ]);
        $this->assertDatabaseCount('ai_provider_keys', 1);

        $key = AIProviderKey::query()->firstOrFail();
        $this->assertSame($secret, $key->api_key);
        $this->assertSame('••••1234', $key->masked_key);
        $this->assertSame('TESTPROV_API_KEY (.env)', $key->label);
        $this->assertSame(1, $key->priority);
        $this->assertTrue($key->is_active);

        $raw = DB::table('ai_provider_keys')->where('id', $key->id)->value('api_key');
        $this->assertNotSame($secret, $raw);
        $this->assertStringNotContainsString($secret, (string) $raw);

        $this->artisan('ai:import-env-keys')->assertSuccessful();
        $this->assertDatabaseCount('ai_provider_keys', 1);
    }
}
