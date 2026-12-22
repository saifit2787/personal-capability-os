# Personal Capability OS (PCOS)

Aplikasi pribadi: AI Gateway + Resource Manager + manajemen proyek/memori/asesmen kapabilitas. Laravel 13, PHP 8.4, MariaDB 11.4, Redis 7, Nginx. Dokumen ini adalah sumber aturan untuk manusia dan agent AI.

## Menjalankan

Dari root repo (folder yang berisi `docker-compose.yml`), bukan dari `src/`:

```sh
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan migrate --seed
```

- Web: http://localhost:8088 (hanya bind 127.0.0.1)
- MariaDB dari host: port 3307. Redis dari host: port 6380.
- Service: `app` (PHP-FPM), `web` (Nginx), `db`, `redis`, `worker` (`queue:work redis`).
- Semua perintah artisan/composer dijalankan lewat `docker compose exec app ...`.
- **`worker` menyimpan kode di memori.** Setelah mengubah Job, ModelRouter, atau provider, jalankan `docker compose restart worker`.
- Setelah mengubah `.env`: `docker compose exec app php artisan config:clear` lalu restart `worker`.
- Tes: `docker compose exec app php artisan test`

## Struktur kode

Kode domain ada di `src/app/Modules/<Modul>/` (namespace `App\Modules\<Modul>`).

| Modul | Status | Isi |
|---|---|---|
| `AIGateway` | aktif | `ModelRouter`, `UsageTracker`, `TokenEstimator`, provider (Mock, OpenRouter, Gemini, OpenAI, OpenCode), DTO `AIRequest`/`AIResponse` |
| `AIResourceManager` | aktif | `BudgetAllocator`, model `AIUsageLog`, `AIQuotaSnapshot` |
| `Projects` | aktif | `ProjectController`, `ProjectTaskController`, model `Project`, `ProjectTask` |
| `Memory` | aktif | `MemoryController` (CRUD `/api/memories`), model `Memory`; halaman `/memory` (filter kategori, cari, ubah, kunci/buka kunci, hapus; isi maks 2000 karakter) |
| `Chat` | aktif | `ChatController`, `ChatService`, model `Conversation`/`Message`; halaman `/chat` |
| `Assessment`, `MasterAgent`, `Workflows` | kosong | tabel `assessments` sudah ada, kode belum |

Controller API lama yang masih dipakai: `app/Http/Controllers/Api/AIResourceController.php`. Job async: `app/Jobs/ProcessAIRequestJob.php`.

## Alur AI

```
POST /api/ai/generate  ->  AIResourceController
  -> ModelRouter::dispatch()
       1. BudgetAllocator::currentMode()  (normal / warning / restricted / critical)
       2. kandidat dari tabel ai_models + ai_providers (tier sesuai task_type, lalu penalti biaya, lalu priority)
       3. coba satu per satu, auto-fallback
       4. UsageTracker -> ai_usage_logs
```

- Async: `POST /api/ai/generate-async` -> `ProcessAIRequestJob` (Redis) -> status di Cache, cek lewat `GET /api/ai/jobs/{id}`.
- Jika `AI_DEFAULT_PROVIDER=mock`, `ModelRouter::resolve()` langsung memakai `MockProvider` (tanpa DB dan API key).
- Anggaran harian: `AI_DAILY_TOKEN_BUDGET` (default 100000). >=60% warning, >=80% restricted (berbayar hanya prioritas high), >=95% critical (hanya gratis).

## Chat

- Halaman `/chat` (halaman setelah login). API: `/api/conversations` (CRUD) dan `POST /api/conversations/{id}/messages`.
- **Kontinuitas lintas model:** riwayat disimpan di tabel `conversations` dan `messages`, lalu `ChatService::buildContext()` merakit ulang system prompt + riwayat terbaru dan mengirimnya utuh ke model yang menjawab. Provider bersifat stateless, jadi saat `ModelRouter` berpindah provider (fallback), model baru menerima riwayat yang sama.
- Batas konteks: `CHAT_MAX_CONTEXT_TOKENS` (default 6000, `config/chat.php`); pesan paling lama dibuang lebih dulu. System prompt: `CHAT_SYSTEM_PROMPT`.
- Tiap pesan assistant menyimpan `provider_name`, `model_key`, `latency_ms`, jadi UI menampilkan model mana yang menjawab dan kapan model berganti.
- Jika semua provider gagal, pesan user dihapus (UI mengembalikan teksnya ke kotak input) agar tidak ada dua pesan `user` berurutan.
- **Pilih model:** UI punya dropdown model (`GET /api/chat/models`, hanya model aktif yang provider-nya punya API key). "Otomatis" = router memilih + fallback. Model tertentu (`model_id` di `POST .../messages`) = dipaksa lewat `ModelRouter::resolvePinned()`, **tanpa fallback**, dan tetap menghormati anggaran (model berbayar ditolak saat mode restricted/critical).
- Kolom `conversations.mode` (`general`/`learning`/`coach`/`work_execution`) disiapkan untuk modul `Workflows`.

## Menambah provider / model AI

Provider berformat OpenAI (Groq, Cloudflare Workers AI, NVIDIA NIM, Z.AI, Cohere compat, dst.) tidak butuh class PHP baru.

1. **Cek ID model yang valid** langsung ke provider: `GET {base_url}/models` dengan header `Authorization: Bearer KEY`. Jangan menebak nama model.
2. **`.env`**: tambah `NAMA_API_KEY` dan `NAMA_MODEL` (tanpa spasi di sekitar `=`). Tambahkan juga ke `.env.example` (tanpa nilai rahasia).
3. **`config/ai.php`**: tambah entri di `providers` dengan `'driver' => 'openai_compatible'`, `api_key`, `base_url`, `model`, `timeout`.
4. **`database/seeders/AIProviderAndModelSeeder.php`**: tambah provider (`priority`, `type=api`) dan model (`capability_tier`: `lightweight`/`standard`/`coding`/`reasoning`, `is_free`). Model tambahan di provider yang sama = tambah blok di array `models`.
5. Terapkan: `php artisan config:clear`, `php artisan db:seed --class=AIProviderAndModelSeeder`, lalu `docker compose restart app worker`.
6. Model baru muncul di dropdown `/chat`. Jika API-nya bukan format OpenAI (mis. Gemini native), buat class baru di `Modules/AIGateway/Providers` dan daftarkan di `ModelRouter::makeProvider()`.

## Aturan penting

- **Kejujuran data token:** `actual_tokens` hanya diisi jika provider mengembalikan angka resmi (`source_type=actual`). Selain itu pakai `estimated_tokens` (`source_type=estimated`). Jangan pernah mengisi `actual_tokens` dengan estimasi.
- Provider baru: implement `AIProviderInterface`, daftarkan di `ModelRouter::makeProvider()`, tambah konfigurasi di `config/ai.php` dan `.env.example`.
- Jangan membuat gateway/provider AI di luar `Modules/AIGateway` (versi lama di `Services/AI` sudah dihapus).
- Jangan commit `.env` atau API key.

## Autentikasi

- Halaman awal `/` mengarah ke `/login` (`Auth\LoginController`, view `auth/login.blade.php`). Login memakai sesi Laravel (Redis), dibatasi 5 percobaan/menit per email+IP. Setelah login masuk ke `/ai-dashboard` (middleware `auth`). Keluar lewat tombol "Keluar" (POST `/logout`).
- Route API pribadi (`/api/ai/*`, `/api/projects*`, `/api/tasks*`, `/api/memories*`) dibungkus grup middleware `pcos` (`App\Http\Middleware\SessionOrBasicAuth`): menerima sesi login (browser; ubah data wajib AJAX dengan header `X-Requested-With`, jQuery menambahkannya otomatis) ATAU HTTP Basic Auth (curl/script). Tanpa kredensial: 401 JSON.
- **Username adalah EMAIL** (contoh `saiful@local`), bukan nama. Ini berlaku di form login maupun Basic Auth.
- Buat/ubah user:
  ```sh
  docker compose exec app php artisan tinker --execute="App\Models\User::updateOrCreate(['email'=>'saiful@local'], ['name'=>'Saiful','password'=>'GANTI_PASSWORD_KUAT']);"
  ```
- Tes API: `curl.exe -u saiful@local:PASSWORD http://localhost:8088/api/ai/budget` (di PowerShell pakai `curl.exe`, bukan `curl`).
- `/api/health` publik (cek database, Redis, cache; 503 jika ada yang gagal).
- Route API baru yang berisi data pribadi wajib dibungkus `Route::middleware('pcos')`.

## Konvensi

- Bahasa komentar dan pesan error: Bahasa Indonesia.
- Format kode: `vendor/bin/pint` sebelum commit.
- Tabel baru lewat migrasi, bukan edit migrasi lama yang sudah dijalankan.
- Milestone dan status terakhir: lihat `HANDOFF.md` di root repo.
