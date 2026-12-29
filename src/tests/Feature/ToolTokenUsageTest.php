<?php

namespace Tests\Feature;

use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\Services\ModelRouter;
use App\Modules\AIGateway\Services\ProjectFileTools;
use App\Modules\AIResourceManager\Models\AIUsageLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesAIGatewayFixtures;
use Tests\TestCase;

class ToolTokenUsageTest extends TestCase
{
    use CreatesAIGatewayFixtures, RefreshDatabase;

    public function test_tokens_of_all_tool_turns_are_summed(): void
    {
        config(['ai.default' => 'no_default_provider']);
        $this->mock(ProjectFileTools::class)->shouldReceive('execute')->once()->andReturn(['ok' => true]);

        $provider = $this->makeProvider('primary', 10);
        $this->makeModel($provider, 'primary-model');
        $this->makeKey($provider, 'sk-test-tool-usage-1111', 1);

        $calls = 0;
        $this->fakeHttp(function () use (&$calls) {
            $message = ++$calls === 1
                ? ['role' => 'assistant', 'content' => '', 'tool_calls' => [['id' => '1', 'type' => 'function', 'function' => ['name' => 'x', 'arguments' => '{}']]]]
                : ['role' => 'assistant', 'content' => 'selesai.'];

            return Http::response([
                'choices' => [['message' => $message, 'finish_reason' => 'stop']],
                'usage' => ['prompt_tokens' => 80, 'completion_tokens' => 20, 'total_tokens' => 100],
            ]);
        });

        $response = app(ModelRouter::class)->dispatch(new AIRequest(
            messages: [['role' => 'user', 'content' => 'ping']],
            tools: [['type' => 'function', 'function' => ['name' => 'x']]],
        ));

        $this->assertSame(200, $response->actualTokens);
        $this->assertSame(200, AIUsageLog::query()->firstOrFail()->actual_tokens);
    }
}
