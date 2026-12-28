<?php

namespace Tests\Feature;

use App\Modules\Chat\Models\Conversation;
use App\Modules\Chat\Services\OpenCodeCliService;
use App\Modules\Projects\Jobs\UpdateContextCard;
use App\Modules\Projects\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OpenCodeCardQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'opencode_cli.base_url' => 'http://opencode.test',
            'opencode_cli.username' => 'opencode',
            'opencode_cli.password' => 'rahasia',
            'opencode_cli.directory' => 'D:\\projects\\personal-capability-os',
            'opencode_cli.allowed_roots' => ['D:\\'],
            'opencode_cli.agent' => 'build',
            'opencode_cli.model' => 'opencode/deepseek-v4.1-flash-free',
            'opencode_cli.timeout' => 10,
        ]);
    }

    private function fakeOpenCode(): void
    {
        Http::fake(function (Request $request) {
            $method = $request->method();
            $path = parse_url($request->url(), PHP_URL_PATH) ?: '';

            if ($method === 'POST' && $path === '/api/session') {
                return Http::response(['data' => ['id' => 'ses_test_1']]);
            }
            if ($method === 'POST' && $path === '/api/session/ses_test_1/prompt') {
                return Http::response(['data' => ['id' => 'msg_user_1', 'time' => ['created' => 1000]]]);
            }
            if ($method === 'POST' && $path === '/api/experimental/session/ses_test_1/wait') {
                return Http::response(['data' => []]);
            }
            if ($method === 'GET' && $path === '/api/session/ses_test_1/message') {
                return Http::response(['data' => [
                    ['id' => 'msg_user_1', 'type' => 'user', 'content' => []],
                    [
                        'id' => 'msg_asst_1',
                        'type' => 'assistant',
                        'content' => [['type' => 'text', 'text' => 'Sidebar selesai didesain ulang.']],
                        'model' => ['providerID' => 'opencode', 'id' => 'deepseek-v4.1-flash-free'],
                        'tokens' => ['input' => 10, 'output' => 5, 'reasoning' => 0],
                    ],
                ]]);
            }

            return Http::response(['message' => 'unexpected '.$method.' '.$path], 500);
        });
    }

    public function test_open_code_reply_in_project_queues_card_evaluation(): void
    {
        Queue::fake();
        $this->fakeOpenCode();

        $project = Project::create(['title' => 'Proyek Uji', 'goal' => 'Tujuan']);
        $project->context_card = [
            'goal' => 'Tujuan',
            'done' => '',
            'doing' => '- desain sidebar',
            'next' => '',
            'decisions' => '',
        ];
        $project->save();

        $conversation = Conversation::create(['project_id' => $project->id, 'title' => 'Uji']);

        [$userMessage, $assistantMessage] = app(OpenCodeCliService::class)
            ->send($conversation, 'sidebar kiri, tlg desain ulang');

        Queue::assertPushed(UpdateContextCard::class, fn (UpdateContextCard $job) => $job->projectId === $project->id
            && $job->questionId === $userMessage->id
            && $job->answerId === $assistantMessage->id);
        $this->assertSame('queued', Cache::get("card_eval:{$project->id}"));
    }

    public function test_open_code_reply_outside_project_does_not_queue_card_evaluation(): void
    {
        Queue::fake();
        $this->fakeOpenCode();

        $conversation = Conversation::create(['project_id' => null, 'title' => 'Uji']);

        app(OpenCodeCliService::class)->send($conversation, 'halo tanpa proyek');

        Queue::assertNotPushed(UpdateContextCard::class);
    }
}
