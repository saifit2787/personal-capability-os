<?php

namespace Tests\Feature;

use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\Services\BrowserTools;
use App\Modules\AIGateway\Services\ChatTools;
use App\Modules\AIGateway\Services\ModelRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesAIGatewayFixtures;
use Tests\TestCase;

class BrowserToolsTest extends TestCase
{
    use CreatesAIGatewayFixtures, RefreshDatabase;

    private function browserConfig(): void
    {
        config([
            'browser_tools.enabled' => true,
            'browser_tools.url' => 'http://bridge.test',
            'browser_tools.token' => 'test-token',
            'browser_tools.timeout' => 5,
            'browser_tools.max_snapshot_chars' => 4000,
        ]);
    }

    public function test_definisi_tools_browser_ada_dan_bisa_dimatikan(): void
    {
        config(['browser_tools.enabled' => true]);
        $names = collect(app(ChatTools::class)->definitions())->pluck('function.name')->all();
        $this->assertContains('browser_open', $names);
        $this->assertContains('browser_snapshot', $names);
        $this->assertContains('browser_click', $names);
        $this->assertContains('browser_fill', $names);
        $this->assertContains('read_project_file', $names);

        config(['browser_tools.enabled' => false]);
        $names = collect(app(ChatTools::class)->definitions())->pluck('function.name')->all();
        $this->assertNotContains('browser_open', $names);
        $this->assertContains('read_project_file', $names);
    }

    public function test_browser_open_memanggil_bridge_dengan_token_dan_url(): void
    {
        $this->browserConfig();
        Http::fake([
            'http://bridge.test/open' => Http::response([
                'ok' => true,
                'url' => 'https://example.com',
                'title' => 'Contoh',
                'elements' => 'e1 <a> "Masuk" [href=/login]',
                'text' => 'Halaman contoh',
            ]),
        ]);

        $result = app(BrowserTools::class)->execute('browser_open', ['url' => 'https://example.com']);

        $this->assertTrue($result['ok']);
        $this->assertSame('Contoh', $result['title']);
        Http::assertSent(fn (Request $request) => $request->url() === 'http://bridge.test/open'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['url'] === 'https://example.com');
    }

    public function test_url_selain_http_ditolak_tanpa_request(): void
    {
        $this->browserConfig();
        Http::fake();

        $result = app(BrowserTools::class)->execute('browser_open', ['url' => 'file:///C:/Windows/win.ini']);

        $this->assertArrayHasKey('error', $result);
        Http::assertNothingSent();
    }

    public function test_error_bridge_dikembalikan_rapi(): void
    {
        $this->browserConfig();
        Http::fake([
            'http://bridge.test/click' => Http::response(['ok' => false, 'error' => 'Ref tidak ditemukan; panggil browser_snapshot dulu.'], 422),
        ]);

        $result = app(BrowserTools::class)->execute('browser_click', ['ref' => 'e9']);

        $this->assertSame('Ref tidak ditemukan; panggil browser_snapshot dulu.', $result['error']);
    }

    public function test_model_router_menjalankan_tool_browser_lewat_chat_tools(): void
    {
        $this->browserConfig();
        config(['ai.default' => 'no_default_provider']);

        $provider = $this->makeProvider('primary', 10);
        $this->makeModel($provider, 'primary-model');
        $this->makeKey($provider, 'sk-test-browser-1111', 1);

        $calls = 0;
        $bridgeHits = [];
        $this->fakeHttp(function (Request $request) use (&$calls, &$bridgeHits) {
            if (str_contains($request->url(), 'bridge.test')) {
                $bridgeHits[] = $request->url();

                return Http::response([
                    'ok' => true,
                    'url' => 'https://example.com',
                    'title' => 'Contoh',
                    'elements' => 'e1 <button> "Kirim"',
                    'text' => 'Isi halaman',
                ]);
            }

            $calls++;
            $message = $calls === 1
                ? [
                    'role' => 'assistant',
                    'content' => '',
                    'tool_calls' => [[
                        'id' => 'call-1',
                        'type' => 'function',
                        'function' => ['name' => 'browser_open', 'arguments' => json_encode(['url' => 'https://example.com'])],
                    ]],
                ]
                : ['role' => 'assistant', 'content' => 'Selesai membuka halaman.'];

            return Http::response([
                'choices' => [['message' => $message, 'finish_reason' => 'stop']],
                'usage' => ['prompt_tokens' => 80, 'completion_tokens' => 20, 'total_tokens' => 100],
            ]);
        });

        $response = app(ModelRouter::class)->dispatch(new AIRequest(
            messages: [['role' => 'user', 'content' => 'Buka example.com']],
            tools: app(ChatTools::class)->definitions(),
        ));

        $this->assertSame('Selesai membuka halaman.', $response->content);
        $this->assertSame(['http://bridge.test/open'], $bridgeHits);
    }
}
