<?php

namespace App\Modules\Projects\Jobs;

use App\Modules\Chat\Models\Message;
use App\Modules\Projects\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** Memperbarui kartu konteks dengan model Ollama lokal setelah satu jawaban chat. */
class UpdateContextCard implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(
        public int $projectId,
        public int $questionId,
        public int $answerId,
    ) {}

    /** Status evaluasi untuk halaman chat: queued|running|updated|unchanged|skipped|failed. */
    public static function setStatus(int $projectId, string $status): void
    {
        Cache::put("card_eval:{$projectId}", $status, 3600);
    }

    public function failed(?Throwable $e): void
    {
        self::setStatus($this->projectId, 'failed');
    }

    public function handle(): void
    {
        self::setStatus($this->projectId, 'running');
        $before = Project::query()->find($this->projectId)?->context_card;
        $question = Message::query()->find($this->questionId);
        $answer = Message::query()->find($this->answerId);

        if (! $before || ! $question || ! $answer) {
            self::setStatus($this->projectId, 'skipped');

            return;
        }

        $instruction = 'Perbarui kartu konteks proyek berdasarkan tanya jawab terbaru. '
            . 'Balas HANYA JSON berisi kunci done, doing, next, decisions; tiap nilai berupa teks, satu butir per baris diawali "- ". '
            . 'Pindahkan butir ke done HANYA jika pengguna menyatakan sudah selesai atau berhasil. '
            . 'Jawaban AI yang baru menulis kode atau memberi saran belum berarti selesai. '
            . 'Jika tidak ada perubahan, salin nilai lama.';

        $content = Http::timeout(840)
            ->post(rtrim((string) config('chat.card_ollama_url'), '/') . '/api/chat', [
                'model' => config('chat.card_model'),
                'stream' => false,
                'format' => 'json',
                'options' => ['temperature' => 0],
                'messages' => [
                    ['role' => 'system', 'content' => $instruction],
                    ['role' => 'user', 'content' => "KARTU LAMA:\n" . json_encode($before, JSON_UNESCAPED_UNICODE)
                        . "\n\nPENGGUNA:\n" . mb_substr($question->content, 0, 2000)
                        . "\n\nJAWABAN AI:\n" . mb_substr($answer->content, 0, 4000)],
                ],
            ])
            ->throw()
            ->json('message.content');

        $proposal = json_decode((string) $content, true);
        if (! is_array($proposal)) {
            throw new RuntimeException('Ollama tidak mengembalikan JSON yang valid.');
        }

        $after = $before; // goal tidak pernah diubah otomatis
        foreach (['done', 'doing', 'next', 'decisions'] as $key) {
            if (! array_key_exists($key, $proposal)) {
                continue;
            }
            $value = $proposal[$key];
            $value = is_array($value) ? implode("\n", array_filter($value, 'is_string')) : (string) $value;
            $value = trim($value);

            // Yang sudah selesai dan keputusan hanya bertambah, tidak boleh hilang.
            if (in_array($key, ['done', 'decisions'], true)) {
                $lines = array_merge(explode("\n", (string) ($before[$key] ?? '')), explode("\n", $value));
                $value = implode("\n", array_unique(array_filter(array_map('trim', $lines))));
            }

            $after[$key] = mb_substr($value, -2000);
        }

        if ($after == $before) {
            self::setStatus($this->projectId, 'unchanged');

            return;
        }

        DB::transaction(function () use ($before, $after) {
            $project = Project::query()->lockForUpdate()->find($this->projectId);

            // Kartu diedit pengguna selama evaluasi: jangan ditimpa.
            if (! $project || $project->context_card != $before) {
                self::setStatus($this->projectId, 'skipped');

                return;
            }

            $project->context_card_previous = $before;
            $project->context_card = $after;
            $project->save();
            self::setStatus($this->projectId, 'updated');
        });
    }
}
