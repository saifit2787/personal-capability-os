<?php

namespace Tests\Feature;

use App\Modules\Chat\Models\Conversation;
use App\Modules\Chat\Models\Message;
use App\Modules\Projects\Jobs\UpdateContextCard;
use App\Modules\Projects\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesAIGatewayFixtures;
use Tests\TestCase;

class UpdateContextCardTest extends TestCase
{
    use CreatesAIGatewayFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.default' => 'stage6_no_default_provider',
            'chat.card_provider' => 'gemini',
            'chat.card_model' => null,
        ]);
    }

    /** @return array{0: Project, 1: Message, 2: Message} */
    private function makeCardScenario(): array
    {
        $project = Project::create([
            'title' => 'Proyek Uji',
            'goal' => 'Tujuan awal',
        ]);
        $project->context_card = [
            'goal' => 'Tujuan awal',
            'done' => '- langkah satu',
            'doing' => '- langkah dua',
            'next' => '- langkah tiga',
            'decisions' => '',
        ];
        $project->save();

        $conversation = Conversation::create([
            'project_id' => $project->id,
            'title' => 'Uji kartu',
        ]);
        $question = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Saya sudah menyelesaikan langkah dua.',
        ]);
        $answer = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'Baik, langkah dua selesai.',
        ]);

        return [$project, $question, $answer];
    }

    private function geminiSuccess(string $text): array
    {
        return [
            'candidates' => [[
                'content' => ['parts' => [['text' => $text]]],
                'finishReason' => 'STOP',
            ]],
            'usageMetadata' => [
                'promptTokenCount' => 10,
                'candidatesTokenCount' => 10,
                'totalTokenCount' => 20,
            ],
        ];
    }

    public function test_evaluator_memakai_gemini_lebih_dulu_dan_memperbarui_kartu(): void
    {
        $gemini = $this->makeProvider('gemini', 20, 'gemini', 'https://gemini.test/v1beta');
        $this->makeModel($gemini, 'gemini-3.5-flash-lite');
        $this->makeKey($gemini, 'gemini-secret-1234');

        $other = $this->makeProvider('lain', 1);
        $this->makeModel($other, 'model-lain');
        $this->makeKey($other, 'other-secret-1234');

        [$project, $question, $answer] = $this->makeCardScenario();

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            $json = json_encode([
                'done' => "- langkah satu\n- langkah dua",
                'doing' => '',
                'next' => '- langkah tiga',
                'decisions' => '',
            ]);

            // Bungkus dengan pagar kode Markdown untuk menguji ekstraksi JSON.
            return Http::response($this->geminiSuccess("```json\n{$json}\n```"));
        });

        (new UpdateContextCard($project->id, $question->id, $answer->id))->handle();

        $this->assertCount(1, $requests);
        $this->assertStringContainsString(
            'gemini.test/v1beta/models/gemini-3.5-flash-lite:generateContent',
            $requests[0]->url()
        );
        $this->assertStringContainsString('key=gemini-secret-1234', $requests[0]->url());

        $project->refresh();
        $this->assertSame('- langkah satu'."\n".'- langkah dua', $project->context_card['done']);
        $this->assertSame('Tujuan awal', $project->context_card['goal']);
        $this->assertSame('updated', Cache::get("card_eval:{$project->id}"));
    }

    public function test_evaluator_fallback_ke_provider_lain_saat_gemini_gagal(): void
    {
        $gemini = $this->makeProvider('gemini', 20, 'gemini', 'https://gemini.test/v1beta');
        $this->makeModel($gemini, 'gemini-3.5-flash-lite');
        $this->makeKey($gemini, 'gemini-secret-1234');

        $other = $this->makeProvider('lain', 1);
        $this->makeModel($other, 'model-lain');
        $this->makeKey($other, 'other-secret-1234');

        [$project, $question, $answer] = $this->makeCardScenario();

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            if (str_contains($request->url(), 'gemini.test')) {
                return Http::response(['error' => 'boom'], 500);
            }

            return Http::response($this->chatSuccess(json_encode([
                'done' => "- langkah satu\n- langkah dua",
                'doing' => '',
                'next' => '- langkah tiga',
                'decisions' => '',
            ]), 'model-lain'));
        });

        (new UpdateContextCard($project->id, $question->id, $answer->id))->handle();

        $this->assertCount(2, $requests);
        $this->assertStringContainsString('gemini.test', $requests[0]->url());
        $this->assertStringContainsString('stage6.test/lain/v1/chat/completions', $requests[1]->url());

        $project->refresh();
        $this->assertStringContainsString('langkah dua', $project->context_card['done']);
        $this->assertSame('updated', Cache::get("card_eval:{$project->id}"));
    }

    public function test_kartu_proyek_baru_dibuat_dari_chat_pertama(): void
    {
        $gemini = $this->makeProvider('gemini', 20, 'gemini', 'https://gemini.test/v1beta');
        $this->makeModel($gemini, 'gemini-3.5-flash-lite');
        $this->makeKey($gemini, 'gemini-secret-1234');

        $project = Project::create([
            'title' => 'Proyek Baru',
            'goal' => '',
        ]);
        $conversation = Conversation::create([
            'project_id' => $project->id,
            'title' => 'Uji kartu baru',
        ]);
        $question = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Saya mau membuat aplikasi kasir, mulai dari desain database.',
        ]);
        $answer = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'Baik, mulai dari desain tabel produk dan transaksi.',
        ]);

        $requests = [];
        $this->fakeHttp(function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response($this->geminiSuccess(json_encode([
                'goal' => 'Membuat aplikasi kasir',
                'done' => '',
                'doing' => '- desain database',
                'next' => '- membuat tabel produk',
                'decisions' => '- gunakan MariaDB',
            ])));
        });

        (new UpdateContextCard($project->id, $question->id, $answer->id))->handle();

        $this->assertCount(1, $requests);
        $project->refresh();
        $this->assertSame('Membuat aplikasi kasir', $project->context_card['goal']);
        $this->assertSame('- desain database', $project->context_card['doing']);
        $this->assertSame('- membuat tabel produk', $project->context_card['next']);
        $this->assertSame('- gunakan MariaDB', $project->context_card['decisions']);
        $this->assertNull($project->context_card_previous);
        $this->assertSame('updated', Cache::get("card_eval:{$project->id}"));
    }

    public function test_goal_proyek_yang_sudah_ada_tidak_ditimpa_saat_kartu_pertama(): void
    {
        $gemini = $this->makeProvider('gemini', 20, 'gemini', 'https://gemini.test/v1beta');
        $this->makeModel($gemini, 'gemini-3.5-flash-lite');
        $this->makeKey($gemini, 'gemini-secret-1234');

        $project = Project::create([
            'title' => 'Proyek Bergoal',
            'goal' => 'Tujuan dari pengguna',
        ]);
        $conversation = Conversation::create(['project_id' => $project->id]);
        $question = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Mulai kerjakan tahap satu.',
        ]);
        $answer = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'Siap, tahap satu dimulai.',
        ]);

        $this->fakeHttp(fn () => Http::response($this->geminiSuccess(json_encode([
            'goal' => 'Goal karangan AI',
            'done' => '',
            'doing' => '- tahap satu',
            'next' => '',
            'decisions' => '',
        ]))));

        (new UpdateContextCard($project->id, $question->id, $answer->id))->handle();

        $project->refresh();
        $this->assertSame('Tujuan dari pengguna', $project->context_card['goal']);
        $this->assertSame('- tahap satu', $project->context_card['doing']);
    }
}
