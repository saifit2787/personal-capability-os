<?php

namespace Tests\Support;

use App\Modules\AIGateway\Models\AIModel;
use App\Modules\AIGateway\Models\AIProvider;
use App\Modules\AIGateway\Models\AIProviderKey;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

trait CreatesAIGatewayFixtures
{
    protected function makeProvider(
        string $name,
        int $priority = 10,
        string $driver = 'openai_compatible',
        ?string $baseUrl = null,
        bool $isActive = true,
    ): AIProvider {
        return AIProvider::create([
            'name' => $name,
            'driver' => $driver,
            'base_url' => $baseUrl ?? "https://stage6.test/{$name}/v1",
            'timeout' => 5,
            'priority' => $priority,
            'is_active' => $isActive,
            'type' => 'api',
        ]);
    }

    protected function makeModel(AIProvider $provider, ?string $modelKey = null): AIModel
    {
        return AIModel::create([
            'provider_id' => $provider->id,
            'model_key' => $modelKey ?? "model-{$provider->name}",
            'capability_tier' => 'standard',
            'input_cost' => 0,
            'output_cost' => 0,
            'is_free' => true,
            'is_active' => true,
        ]);
    }

    protected function makeKey(AIProvider $provider, string $secret, int $priority = 1, array $extra = []): AIProviderKey
    {
        return AIProviderKey::create(array_merge([
            'provider_id' => $provider->id,
            'label' => "key-{$priority}",
            'api_key' => $secret,
            'priority' => $priority,
            'is_active' => true,
        ], $extra));
    }

    protected function chatSuccess(string $content, string $model = 'test-model'): array
    {
        return [
            'model' => $model,
            'choices' => [[
                'message' => ['role' => 'assistant', 'content' => $content],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 1, 'completion_tokens' => 1, 'total_tokens' => 2],
        ];
    }

    protected function fakeHttp(?callable $callback = null): Factory
    {
        $http = new Factory;
        Http::swap($http);
        $http->preventStrayRequests();
        $http->fake($callback ?? fn () => Http::response());

        return $http;
    }

    protected function headerValue(Request $request, string $name): ?string
    {
        $value = $request->header($name);
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
