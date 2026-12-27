<?php

namespace App\Modules\Chat\Services;

use App\Modules\AIGateway\Services\TokenEstimator;
use App\Modules\Chat\Models\Conversation;
use App\Modules\Memory\Models\Memory;
use App\Modules\Projects\Models\ProjectTask;
use Illuminate\Support\Collection;

/**
 * Merakit konteks dari memori pengguna untuk disisipkan ke system prompt chat.
 *
 * Aturan privasi (isi memori dikirim ke provider AI yang menjawab):
 *  - competency : selalu ikut.
 *  - project    : ikut jika percakapan terhubung ke proyek (hanya memori milik proyek itu).
 *  - personal & activity : HANYA jika percakapan menyalakan include_personal.
 */
class ContextBuilder
{
    /** Urutan prioritas saat anggaran token terbatas. */
    private const PRIORITY = ['competency', 'project', 'personal', 'activity'];

    private const LABELS = [
        'competency' => 'Kompetensi pengguna',
        'project' => 'Konteks proyek',
        'personal' => 'Tentang pengguna',
        'activity' => 'Aktivitas terbaru pengguna',
    ];

    public function __construct(protected TokenEstimator $estimator) {}

    /**
     * Tugas proyek yang dikirim ke model (terbaru dulu, dibatasi). Dipakai ChatService DAN panel "Konteks",
     * sehingga yang dilihat pengguna sama persis dengan yang diterima model.
     */
    public function projectTasks(int $projectId, int $limit = 12): Collection
    {
        return ProjectTask::query()
            ->where('project_id', $projectId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['id', 'title', 'status']);
    }

    /**
     * @param  bool|null  $includePersonal  null = ikuti pengaturan percakapan (default false)
     * @return array{items: array<int, array{id:int,category:string,content:string}>, tokens:int, omitted:int, include_personal:bool, project_id:?int}
     */
    public function memoryContext(?Conversation $conversation = null, ?bool $includePersonal = null): array
    {
        $includePersonal ??= (bool) ($conversation?->include_personal ?? false);
        $projectId = $conversation?->project_id;

        $categories = ['competency'];

        if ($includePersonal) {
            $categories[] = 'personal';
            $categories[] = 'activity';
        }

        if ($projectId) {
            $categories[] = 'project';
        }

        $memories = Memory::query()
            ->whereIn('category', $categories)
            ->where(function ($q) use ($projectId) {
                // Memori kategori project hanya yang terkait proyek percakapan ini.
                $q->where('category', '!=', 'project')
                    ->orWhere('project_id', $projectId);
            })
            ->orderByDesc('updated_at')
            ->get()
            ->sortBy(fn (Memory $m) => array_search($m->category, self::PRIORITY, true))
            ->values();

        $budget = (int) config('chat.max_memory_tokens', 800);
        $used = 0;
        $items = [];

        foreach ($memories as $memory) {
            $cost = $this->estimator->estimateText($memory->content) + 6;

            // Lewati catatan yang tidak muat, tapi tetap coba yang lebih pendek.
            if ($used + $cost > $budget) {
                continue;
            }

            $items[] = [
                'id' => $memory->id,
                'category' => $memory->category,
                'content' => $memory->content,
            ];
            $used += $cost;
        }

        return [
            'items' => $items,
            'tokens' => $used,
            'omitted' => $memories->count() - count($items),
            'include_personal' => $includePersonal,
            'project_id' => $projectId,
        ];
    }

    /**
     * Ubah hasil memoryContext() menjadi teks yang ditambahkan ke system prompt.
     */
    public function render(array $context): string
    {
        if (empty($context['items'])) {
            return '';
        }

        $lines = [
            'Berikut catatan tentang pengguna yang ia kelola sendiri. Gunakan hanya bila relevan dengan '
            . 'pertanyaannya, sesuaikan kedalaman penjelasan dengan kemampuannya, dan jangan menyebut '
            . 'bahwa ini berasal dari "memori" kecuali ia bertanya.',
        ];

        $grouped = collect($context['items'])->groupBy('category');

        foreach (self::PRIORITY as $category) {
            if (! $grouped->has($category)) {
                continue;
            }

            $lines[] = '';
            $lines[] = '[' . self::LABELS[$category] . ']';

            foreach ($grouped[$category] as $item) {
                $lines[] = '- ' . trim(preg_replace('/\s+/', ' ', $item['content']));
            }
        }

        return implode("\n", $lines);
    }
}
