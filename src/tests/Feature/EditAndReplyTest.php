<?php

namespace Tests\Feature;

use App\Modules\AIGateway\Services\ModelRouter;
use App\Modules\Chat\Models\Conversation;
use App\Modules\Chat\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class EditAndReplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_edit_keeps_the_old_history(): void
    {
        $this->mock(ModelRouter::class)
            ->shouldReceive('dispatch')->once()->andThrow(new RuntimeException('provider mati'));

        $conversation = Conversation::create(['title' => 'uji'])->fresh();
        $ids = [];
        foreach ([['user', 'a'], ['assistant', 'b'], ['user', 'c'], ['assistant', 'd']] as [$role, $content]) {
            $ids[] = $conversation->messages()->create(['role' => $role, 'content' => $content])->id;
        }

        try {
            app(ChatService::class)->editAndReply($conversation, $conversation->messages()->find($ids[0]), 'baru');
            $this->fail('Seharusnya melempar error.');
        } catch (RuntimeException $e) {
            $this->assertSame('provider mati', $e->getMessage());
        }

        $this->assertSame(['a', 'b', 'c', 'd'], $conversation->messages()->orderBy('id')->pluck('content')->all());
    }
}
