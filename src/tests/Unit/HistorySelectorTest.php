<?php

namespace Tests\Unit;

use App\Modules\Chat\Services\HistorySelector;
use PHPUnit\Framework\TestCase;

class HistorySelectorTest extends TestCase
{
    private function select(array $history, int $budget = 6000): array
    {
        return (new HistorySelector())->select($history, $budget, fn (string $t) => (int) ceil(mb_strlen($t) / 4), 1, 3, 500);
    }

    private function msg(string $role, string $content): array
    {
        return ['role' => $role, 'content' => $content];
    }

    public function test_keeps_relevant_and_last_pair_and_compacts_old_code(): void
    {
        $result = $this->select([
            $this->msg('user', 'buat migrasi tabel users'),
            $this->msg('assistant', "Ini:\n```php\nSchema::create('users');\n```"),
            $this->msg('user', 'warna tombol biru'),
            $this->msg('assistant', 'Sudah diganti.'),
            $this->msg('user', 'halo'),
            $this->msg('assistant', 'hai'),
            $this->msg('user', 'tambahkan kolom di migrasi users'),
        ]);

        $this->assertSame(
            ['buat migrasi tabel users', "Ini:\n[kode dipotong]", 'halo', 'hai', 'tambahkan kolom di migrasi users'],
            array_column($result, 'content'),
        );
    }

    public function test_current_question_is_always_sent(): void
    {
        $result = $this->select([
            $this->msg('user', 'lama'),
            $this->msg('assistant', 'jawaban'),
            $this->msg('user', str_repeat('x', 400)),
        ], 10);

        $this->assertCount(1, $result);
        $this->assertSame('user', $result[0]['role']);
    }
}
