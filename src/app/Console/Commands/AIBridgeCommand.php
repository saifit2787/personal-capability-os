<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\File;

class AIBridgeCommand extends Command
{
    /**
     * Nama dan signature dari console command.
     * Contoh cara panggil: php artisan ai:code "Buatkan method index" "app/Http/Controllers/TestController.php"
     */
    protected $signature = 'ai:code {prompt : Instruksi untuk AI} {path : Path file relatif, cth: app/Http/Controllers/TestController.php}';

    /**
     * Deskripsi dari console command.
     */
    protected $description = 'Mengirim file lokal ke AI dan memperbarui otomatis hasilnya';

    /**
     * Eksekusi command.
     */
    public function handle()
    {
        $prompt = $this->argument('prompt');
        $path = $this->argument('path');
        $fullPath = base_path($path);

        // 1. Baca isi file yang ada (jika belum ada, buat string kosong)
        $currentCode = File::exists($fullPath) ? File::get($fullPath) : '';

        $this->info("Mengirim file {$path} ke sistem AI...");

        // 2. Kirim request ke API AI
        $response = Http::withToken(env('AI_API_KEY'))
            ->timeout(60)
            ->post('[https://api.openai.com/v1/chat/completions](https://api.openai.com/v1/chat/completions)', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Kamu adalah AI Programmer Laravel yang handal. Berikan HANYA kode murni (misal PHP murni) tanpa teks penjelasan di luar blok kode agar bisa langsung disimpan ke file.'
                    ],
                    [
                        'role' => 'user',
                        'content' => "Instruksi: {$prompt}\n\nKode saat ini:\n{$currentCode}"
                    ]
                ]
            ]);

        // 3. Tangani respons dari API
        if ($response->successful()) {
            $aiReply = $response->json('choices.0.message.content');

            // Bersihkan pembungkus markdown kode menggunakan karakter ASCII 96 (backtick)
            $bt = str_repeat(chr(96), 3);
            $cleanCode = preg_replace('/^' . $bt . '[a-z]*\s*|\s*' . $bt . '$/mi', '', $aiReply);
            $cleanCode = trim($cleanCode);

            // 4. Pastikan direktori tujuan ada, lalu simpan file secara otomatis
            File::ensureDirectoryExists(dirname($fullPath));
            File::put($fullPath, $cleanCode);

            $this->info("Sukses! File {$path} berhasil diperbarui oleh AI.");
        } else {
            $this->error("Gagal terhubung ke AI: " . $response->body());
        }
    }
}