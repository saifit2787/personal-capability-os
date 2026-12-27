<?php

namespace App\Console\Commands;

use App\Modules\AIGateway\Models\AIProvider;
use App\Modules\AIGateway\Models\AIProviderKey;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ImportEnvAIKeysCommand extends Command
{
    protected $signature = 'ai:import-env-keys
                            {--dry-run : Tampilkan rencana impor tanpa menulis ke database}';

    protected $description = 'Impor API key dari .env/config ke tabel ai_provider_keys (terenkripsi) sekali jalan';

    public function handle(): int
    {
        if (! Schema::hasTable('ai_providers') || ! Schema::hasTable('ai_provider_keys')) {
            $this->error('Tabel ai_providers/ai_provider_keys belum ada. Jalankan dulu: php artisan migrate');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $rows = [];
        $imported = 0;

        DB::beginTransaction();

        try {
            foreach (config('ai.providers', []) as $name => $cfg) {
                if ($name === 'mock' || ($cfg['driver'] ?? null) === 'mock') {
                    continue;
                }

                $envName = $this->envName($name);
                $apiKey = trim((string) ($cfg['api_key'] ?? ''));
                $provider = AIProvider::query()->where('name', $name)->first();

                // Selaraskan metadata provider dari config (driver, base_url, timeout).
                if ($provider !== null || $apiKey !== '') {
                    $provider ??= new AIProvider([
                        'name' => $name,
                        'type' => 'api',
                        'is_active' => true,
                        'priority' => 100,
                    ]);

                    $provider->driver = ($cfg['driver'] ?? null) === 'gemini'
                        ? AIProvider::DRIVER_GEMINI
                        : AIProvider::DRIVER_OPENAI_COMPATIBLE;
                    $provider->base_url = $cfg['base_url'] ?? $provider->base_url;
                    $provider->timeout = (int) ($cfg['timeout'] ?? 30);

                    if (! $dryRun) {
                        $provider->save();
                    }
                }

                if ($apiKey === '') {
                    $rows[] = [$name, $envName, '-', 'dilewati (key kosong)'];

                    continue;
                }

                // Idempoten: jangan impor ulang key yang isinya sama.
                $alreadyExists = false;
                if ($provider !== null && $provider->exists) {
                    foreach ($provider->keys()->get() as $existingKey) {
                        try {
                            if (hash_equals((string) $existingKey->api_key, $apiKey)) {
                                $alreadyExists = true;
                                break;
                            }
                        } catch (DecryptException) {
                            // Key lama tidak bisa didekripsi (APP_KEY berbeda); abaikan perbandingan.
                        }
                    }
                }

                if ($alreadyExists) {
                    $rows[] = [$name, $envName, AIProviderKey::maskString($apiKey), 'sudah ada (dilewati)'];

                    continue;
                }

                if (! $dryRun) {
                    $provider->keys()->create([
                        'label' => $envName.' (.env)',
                        'api_key' => $apiKey,
                        'priority' => 1,
                        'is_active' => true,
                    ]);
                }

                $imported++;
                $rows[] = [$name, $envName, AIProviderKey::maskString($apiKey), $dryRun ? 'akan diimpor' : 'diimpor'];
            }

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            $this->error('Impor gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Provider', 'Sumber .env', 'Key (disamarkan)', 'Status'], $rows);
        $this->info($dryRun
            ? "Dry-run selesai: {$imported} key akan diimpor."
            : "Selesai: {$imported} key diimpor ke database (terenkripsi dengan APP_KEY).");
        $this->warn('PENTING: cadangkan APP_KEY sebelum menghapus API key dari .env. Tanpa APP_KEY yang sama, key terenkripsi tidak bisa didekripsi.');

        return self::SUCCESS;
    }

    protected function envName(string $provider): string
    {
        return match ($provider) {
            'cloudflare' => 'CLOUDFLARE_API_TOKEN',
            'mistral_local' => 'MISTRAL_LOCAL_API_KEY',
            default => preg_replace('/[^A-Z0-9]+/', '_', strtoupper($provider)).'_API_KEY',
        };
    }
}
