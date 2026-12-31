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
| `AIGateway` | aktif | `ModelRouter`, `UsageTracker`, `TokenEstimator`, model `AIProvider`/`AIProviderKey`/`AIModel`, provider (Mock, OpenRouter, Gemini, OpenAI, OpenCode, OpenAI-compatible), DTO `AIRequest`/`AIResponse` |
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
       3. key dipilih dari ai_provider_keys (is_active = true, tidak cooldown, urut priority lalu id);
          fallback api_key .env/config hanya jika provider belum punya baris key sama sekali
       4. coba satu per satu, auto-fallback
       5. UsageTracker -> ai_usage_logs
```

- Async: `POST /api/ai/generate-async` -> `ProcessAIRequestJob` (Redis) -> status di Cache, cek lewat `GET /api/ai/jobs/{id}`.
- Jika `AI_DEFAULT_PROVIDER=mock`, `ModelRouter::resolve()` langsung memakai `MockProvider` (tanpa DB dan API key).
- Anggaran harian: `AI_DAILY_TOKEN_BUDGET` (default 100000). >=60% warning, >=80% restricted (berbayar hanya prioritas high), >=95% critical (hanya gratis).

## Pengaturan AI (database)

- `ai_providers` menyimpan `driver` (`openai_compatible` / `gemini`), `base_url`, `timeout`; `ai_models` menyimpan `model_key`, `capability_tier`, `is_free`; `ai_provider_keys` menyimpan API key terenkripsi (cast `encrypted` dengan `APP_KEY`), `priority`, `is_active`, `cooldown_until`, `last_test_status`, `last_test_at`, `last_error`.
- Key asli tidak pernah dikirim ke frontend. Gunakan `masked_key` (`••••abcd`) atau `AIProviderKey::maskString()`.
- `ModelRouter` membaca konfigurasi provider & key dari DB: key `is_active = true`, tidak cooldown, urut `priority` lalu `id`. `.env` hanya fallback bila provider belum punya baris key sama sekali (atau tabel belum terisi). Baris key yang ada tapi semuanya nonaktif/cooldown tidak boleh fallback ke `.env`.
- Halaman `/ai-settings` (wajib login) + endpoint `/api/ai-settings` (middleware `pcos`) untuk CRUD provider/model/key. Key hanya dikirim sebagai `masked_key`; update key dengan `api_key` kosong mempertahankan key lama.
- `POST /api/ai-settings/keys/{key}/test` mengirim request minimal (`max_tokens`/`maxOutputTokens` = 1) ke provider memakai `driver` DB (`openai_compatible`/`gemini`), opsional `model_id` (default model aktif pertama). Hasil disimpan ke `last_test_status`, `last_test_at`, `last_error`; pesan error diredaksi (key asli, Bearer, query `key=`) dan dipotong maks. 500 karakter. Endpoint tes manual tetap diagnostik dan tidak mengubah `cooldown_until`.
- Rotasi 429: `ModelRouter::dispatch()` mencoba key DB aktif/non-cooldown urut `priority` lalu `id`; jika provider membalas HTTP 429 (`ProviderHttpException`), key ditandai `cooldown_until = now() + max(AI_KEY_COOLDOWN_SECONDS, Retry-After)` (default 60 detik), lalu router mencoba key berikutnya pada provider yang sama sebelum fallback ke provider lain. Error non-429 tidak merotasi key. Key cooldown otomatis tersedia lagi setelah waktunya lewat. Provider tanpa baris key DB memakai fallback `.env` dan tidak bisa di-cooldown; provider yang punya baris key tapi semuanya nonaktif/cooldown tidak fallback ke `.env`.
- Impor key `.env` sekali jalan: `docker compose exec app php artisan ai:import-env-keys --dry-run`, lalu tanpa `--dry-run`. Idempoten; key disimpan terenkripsi.
- `AIProviderAndModelSeeder` mengisi `driver`/`timeout` dari `config/ai.php`.
- Enkripsi bergantung `APP_KEY`: cadangkan `APP_KEY` + database sebelum menghapus key dari `.env`.
- Tahap 1–6 selesai. Test PHPUnit (`docker compose exec app php artisan test`) mencakup enkripsi/masking key, impor `.env`, rotasi 429/cooldown, fallback `.env`, CRUD `/api/ai-settings`, dan tes koneksi; memakai SQLite `:memory:` + `Http::fake()` tanpa request nyata. API key AI di `.env` sudah dikosongkan setelah backup `APP_KEY` + database (backup di luar repo); key aktif hanya di database terenkripsi. Mengisi ulang variabel `.env` akan mengaktifkan fallback kembali.

## Chat

- Halaman `/chat` (halaman setelah login). API: `/api/conversations` (CRUD) dan `POST /api/conversations/{id}/messages`.
- **Kontinuitas lintas model:** riwayat disimpan di tabel `conversations` dan `messages`, lalu `ChatService::buildContext()` merakit ulang system prompt + riwayat terbaru dan mengirimnya utuh ke model yang menjawab. Provider bersifat stateless, jadi saat `ModelRouter` berpindah provider (fallback), model baru menerima riwayat yang sama.
- Batas konteks: `CHAT_MAX_CONTEXT_TOKENS` (default 6000, `config/chat.php`); pesan paling lama dibuang lebih dulu. System prompt: `CHAT_SYSTEM_PROMPT`.
- Hemat token: `brief_answers` satu-satunya penambah instruksi "jawab singkat" (default `system_prompt` tidak memuatnya lagi). `CHAT_MAX_MEMORY_TOKENS` (default 800), `CHAT_MAX_CARD_TOKENS` (default 800, prioritas `doing` → `next` → `goal` → `done` → `decisions`, dipotong dengan `…[dipotong]`), `CHAT_TOKEN_SAFETY_MARGIN` (default 0.1). Definisi tools dihitung di server dan ikut mengurangi anggaran. `POST /api/chat/preview` mengembalikan rincian `tokens` (`system`, `history`, `tools`, `total`).
- Kartu konteks proyek dibuat otomatis dari chat pertama lewat `UpdateContextCard` (default Gemini, fallback provider lain): `goal` hanya diisi bila masih kosong; `done`/`decisions` hanya bertambah; `doing`/`next` mengikuti chat terbaru; kartu yang diedit manual selama evaluasi tidak ditimpa; jawaban evaluator dipotong maks. 2000 karakter.
- Tiap pesan assistant menyimpan `provider_name`, `model_key`, `latency_ms`, jadi UI menampilkan model mana yang menjawab dan kapan model berganti.
- Jika semua provider gagal, pesan user dihapus (UI mengembalikan teksnya ke kotak input) agar tidak ada dua pesan `user` berurutan.
- **Pilih model:** UI punya dropdown model (`GET /api/chat/models`, hanya model aktif yang provider-nya punya API key). "Otomatis" = coba OpenCode CLI dulu (kecuali `use_tools=true`: langsung ke `ChatService`/`ModelRouter` karena OpenCode CLI tidak menerima tool PCOS); jika gagal, fallback ke `ChatService`/`ModelRouter` yang memilih provider + fallback. Saat `tools` non-kosong, `ModelRouter::dispatch()` hanya memakai kandidat yang adapter-nya `supportsTools() === true`; model pinned non-tool ditolak (`tidak mendukung tool calling`). Model tertentu (`model_id` di `POST .../messages`) = dipaksa lewat `ModelRouter::resolvePinned()`, **tanpa fallback**, dan tetap menghormati anggaran (model berbayar ditolak saat mode restricted/critical).
- Kolom `conversations.mode` (`general`/`learning`/`coach`/`work_execution`) disiapkan untuk modul `Workflows`.

### Lampiran chat (gambar & dokumen)

- Tabel `chat_attachments` (model `ChatAttachment`): `conversation_id`, `message_id` (nullable sampai pesan dikirim), `original_name`, `path`, `mime`, `size`, `kind` (`image`/`document`); file di disk `local` (`storage/app/private/chat-attachments`). Logika di `AttachmentService` + `DocumentTextExtractor`.
- Endpoint: `POST /api/chat/attachments` (multipart field `file`, opsional `conversation_id`) → 201 `{status, data}`; `DELETE /api/chat/attachments/{attachment}` hanya untuk lampiran yang belum terkirim; `GET /chat/attachments/{attachment}` (wajib login, gambar/pdf/teks inline, lainnya unduh). Pesan memakai field `attachment_ids` (maks. `chat.attachments.max_files`, default 5). Pesan boleh berisi lampiran saja tanpa teks.
- Batas & format di `config/chat.php` bagian `attachments` (`CHAT_ATTACHMENT_*`): default 5 file, 10240 KB/file, `max_text_chars` 12000, ekstensi gambar `jpg,jpeg,png,gif,webp`, dokumen teks/kode/pdf/docx/xlsx/doc/xls/ppt/pptx/zip. `src/public/.user.ini` menaikkan batas upload PHP (20M/25M/10 file).
- Gambar dikirim ke provider sebagai bagian multimodal `image_url` (data URL base64); Gemini dikonversi ke `inline_data`. Dokumen diekstrak teksnya oleh `DocumentTextExtractor` (pdf, docx, xlsx, teks) lalu dikirim sebagai blok konteks. `TokenEstimator` menghitung tiap gambar 512 token, bukan base64 per karakter.
- Jika ada lampiran gambar, mode Otomatis melewati OpenCode CLI dan memakai `ChatService`/`ModelRouter` (multimodal via provider); OpenCode CLI manual + gambar ditolak 422. Dokumen teks tetap bisa lewat OpenCode CLI (teksnya ditempel ke prompt). Lampiran ikut dihapus saat pesan/percakapan dihapus; `AttachmentService::cleanupStale()` membersihkan lampiran yatim.
- UI `/chat`: tombol lampiran di kiri textarea, chip lampiran (pratinjau gambar/ukuran), tempel file/gambar via Ctrl+V, lampiran tampil di bubble pesan, bisa ditambah/dihapus saat edit pesan. Route `/chat` dikirim dengan header `Cache-Control: no-store`. Tidak ada route `/pesan`; halaman chat adalah `/chat`.

### OpenCode CLI (agent)

- Dropdown model `/chat` saat halaman dibuka selalu **Otomatis** (`value=""`; tidak memakai localStorage). Di daftar opsi, **Agent → OpenCode CLI (agent) · utama** diletakkan paling atas di bawah Otomatis. Mode Otomatis tanpa tools dicoba dulu lewat `OpenCodeCliService`; jika gagal, fallback ke `ChatService`/`ModelRouter`. Mode Otomatis dengan `use_tools=true` melewati OpenCode CLI dan langsung memakai `ChatService`/`ModelRouter` + kandidat tool-capable. Memilih OpenCode CLI manual mengirim `opencode_cli: true` dan hanya memakai OpenCode (tanpa fallback).
- Server: `opencode serve` dedicated di host Windows, `127.0.0.1:4096`, password via env `OPENCODE_SERVER_PASSWORD`. Autostart Scheduled Task `OpenCode Serve PCOS` (trigger AtLogOn + trigger berkala tiap 1 menit, `MultipleInstances=IgnoreNew`) → action PowerShell pembungkus cek port `4096` dulu: jika sudah listen tidak menjalankan instance baru, jika mati menjalankan `C:\Users\Gradial\.config\opencode\pcos-serve.ps1` (password di `pcos-serve.password`; script & log tidak masuk repo). Uji matikan paksa: service pulih otomatis ±25 detik, 1 listener, auth 200. Tanpa password → 401.
- Kontainer memanggil `http://host.docker.internal:4096` dengan Basic Auth user `opencode`. Konfigurasi Laravel: `config/opencode_cli.php`, variabel `.env`: `OPENCODE_CLI_URL`, `OPENCODE_CLI_USERNAME`, `OPENCODE_CLI_PASSWORD`, `OPENCODE_CLI_DIRECTORY`, `OPENCODE_CLI_ALLOWED_ROOTS`, `OPENCODE_CLI_AGENT`, `OPENCODE_CLI_MODEL`, `OPENCODE_CLI_TIMEOUT`.
- `conversations.opencode_session_id` memetakan chat ke sesi opencode. Sesi dibuat dengan `location.directory` = `OPENCODE_CLI_DIRECTORY` (default `D:\projects\personal-capability-os`, harus di dalam `OPENCODE_CLI_ALLOWED_ROOTS`, default seluruh `D:\`) dan `permissions` allow-all (auto-approve).
- Alur: `POST /api/session` → `POST /api/session/{id}/prompt` → `POST /api/experimental/session/{id}/wait` (non-streaming) → `GET /api/session/{id}/message`; teks jawaban + token resmi disimpan ke `messages` dengan `provider_name=opencode_cli`. Hapus percakapan ikut menghapus sesi opencode.
- Model default: `opencode/deepseek-v4.1-flash-free` (gratis) di `config/opencode_cli.php` via `env('OPENCODE_CLI_MODEL') ?: ...`; env hanya untuk override opsional. Ini hanya nama model, bukan API key: API key provider Laravel tetap terenkripsi di `ai_provider_keys` (bukan `.env`); auth provider OpenCode CLI diatur sendiri oleh server host dan tidak membaca database Laravel. Jangan biarkan jatuh ke model default OpenCode CLI yang bisa berbayar (mis. Anthropic kredit habis → gagal → fallback Groq).
- Batasan v1: edit pesan di percakapan OpenCode CLI ditolak 422; memori/kartu konteks aplikasi tidak disuntik (opencode memakai `AGENTS.md`/konfigurasi foldernya sendiri). Tool-calling PCOS (file/browser) hanya berjalan lewat jalur `ChatService`/`ModelRouter`, tidak tersedia di OpenCode CLI; wrapper MCP untuk OpenCode CLI dicatat sebagai tugas lanjutan.

### Tool browser desktop

- Bridge host Windows di `browser-bridge/` (Node + `playwright-core` 1.55.0, Chrome terpasang) listen `127.0.0.1:4097` dengan Bearer token (`BROWSER_TOOLS_TOKEN`; file `C:\Users\Gradial\.config\opencode\pcos-browser.password`, di luar repo). Endpoint: `GET /health`, `POST /open|/snapshot|/click|/fill|/close`.
- Autostart: Scheduled Task `PCOS Browser Bridge` (LogonTrigger + TimeTrigger tiap 1 menit, `MultipleInstances=IgnoreNew`) → wrapper cek port `4097` lalu jalankan `pcos-browser.ps1` (log `logs\pcos-browser.log`).
- Laravel: `config/browser_tools.php` (`BROWSER_TOOLS_ENABLED`, `BROWSER_TOOLS_URL` default `http://host.docker.internal:4097`, `BROWSER_TOOLS_TOKEN`, `BROWSER_TOOLS_TIMEOUT`, `BROWSER_TOOLS_MAX_SNAPSHOT_CHARS`). `BrowserTools` mendefinisikan `browser_open`, `browser_snapshot`, `browser_click`, `browser_fill`; `ChatTools` menggabungkan `ProjectFileTools` + `BrowserTools` dan dipakai `ModelRouter`, `ChatService`, `ChatController`.
- Tool browser hanya dikirim ke model saat checkbox tools aktif dan `browser_tools.enabled=true`; snapshot/teks dibatasi `max_snapshot_chars` (default 4000) di bridge dan Laravel; `browser_open` hanya menerima http/https.
- Hanya berjalan lewat jalur `ChatService`/`ModelRouter` (model provider tool-capable); OpenCode CLI tidak menerima tool PCOS — wrapper MCP dicatat sebagai tugas lanjutan. Mode Otomatis + checkbox tools melewati OpenCode CLI otomatis dan `ModelRouter` menyaring kandidat non-tool (Gemini/OpenCode API/mock).
- Setelah menarik perubahan: `docker compose exec app php artisan config:clear` lalu `docker compose restart worker`.

## Tugas & timer

- Halaman `/tasks`; API `GET /api/tasks`, `GET|POST /api/projects/{id}/tasks`, `PATCH|DELETE /api/tasks/{id}`, dan aksi `POST /api/tasks/{id}/{approve|start|pause|defer|cancel|complete|reopen}`.
- Status: `proposed` (diusulkan agent, menunggu ACC) -> `approved` -> `in_progress` <-> `paused`; `deferred` (ditunda), `cancelled` (tidak jadi), `done`. Aturan perpindahan ada di `TaskWorkflowService` (satu-satunya tempat status berubah; `PATCH` dengan `status` ditolak 422).
- Timer: tabel `task_time_entries` (sesi `started_at` .. `ended_at`, `NULL` = berjalan). Dihitung di server. Hanya satu tugas berjalan sekaligus: `start` otomatis menjeda tugas lain.
- Tugas buatan pengguna langsung `approved`. Status `proposed` disiapkan untuk usulan agent (rencana pagi).

## Menambah provider / model AI

Bedakan **provider** (layanan/API, mis. Mistral atau OpenRouter) dari **model** (ID model pada satu provider). `.env` menyimpan rahasia dan nilai konfigurasi default; daftar yang tampil di `/chat` berasal dari tabel `ai_providers`/`ai_models` yang diisi oleh seeder.

### Menambah model pada provider yang sudah ada
1. Verifikasi ID model persis dari dokumentasi atau endpoint resmi provider. Jangan menebak ID.
2. Jika ingin model itu menjadi default provider, ubah `NAMA_MODEL` di `.env` dan `.env.example`. Kalau hanya menambah pilihan model, perubahan env tidak wajib.
3. Tambahkan satu blok model di provider yang sudah ada pada `database/seeders/AIProviderAndModelSeeder.php`: `model_key`, `capability_tier` (`lightweight`/`standard`/`coding`/`reasoning`), `input_cost`, `output_cost` per 1 juta token, `is_free`, dan `is_active`.
4. Jalankan aktivasi dan verifikasi di bawah.

### Menambah provider baru
1. Verifikasi base URL/format endpoint dan ID model dari dokumentasi resmi provider.
2. Tambahkan variabel secret/default ke `.env` lokal; tambahkan nama variabel kosong ke `src/.env.example`. Jangan pernah menaruh API key di Git.
3. Tambahkan config provider di `config/ai.php`. Untuk API Chat Completions OpenAI-compatible, gunakan `'driver' => 'openai_compatible'`, `api_key`, `base_url`, `model`, dan `timeout`; contoh yang aktif ada pada `mistral`, `groq`, dan `cloudflare`. Provider dengan API khusus perlu class baru di `Modules/AIGateway/Providers`, implement `AIProviderInterface` (`generate`, `name`, `supportsTools`) dan daftarkan pada `ModelRouter::makeProvider()`.
4. Tambahkan provider dan model pada `AIProviderAndModelSeeder.php`. Nama provider harus sama persis dengan key `config('ai.providers')`. Isi biaya yang diverifikasi, status gratis/berbayar, tier, dan status aktif.
5. Jika provider punya perilaku tool calling khusus, pastikan `supportsTools()` dan format tool call/result benar; jangan mengklaim dukungan tools hanya karena endpoint menerima payload OpenAI.

### Aktivasi dan pemeriksaan
Jalankan dari root repository:

```sh
docker compose exec app php artisan config:clear
docker compose exec app php artisan db:seed --class=AIProviderAndModelSeeder --force
docker compose exec app php artisan ai:import-env-keys
docker compose restart app worker
```

Lalu buka `/chat` dan periksa model muncul di dropdown. Endpoint `GET /api/chat/models` hanya mengembalikan model aktif dari provider aktif yang API key-nya tersedia. Mode **Otomatis** memilih menurut `AI_DEFAULT_PROVIDER`, routing/tier, anggaran, dan prioritas; memilih model dari dropdown memaksa router memakai model tersebut (tanpa fallback). Mengubah `AI_DEFAULT_PROVIDER` perlu nilai provider yang sudah ada di config dan database.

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
