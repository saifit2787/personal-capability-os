<?php

namespace Tests\Feature;

use App\Modules\AIGateway\Services\TokenEstimator;
use App\Modules\Chat\Models\Conversation;
use App\Modules\Chat\Services\ChatService;
use App\Modules\Projects\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatContextBudgetTest extends TestCase
{
    use RefreshDatabase;

    private function context(Conversation $conversation, array $tools = []): array
    {
        return app(ChatService::class)->buildContext($conversation, null, $tools);
    }

    public function test_instruksi_ringkas_hanya_ditambahkan_sekali(): void
    {
        $this->assertStringNotContainsString('ringkas dan langsung ke inti', (string) config('chat.system_prompt'));

        config([
            'chat.system_prompt' => 'Kamu asisten.',
            'chat.brief_answers' => true,
            'chat.token_safety_margin' => 0.0,
        ]);
        $conversation = Conversation::create(['title' => 'uji ringkas']);
        $conversation->messages()->create(['role' => 'user', 'content' => 'Halo']);

        $system = $this->context($conversation)[0]['content'];
        $this->assertSame(1, substr_count($system, 'Jawab singkat dan langsung ke inti'));

        config(['chat.brief_answers' => false]);
        $system = $this->context($conversation)[0]['content'];
        $this->assertStringNotContainsString('Jawab singkat', $system);
    }

    public function test_kartu_konteks_dibatasi_anggaran_token_sendiri(): void
    {
        config([
            'chat.system_prompt' => 'S',
            'chat.brief_answers' => false,
            'chat.max_card_tokens' => 200,
            'chat.token_safety_margin' => 0.0,
        ]);
        $project = Project::create(['title' => 'Proyek Besar', 'goal' => str_repeat('tujuan ', 100)]);
        $project->context_card = [
            'goal' => str_repeat('tujuan ', 100),
            'done' => str_repeat('selesai ', 200),
            'doing' => str_repeat('dikerjakan ', 200),
            'next' => str_repeat('berikutnya ', 200),
            'decisions' => str_repeat('putusan ', 200),
        ];
        $project->save();
        $conversation = Conversation::create(['project_id' => $project->id, 'title' => 'uji kartu']);
        $conversation->messages()->create(['role' => 'user', 'content' => 'Lanjut']);

        $system = $this->context($conversation)[0]['content'];
        $start = strpos($system, 'KARTU KONTEKS PROYEK');
        $footer = 'Fokus pada yang SEDANG DIKERJAKAN dan jangan mengulang yang SUDAH SELESAI.';
        $end = strpos($system, $footer);
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        $cardBlock = substr($system, $start, $end - $start + strlen($footer));
        $this->assertLessThanOrEqual(200, app(TokenEstimator::class)->estimateText($cardBlock));
        $this->assertStringContainsString('SEDANG DIKERJAKAN', $cardBlock);
        $this->assertStringContainsString('[dipotong]', $cardBlock);
    }

    public function test_definisi_tools_ikut_mengurangi_anggaran_riwayat(): void
    {
        config([
            'chat.system_prompt' => 'S',
            'chat.brief_answers' => false,
            'chat.max_context_tokens' => 120,
            'chat.token_safety_margin' => 0.0,
            'chat.recent_pairs' => 1,
            'chat.relevant_pairs' => 0,
        ]);
        $conversation = Conversation::create(['title' => 'uji tools']);
        foreach ([
            ['user', 'Pertanyaan lama tentang database'],
            ['assistant', 'Jawaban lama tentang database'],
            ['user', 'Pertanyaan sekarang'],
        ] as [$role, $content]) {
            $conversation->messages()->create(['role' => $role, 'content' => $content]);
        }

        $tools = [[
            'type' => 'function',
            'function' => ['name' => 'x', 'description' => str_repeat('a', 400)],
        ]];
        $withoutTools = $this->context($conversation);
        $withTools = $this->context($conversation, $tools);

        $this->assertGreaterThan(count($withTools), count($withoutTools));
        $this->assertSame('system', $withTools[0]['role']);
        $this->assertSame('Pertanyaan sekarang', $withTools[count($withTools) - 1]['content']);
    }
}
