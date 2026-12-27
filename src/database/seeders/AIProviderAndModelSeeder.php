<?php

namespace Database\Seeders;

use App\Modules\AIGateway\Models\AIProvider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AIProviderAndModelSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $providers = [
            [
                'name' => 'openrouter',
                'base_url' => config('ai.providers.openrouter.base_url', 'https://openrouter.ai/api/v1'),
                'is_active' => true,
                'priority' => 10, // Prioritas utama (free tier)
                'type' => 'api',
                'models' => [
                    [
                        'model_key' => config('ai.providers.openrouter.model', 'nvidia/nemotron-3.5-lightning:free'),
                        'capability_tier' => 'reasoning',
                        'input_cost' => 0,
                        'output_cost' => 0,
                        'is_free' => true,
                        'is_active' => true,
                    ],
                ],
            ],
            [
                'name' => 'gemini',
                'base_url' => config('ai.providers.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'),
                'is_active' => true,
                'priority' => 20, // Cepat & ringan untuk summary/tagging/classification
                'type' => 'api',
                'models' => [
                    [
                        'model_key' => config('ai.providers.gemini.model', 'gemini-3.5-flash-lite'),
                        'capability_tier' => 'lightweight',
                        'input_cost' => 0,
                        'output_cost' => 0,
                        'is_free' => true,
                        'is_active' => true,
                    ],
                ],
            ],
            [
                'name' => 'opencode',
                'base_url' => config('ai.providers.opencode.base_url', 'https://opencode.ai/zen/v1'),
                'is_active' => true,
                'priority' => 30, // Cocok untuk coding/standard
                'type' => 'api',
                'models' => [
                    [
                        'model_key' => config('ai.providers.opencode.model', ''),
                        'capability_tier' => 'coding',
                        'input_cost' => 0,
                        'output_cost' => 0,
                        'is_free' => true,
                        'is_active' => true,
                    ],
                ],
            ],
            [
                'name' => 'openai',
                'base_url' => config('ai.providers.openai.base_url', 'https://api.openai.com/v1'),
                'is_active' => true, // Tetap aktif, namun berbayar sehingga otomatis dilewati saat budget restricted/critical
                'priority' => 40,
                'type' => 'api',
                'models' => [
                    [
                        'model_key' => config('ai.providers.openai.model', 'gpt-4o-mini'),
                        'capability_tier' => 'standard',
                        'input_cost' => 0.15,
                        'output_cost' => 0.60,
                        'is_free' => false,
                        'is_active' => true,
                    ],
                ],
            ],
            [
                'name' => 'mistral',
                'base_url' => config('ai.providers.mistral.base_url', 'https://api.mistral.ai/openai/v1'),
                'is_active' => true,
                'priority' => 35,
                'type' => 'api',
                'models' => [
                    [
                        'model_key' => config('ai.providers.mistral.model', 'mistral-small-latest'),
                        'capability_tier' => 'standard',
                        'input_cost' => 0.15,
                        'output_cost' => 0.60,
                        'is_free' => false,
                        'is_active' => false,
                    ],
                    [
                        'model_key' => 'mistral-large-latest',
                        'capability_tier' => 'reasoning',
                        'input_cost' => 0.70,
                        'output_cost' => 2.10,
                        'is_free' => false,
                        'is_active' => false,
                    ],
                ],
            ],
            [
                'name' => 'mistral_local',
                'base_url' => config('ai.providers.mistral_local.base_url', 'http://ollama:11434/v1'),
                'is_active' => true,
                'priority' => 999,
                'type' => 'api',
                'models' => [
                    [
                        'model_key' => config('ai.providers.mistral_local.model', 'ministral-3:3b'),
                        'capability_tier' => 'standard',
                        'input_cost' => 0,
                        'output_cost' => 0,
                        'is_free' => true,
                        'is_active' => true,
                    ],
                ],
            ],
            [
                'name' => 'groq',
                'base_url' => config('ai.providers.groq.base_url'),
                'is_active' => true,
                'priority' => 5, // provider default, sangat cepat
                'type' => 'api',
                'models' => [
                    [
                        'model_key' => config('ai.providers.groq.model'),
                        'capability_tier' => 'reasoning',
                        'input_cost' => 0,
                        'output_cost' => 0,
                        'is_free' => true,
                        'is_active' => true,
                    ],
                    // Contoh menambah model kedua di provider yang sama: salin blok di atas,
                    // ganti 'model_key' dengan ID model persis dari daftar model provider.
                    [
                        'model_key' => 'qwen/qwen3.8-27b',
                        'capability_tier' => 'standard',
                        'input_cost' => 0, 'output_cost' => 0, 'is_free' => true, 'is_active' => true,
                    ],
                    [
                        'model_key' => 'openai/gpt-oss-20b',
                        'capability_tier' => 'lightweight',
                        'input_cost' => 0, 'output_cost' => 0, 'is_free' => true, 'is_active' => true,
                    ],
                ],
            ],

            [
                'name' => 'cloudflare',
                'base_url' => config('ai.providers.cloudflare.base_url'),
                'is_active' => true,
                'priority' => 25,
                'type' => 'api',
                'models' => [
                    [
                        'model_key' => config('ai.providers.cloudflare.model'),
                        'capability_tier' => 'coding',
                        'input_cost' => 0,
                        'output_cost' => 0,
                        'is_free' => true,
                        'is_active' => true,
                    ],
                ],
            ],
        ];

        foreach ($providers as $providerData) {
            $models = $providerData['models'];
            unset($providerData['models']);

            // Lengkapi kolom baru dari config/ai.php supaya instalasi baru langsung benar.
            $cfg = config("ai.providers.{$providerData['name']}", []);
            $providerData['driver'] = ($cfg['driver'] ?? null) === 'gemini'
                ? AIProvider::DRIVER_GEMINI
                : AIProvider::DRIVER_OPENAI_COMPATIBLE;
            $providerData['timeout'] = (int) ($cfg['timeout'] ?? 30);

            DB::table('ai_providers')->updateOrInsert(
                ['name' => $providerData['name']],
                array_merge($providerData, ['updated_at' => $now, 'created_at' => $now])
            );

            $providerId = DB::table('ai_providers')
                ->where('name', $providerData['name'])
                ->value('id');

            foreach ($models as $modelData) {
                if (empty($modelData['model_key'])) {
                    continue; // Lewati jika model_key belum diisi di .env
                }

                DB::table('ai_models')->updateOrInsert(
                    [
                        'provider_id' => $providerId,
                        'model_key' => $modelData['model_key'],
                    ],
                    array_merge($modelData, [
                        'provider_id' => $providerId,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ])
                );
            }
        }
    }
}
