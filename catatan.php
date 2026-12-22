untuk menambah AI baru maka 
1. tambah di src/.env
  contoh :  GROQ_API_KEY=xxxxtDlV
            GROQ_MODEL=openai/gpt-oss-120b

2. nambah di src\config\ai.php
'groq' => [
            'driver' => 'openai_compatible',
            'api_key' => env('GROQ_API_KEY'),
            'base_url' => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
            'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
            'timeout' => env('AI_TIMEOUT', 60),
        ],

3. nambah di src\database\seeders\AIProviderAndModelSeeder.php
[
                'name' => 'groq',
                'base_url' => config('ai.providers.groq.base_url'),
                'is_active' => true,
                'priority' => 15, // sangat cepat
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

4. lalu jalankan seeder
    docker compose exec app php artisan db:seed --class=AIProviderAndModelSeeder
    ini untuk menambahkan ke tabel ai_providers dan ai_models, cek 2 tabel tsb di http://127.0.0.1:8089/index.php?route=/sql&pos=0&db=pcos&table=ai_providers
    untu login phpmyadmin lihat user dan passwordnya di .env
5. lalu restart docker 
    docker compose restart app worker
5. cek di browser 
    http://localhost:8088/chat
    di bagian tulis pesan cek model yg ditambahkan ud muncul blm
            