<?php

namespace App\Modules\Projects\Jobs;

use App\Modules\AIGateway\DTO\AIRequest;
use App\Modules\AIGateway\Services\ModelRouter;
use App\Modules\Chat\Models\Message;
use App\Modules\Projects\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/** Memperbarui kartu konteks lewat AI Gateway (default Gemini) setelah satu jawaban chat. */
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

    /** Antrekan evaluasi kartu untuk percakapan proyek; kegagalan antrean tidak boleh menggagalkan chat. */
    public static function queueFor(?int $projectId, int $questionId, int $answerId): void
    {
        if (! $projectId) {
            return;
        }

        rescue(function () use ($projectId, $questionId, $answerId) {
            if (Project::query()->whereKey($projectId)->exists()) {
                self::setStatus($projectId, 'queued');
            }
            self::dispatch($projectId, $questionId, $answerId);
        });
    }

    public function failed(?Throwable $e): void
    {
        self::setStatus($this->projectId, 'failed');
    }

    public function handle(): void
    {
        self::setStatus($this->projectId, 'running');
        $project = Project::query()->find($this->projectId);
        $question = Message::query()->find($this->questionId);
        $answer = Message::query()->find($this->answerId);

        if (! $project || ! $question || ! $answer) {
            self::setStatus($this->projectId, 'skipped');

            return;
        }

        $stored = is_array($project->context_card) ? $project->context_card : [];
        $hasStoredCard = collect($stored)->contains(fn ($value) => filled($value));
        $isNew = ! $hasStoredCard;
        $before = array_merge([
            'goal' => (string) ($project->goal ?? ''),
            'done' => '',
            'doing' => '',
            'next' => '',
            'decisions' => '',
        ], $stored);

        if ($isNew) {
            $instruction = 'Buat kartu konteks proyek dari tanya jawab pertama. '
                .'Balas HANYA JSON berisi kunci goal, done, doing, next, decisions; tiap nilai berupa teks, satu butir per baris diawali "- ". '
                .'Isi goal hanya jika Tujuan proyek masih kosong; jika sudah ada, salin nilai lama. '
                .'Isi done HANYA jika pengguna menyatakan sudah selesai atau berhasil. '
                .'Jawaban AI yang baru menulis kode atau memberi saran belum berarti selesai.';
        } else {
            $instruction = 'Perbarui kartu konteks proyek berdasarkan tanya jawab terbaru. '
                .'Balas HANYA JSON berisi kunci done, doing, next, decisions; tiap nilai berupa teks, satu butir per baris diawali "- ". '
                .'Pindahkan butir ke done HANYA jika pengguna menyatakan sudah selesai atau berhasil. '
                .'Jawaban AI yang baru menulis kode atau memberi saran belum berarti selesai. '
                .'Jika tidak ada perubahan, salin nilai lama.';
        }

        $response = app(ModelRouter::class)->dispatch(new AIRequest(
            messages: [
                ['role' => 'system', 'content' => $instruction],
                ['role' => 'user', 'content' => "KARTU SAAT INI:\n".json_encode($before, JSON_UNESCAPED_UNICODE)
                    ."\n\nPENGGUNA:\n".mb_substr($question->content, 0, 2000)
                    ."\n\nJAWABAN AI:\n".mb_substr($answer->content, 0, 2000)],
            ],
            taskType: 'summary',
            priority: 'normal',
            model: filled(config('chat.card_model')) ? (string) config('chat.card_model') : null,
            temperature: 0.0,
            metadata: ['preferred_provider' => (string) config('chat.card_provider', 'gemini')],
        ));

        $proposal = json_decode($this->extractJson($response->content), true);
        if (! is_array($proposal)) {
            throw new RuntimeException("Evaluator kartu ({$response->provider}) tidak mengembalikan JSON yang valid.");
        }

        $after = $before;
        // Goal hanya boleh diisi otomatis saat kartu pertama dan tujuan proyek masih kosong.
        if ($isNew && blank($after['goal']) && array_key_exists('goal', $proposal)) {
            $goal = $this->stringify($proposal['goal']);
            if ($goal !== '') {
                $after['goal'] = mb_substr($goal, 0, 2000);
            }
        }

        foreach (['done', 'doing', 'next', 'decisions'] as $key) {
            if (! array_key_exists($key, $proposal)) {
                continue;
            }
            $value = $this->stringify($proposal[$key]);

            // Yang sudah selesai dan keputusan hanya bertambah, tidak boleh hilang.
            if (in_array($key, ['done', 'decisions'], true)) {
                $lines = array_merge(explode("\n", (string) ($before[$key] ?? '')), explode("\n", $value));
                $value = implode("\n", array_unique(array_filter(array_map('trim', $lines))));
            }

            $after[$key] = mb_substr($value, -2000);
        }

        if (! $isNew && $after == $before) {
            self::setStatus($this->projectId, 'unchanged');

            return;
        }

        DB::transaction(function () use ($before, $after, $isNew) {
            $project = Project::query()->lockForUpdate()->find($this->projectId);
            if (! $project) {
                self::setStatus($this->projectId, 'skipped');

                return;
            }

            // Kartu diedit pengguna selama evaluasi: jangan ditimpa.
            $current = $project->context_card;
            $concurrentEdit = $isNew ? $current !== null : $current != $before;
            if ($concurrentEdit) {
                self::setStatus($this->projectId, 'skipped');

                return;
            }

            $project->context_card_previous = $isNew ? null : $before;
            $project->context_card = $after;
            $project->save();
            self::setStatus($this->projectId, 'updated');
        });
    }

    private function stringify(mixed $value): string
    {
        $value = is_array($value) ? implode("\n", array_filter($value, 'is_string')) : (string) $value;

        return trim($value);
    }

    /** Ambil objek JSON dari balasan model, termasuk bila dibungkus pagar kode Markdown. */
    private function extractJson(string $content): string
    {
        $content = trim($content);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $content, $matches) === 1) {
            $content = trim($matches[1]);
        }

        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        if ($start !== false && $end !== false && $end > $start) {
            return substr($content, $start, $end - $start + 1);
        }

        return $content;
    }
}
