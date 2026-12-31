<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\Services\ModelRouter;
use App\Modules\Chat\Models\Conversation;
use App\Modules\Chat\Services\OpenCodeCliService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\Support\CreatesAIGatewayFixtures;
use Tests\TestCase;

class ToolCapableRoutingTest extends TestCase
{
    use CreatesAIGatewayFixtures, RefreshDatabase;

    public function test_auto_mode_with_tools_skips_opencode_cli_and_uses_tool_capable_provider(): void
    {
        config(['ai.default' => 'no_default_provider', 'ai.fallback_order' => []]);
        $this->mock(OpenCodeCliService::class, function ($mock) {
            $mock->shouldNotReceive('send');
        });

        $provider = $this->makeProvider('primary', 5);
        $this->makeModel($provider, 'primary-model');
        $this->makeKey($provider, 'sk-test-tool-route-1111', 1);

        $this->fakeHttp(fn () => Http::response($this->chatSuccess('jawaban memakai tools'), 200));

        $user = User::factory()->create();
        $conversation = Conversation::create(['title' => 'uji'])->fresh();

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'buka browser',
                'use_tools' => true,
            ]);

        $response->assertOk()->assertJsonPath('status', 'ok');
        $assistant = $conversation->messages()->where('role', 'assistant')->firstOrFail();
        $this->assertSame('primary', $assistant->provider_name);
        $this->assertSame('jawaban memakai tools', $assistant->content);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/primary/')
            && ! empty($request->data()['tools'] ?? []));
    }

    public function test_router_skips_provider_without_tool_support_when_tools_requested(): void
    {
        config(['ai.default' => 'no_default_provider', 'ai.fallback_order' => []]);

        $gemini = $this->makeProvider('gemini', 1, 'gemini');
        $this->makeModel($gemini, 'gemini-test');
        $this->makeKey($gemini, 'sk-test-gemini-1111', 1);

        $primary = $this->makeProvider('primary', 10);
        $this->makeModel($primary, 'primary-model');
        $this->makeKey($primary, 'sk-test-primary-1111', 1);

        $this->fakeHttp(fn () => Http::response($this->chatSuccess('dari primary'), 200));

        $response = app(ModelRouter::class)->dispatch(new AIRequest(
            messages: [['role' => 'user', 'content' => 'ping']],
            tools: [['type' => 'function', 'function' => ['name' => 'x']]],
        ));

        $this->assertSame('dari primary', $response->content);
        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'gemini'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/primary/')
            && ! empty($request->data()['tools'] ?? []));
    }

    public function test_pinned_model_without_tool_support_is_rejected(): void
    {
        config(['ai.default' => 'no_default_provider', 'ai.fallback_order' => []]);

        $gemini = $this->makeProvider('gemini', 1, 'gemini');
        $model = $this->makeModel($gemini, 'gemini-test');
        $this->makeKey($gemini, 'sk-test-gemini-2222', 1);

        $this->fakeHttp(fn () => Http::response([], 500));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('tidak mendukung tool calling');

        try {
            app(ModelRouter::class)->dispatch(new AIRequest(
                messages: [['role' => 'user', 'content' => 'ping']],
                metadata: ['pin_model_id' => $model->id],
                tools: [['type' => 'function', 'function' => ['name' => 'x']]],
            ));
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_auto_mode_without_tools_still_uses_opencode_cli(): void
    {
        config(['ai.default' => 'no_default_provider', 'ai.fallback_order' => []]);

        $conversation = Conversation::create(['title' => 'uji'])->fresh();
        $userMessage = $conversation->messages()->create(['role' => 'user', 'content' => 'halo']);
        $assistantMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'content' => 'hai',
            'provider_name' => 'opencode_cli',
        ]);

        $this->mock(OpenCodeCliService::class, function ($mock) use ($userMessage, $assistantMessage) {
            $mock->shouldReceive('send')->once()->andReturn([$userMessage, $assistantMessage]);
        });

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'halo',
            ]);

        $response->assertOk()->assertJsonPath('status', 'ok');
    }
}
