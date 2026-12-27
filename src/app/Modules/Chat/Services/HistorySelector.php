<?php

namespace App\Modules\Chat\Services;

/**
 * Memilih riwayat yang dikirim: tanya jawab terakhir + yang paling cocok dengan
 * pertanyaan sekarang (kata kunci), dengan jawaban lama dipadatkan.
 * Database tidak diubah.
 */
class HistorySelector
{
    private const STOPWORDS = [
        'yang', 'untuk', 'dengan', 'dari', 'pada', 'atau', 'juga', 'agar', 'bisa', 'tidak', 'sudah', 'akan',
        'saya', 'kamu', 'kita', 'itu', 'ini', 'apa', 'bagaimana', 'tolong', 'buat', 'buatkan', 'jika', 'kalau',
        'lalu', 'jadi', 'seperti', 'ada', 'the', 'and', 'for', 'with', 'this', 'that',
    ];

    /**
     * @param  array<int, array{role: string, content: string}>  $history  urut dari yang terlama,
     *         pesan terakhir = pertanyaan sekarang
     * @param  callable(string): int  $estimate
     * @return array<int, array{role: string, content: string}>
     */
    public function select(array $history, int $budget, callable $estimate, int $recentPairs, int $relevantPairs, int $answerChars): array
    {
        $groups = [];
        foreach ($history as $message) {
            if ($message['role'] === 'user') {
                $groups[] = [$message];
            } elseif ($groups) {
                $groups[count($groups) - 1][] = $message;
            }
        }

        if (! $groups) {
            return [];
        }

        $current = array_pop($groups);
        $cost = fn (array $group) => array_sum(array_map(fn ($m) => $estimate($m['content']) + 4, $group));
        $used = $cost($current); // pertanyaan sekarang selalu ikut
        $keywords = $this->keywords($current[0]['content']);
        $chosen = [];

        // 1) Tanya jawab terakhir: utuh, dipadatkan hanya jika tidak muat.
        $recent = $recentPairs > 0 ? array_slice($groups, -$recentPairs, null, true) : [];
        foreach (array_reverse($recent, true) as $index => $group) {
            if ($used + $cost($group) > $budget) {
                $group = $this->compact($group, $answerChars);
            }
            if ($used + $cost($group) > $budget) {
                break;
            }
            $chosen[$index] = $group;
            $used += $cost($group);
        }

        // 2) Dari yang lebih lama, ambil yang kata kuncinya paling cocok.
        $scores = [];
        foreach (array_diff_key($groups, $recent) as $index => $group) {
            $text = implode(' ', array_column($group, 'content'));
            $score = count(array_intersect($keywords, $this->keywords($text)));
            if ($score > 0) {
                $scores[$index] = $score;
            }
        }
        krsort($scores); // skor sama: yang lebih baru didahulukan
        arsort($scores);

        foreach (array_slice(array_keys($scores), 0, $relevantPairs) as $index) {
            $group = $this->compact($groups[$index], $answerChars);
            if ($used + $cost($group) <= $budget) {
                $chosen[$index] = $group;
                $used += $cost($group);
            }
        }

        ksort($chosen);
        $chosen[] = $current;

        return array_merge(...array_values($chosen));
    }

    private function compact(array $group, int $answerChars): array
    {
        return array_map(function (array $message) use ($answerChars) {
            $text = preg_replace('/```.*?(```|$)/s', '[kode dipotong]', $message['content']);
            if ($message['role'] === 'assistant' && mb_strlen($text) > $answerChars) {
                $text = mb_substr($text, 0, $answerChars) . ' …[dipotong]';
            }

            return ['role' => $message['role'], 'content' => $text];
        }, $group);
    }

    private function keywords(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}_]{3,}/u', mb_strtolower($text), $found);

        return array_values(array_diff(array_unique($found[0]), self::STOPWORDS));
    }
}
