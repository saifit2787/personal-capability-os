<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\Providers\GeminiProvider;
use App\Modules\Chat\Models\ChatAttachment;
use App\Modules\Chat\Models\Conversation;
use App\Modules\Chat\Services\OpenCodeCliService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesAIGatewayFixtures;
use Tests\TestCase;

class ChatAttachmentTest extends TestCase
{
    use CreatesAIGatewayFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config([
            'ai.default' => 'no_default_provider',
            'ai.fallback_order' => [],
            'chat.attachments.disk' => 'local',
        ]);
    }

    private function actingAsApiUser(): User
    {
        return User::factory()->create();
    }

    public function test_upload_document_and_reject_unsupported_extension(): void
    {
        $user = $this->actingAsApiUser();
        $conversation = Conversation::create(['title' => 'uji'])->fresh();

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->post('/api/chat/attachments', [
                'conversation_id' => $conversation->id,
                'file' => UploadedFile::fake()->createWithContent('catatan.txt', 'halo isi dokumen'),
            ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('data.original_name', 'catatan.txt')
            ->assertJsonPath('data.kind', 'document');

        $attachment = ChatAttachment::findOrFail($response->json('data.id'));
        $this->assertSame($conversation->id, $attachment->conversation_id);
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertStringContainsString('/chat/attachments/'.$attachment->id, $response->json('data.url'));

        $bad = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->post('/api/chat/attachments', [
                'file' => UploadedFile::fake()->createWithContent('virus.exe', 'MZ'),
            ]);
        $bad->assertStatus(422)->assertJsonPath('message', 'Jenis file .exe tidak didukung. Gunakan gambar atau dokumen yang diizinkan.');

        $delete = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->deleteJson('/api/chat/attachments/'.$attachment->id);
        $delete->assertOk();
        $this->assertDatabaseMissing('chat_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_document_attachment_is_sent_as_text_context_and_stored_on_message(): void
    {
        $provider = $this->makeProvider('primary', 5);
        $model = $this->makeModel($provider, 'primary-model');
        $this->makeKey($provider, 'sk-test-attach-1111', 1);
        $this->fakeHttp(fn () => Http::response($this->chatSuccess('isi dokumen sudah dibaca'), 200));

        $user = $this->actingAsApiUser();
        $conversation = Conversation::create(['title' => 'uji'])->fresh();

        $upload = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->post('/api/chat/attachments', [
                'conversation_id' => $conversation->id,
                'file' => UploadedFile::fake()->createWithContent('catatan.txt', 'rahasia: kode 12345'),
            ])->assertCreated();
        $attachmentId = $upload->json('data.id');

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'tolong baca lampirannya',
                'model_id' => $model->id,
                'attachment_ids' => [$attachmentId],
            ]);

        $response->assertOk()->assertJsonPath('status', 'ok');
        $userMessage = $conversation->messages()->where('role', 'user')->firstOrFail();
        $attachment = ChatAttachment::findOrFail($attachmentId);
        $this->assertSame($userMessage->id, $attachment->message_id);

        $this->assertCount(1, $userMessage->attachments);
        $this->assertSame('catatan.txt', $userMessage->attachments[0]->original_name);

        Http::assertSent(function (Request $request) {
            $system = collect($request->data()['messages'] ?? [])->firstWhere('role', 'system');
            $text = is_array($system['content'] ?? null) ? json_encode($system['content']) : (string) ($system['content'] ?? '');

            return str_contains($text, 'rahasia: kode 12345')
                && str_contains($text, 'catatan.txt');
        });
    }

    public function test_image_attachment_is_injected_as_multimodal_and_skips_opencode_cli(): void
    {
        $provider = $this->makeProvider('primary', 5);
        $this->makeModel($provider, 'primary-model');
        $this->makeKey($provider, 'sk-test-attach-2222', 1);
        $this->fakeHttp(fn () => Http::response($this->chatSuccess('gambar terlihat'), 200));

        $this->mock(OpenCodeCliService::class, function ($mock) {
            $mock->shouldNotReceive('send');
        });

        $user = $this->actingAsApiUser();
        $conversation = Conversation::create(['title' => 'uji'])->fresh();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9ZQmcAAAAASUVORK5CYII=');

        $upload = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->post('/api/chat/attachments', [
                'conversation_id' => $conversation->id,
                'file' => UploadedFile::fake()->createWithContent('foto.png', $png),
            ])->assertCreated()
            ->assertJsonPath('data.kind', 'image');

        $attachmentId = $upload->json('data.id');

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'apa isi gambar ini?',
                'attachment_ids' => [$attachmentId],
            ]);

        $response->assertOk()->assertJsonPath('status', 'ok');

        Http::assertSent(function (Request $request) {
            $messages = $request->data()['messages'] ?? [];
            $lastUser = collect($messages)->reverse()->firstWhere('role', 'user');
            $content = $lastUser['content'] ?? null;

            return is_array($content)
                && collect($content)->contains(fn ($p) => ($p['type'] ?? null) === 'text' && ($p['text'] ?? '') === 'apa isi gambar ini?')
                && collect($content)->contains(fn ($p) => ($p['type'] ?? null) === 'image_url'
                    && str_starts_with($p['image_url']['url'] ?? '', 'data:image/png;base64,'));
        });
    }

    public function test_explicit_opencode_cli_rejects_image_attachment(): void
    {
        $user = $this->actingAsApiUser();
        $conversation = Conversation::create(['title' => 'uji'])->fresh();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9ZQmcAAAAASUVORK5CYII=');

        $upload = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->post('/api/chat/attachments', [
                'conversation_id' => $conversation->id,
                'file' => UploadedFile::fake()->createWithContent('foto.png', $png),
            ])->assertCreated();

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'lihat gambar',
                'opencode_cli' => true,
                'attachment_ids' => [$upload->json('data.id')],
            ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_gemini_provider_converts_image_parts_to_inline_data(): void
    {
        $this->fakeHttp(fn () => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'ok']]]]],
            'usageMetadata' => ['promptTokenCount' => 1, 'candidatesTokenCount' => 1, 'totalTokenCount' => 2],
        ], 200));

        $provider = new GeminiProvider([
            'api_key' => 'test-key',
            'base_url' => 'https://gemini.test/v1beta',
            'model' => 'gemini-test',
        ]);

        $provider->generate(new AIRequest(messages: [
            ['role' => 'system', 'content' => 'sistem'],
            ['role' => 'user', 'content' => [
                ['type' => 'text', 'text' => 'lihat gambar'],
                ['type' => 'image_url', 'image_url' => ['url' => 'data:image/png;base64,AAAA']],
            ]],
        ]));

        Http::assertSent(function (Request $request) {
            $parts = $request->data()['contents'][0]['parts'] ?? [];

            return ($parts[0]['text'] ?? '') === 'lihat gambar'
                && ($parts[1]['inline_data']['mime_type'] ?? '') === 'image/png'
                && ($parts[1]['inline_data']['data'] ?? '') === 'AAAA';
        });
    }

    public function test_editing_message_can_remove_attachment_and_deletes_file(): void
    {
        config(['chat.recent_pairs' => 1]);
        $provider = $this->makeProvider('primary', 5);
        $model = $this->makeModel($provider, 'primary-model');
        $this->makeKey($provider, 'sk-test-attach-3333', 1);
        $this->fakeHttp(fn () => Http::response($this->chatSuccess('jawaban'), 200));

        $user = $this->actingAsApiUser();
        $conversation = Conversation::create(['title' => 'uji'])->fresh();
        $upload = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->post('/api/chat/attachments', [
                'conversation_id' => $conversation->id,
                'file' => UploadedFile::fake()->createWithContent('hapus.txt', 'isi sementara'),
            ])->assertCreated();
        $attachment = ChatAttachment::findOrFail($upload->json('data.id'));
        $path = $attachment->path;

        $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson("/api/conversations/{$conversation->id}/messages", [
                'content' => 'dengan lampiran',
                'model_id' => $model->id,
                'attachment_ids' => [$attachment->id],
            ])->assertOk();

        $userMessage = $conversation->messages()->where('role', 'user')->firstOrFail();
        $this->assertSame($userMessage->id, $attachment->fresh()->message_id);

        $edit = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->patchJson("/api/conversations/{$conversation->id}/messages/{$userMessage->id}", [
                'content' => 'tanpa lampiran',
                'attachment_ids' => [],
            ]);

        $edit->assertOk()->assertJsonPath('status', 'ok');
        $this->assertDatabaseMissing('chat_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
    }
}
