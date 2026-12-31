---
title: Personal Capability OS (PCOS) v1.0
tags:
  - pcos
  - laravel-13
  - ai-gateway
  - modular-monolith
  - mvp
status: in-progress
---

# Personal Capability OS (PCOS) v1.0 — Dokumentasi Proyek

> Terakhir diperbarui: 31 Desember 2026, mengikuti `HANDOFF.md` per 31 Desember (Milestone 3 berjalan).

Status sesi terbaru: [[HANDOFF]]

## 1. Tujuan Program
**Personal Capability OS** adalah sistem operasi produktivitas dan pengembangan kapabilitas pribadi berbasis **Laravel 13.48.0 (Modular Monolith)** yang dirancang untuk:
- **Menjadi Satu Pintu AI (AI Gateway):** Tidak mengunci aplikasi pada satu penyedia AI saja. Mendukung multi-provider (OpenRouter, Gemini, OpenCode, OpenAI, Groq, Mistral, Ollama lokal) dengan *auto-fallback* jika salah satu provider terkena *rate limit* atau *error*.
- **Manajemen Anggaran Token yang Jujur & Adaptif:** Mengontrol pemakaian token harian melalui `BudgetAllocator` (`normal`, `warning`, `restricted`, `critical`) dan mencatat pemakaian secara jujur dengan memisahkan `actual_tokens` (resmi dari API) vs `estimated_tokens` (estimasi lokal).
- **Eksekusi Andal (Sync & Async):** Mendukung respons cepat (Sync) maupun tugas panjang di *background* (Async) menggunakan Redis Queue Worker (`pcos_worker`) agar tidak *timeout*.
- **Sumber Kebenaran Tunggal:** Menyimpan target proyek, bukti kerja, memori 4 kategori, dan evaluasi kompetensi langsung di database MariaDB 11—bukan sekadar tersebar di riwayat chat.

---

## 2. Arsitektur & Stack Teknologi
- **Backend:** Laravel Framework 13.48.0 (PHP) — Modular Monolith (`app/Modules/...`)
- **Frontend:** Blade + HTML/CSS + JavaScript/jQuery (tanpa proses build Node/Vite)
- **Database:** MariaDB 11 (`pcos_db`, port host `3307`)
- **Queue & Cache:** Redis + Laravel Queue Worker (`pcos_worker`)
- **Web Server / Lokal:** Docker Compose (`pcos_app`, `pcos_web`, `pcos_db`, `pcos_worker`, `pcos_redis`, `pcos_phpmyadmin`, `pcos_ollama`)
- **Alamat:** aplikasi `http://127.0.0.1:8088`, phpMyAdmin `http://127.0.0.1:8089`, Redis port host `6380`

### Struktur `app/Modules/`
- `AIGateway/` — Kontrak `AIProviderInterface`, DTO (`AIRequest`, `AIResponse`), 4 Adapter Provider + `MockProvider` (untuk dev tanpa API key), `ModelRouter`, `TokenEstimator`, `UsageTracker`.
- `AIResourceManager/` — Model `AIUsageLog`, `AIQuotaSnapshot`, dan service `BudgetAllocator`.
- `MasterAgent/` — *(Rencana berikutnya)* Orchestrator & Prompts.
- `Projects/` — **(Selesai)** CRUD proyek dan tugas (`project_tasks`) di `/api/projects` dan `/api/tasks`.
- `Memory/` — **(Selesai)** CRUD memori 4 kategori (`personal`, `competency`, `project`, `activity`) di `/api/memories`; `is_editable=false` mengunci ubah/hapus.
- `Assessment/` — *(Rencana berikutnya)* Tes kecil & evaluasi kompetensi 2 mingguan.
- `Workflows/` — *(Rencana berikutnya)* Proses non-agentic (`Learning`, `Coach`, `WorkExecution`).

---

## 3. Progres Sampai Saat Ini

### ✅ Sudah Selesai & Terverifikasi
1. **Kontrak & DTO `AIGateway`:** `AIProviderInterface`, `AIRequest`, dan `AIResponse` (`readonly class` PHP 8.2+).
2. **4 Adapter Provider:** `OpenRouterProvider`, `GeminiProvider`, `OpenCodeProvider`, dan `OpenAIProvider` sudah mengukur `latency_ms` (`hrtime(true)`) dan memisahkan `actual_tokens` vs `source_type`.
3. **Kejujuran Data (`TokenEstimator` & `UsageTracker`):**
   - `TokenEstimator` sudah diuji manual dan akurat (rumus `ceil(mb_strlen / 4) + 4` per pesan + `2` priming overhead).
   - `UsageTracker` sudah diuji ke `OpenRouterProvider` dan masuk ke tabel `ai_usage_logs` dengan `source_type = "actual"`.
4. **Database Inti MVP v1.0:** Migration `create_pcos_core_tables` selesai dijalankan (8 tabel: `ai_providers`, `ai_models`, `ai_usage_logs`, `ai_quota_snapshots`, `projects`, `project_tasks`, `memories`, `assessments`).
5. **Seeder Awal:** `AIProviderAndModelSeeder` siap dan *idempotent* untuk mengisi 4 provider beserta `capability_tier` dan status `is_free`.
6. **Routing Adaptif & Budget:** `BudgetAllocator` dan `ModelRouter` sudah berfungsi memilih model berdasarkan `task_type`, `priority`, dan mode anggaran.
7. **Asynchronous Queue:** `ProcessAIRequestJob` terhubung ke Redis worker `pcos_worker` dengan penyimpanan status di Redis Cache (`ai_job:{jobId}`).
8. **API Endpoints:**
   - `GET /api/ai/budget` — Status mode anggaran `BudgetAllocator`.
   - `GET /api/ai/summary` — Ringkasan global & per provider langsung dari `ai_usage_logs` (teruji: 5 request sukses — 4 OpenRouter, 1 Gemini).
   - `POST /api/ai/generate` — Eksekusi Sync via `ModelRouter`.
   - `POST /api/ai/generate-async` & `GET /api/ai/jobs/{jobId}` — Eksekusi Async via Redis queue.
   - `GET /api/health` — Status database, Redis, cache (publik).
   - `/api/projects`, `/api/tasks`, `/api/memories` — CRUD (butuh login atau Basic Auth).
9. **Dashboard Monitoring (`/ai-dashboard`):** UI Blade + jQuery untuk memantau budget, tabel token per provider, dan form uji Sync/Async dengan polling otomatis.
10. **Modul `Projects`:** CRUD proyek dan tugas.
11. **Modul `Memory`:** CRUD memori 4 kategori dengan filter `?category=&project_id=`.
12. **Autentikasi:** halaman login `/login` sebagai halaman awal (sesi Laravel di Redis, batas 5 percobaan/menit per email+IP, tombol Keluar di dashboard). Route API pribadi memakai grup middleware `pcos` (`SessionOrBasicAuth`): sesi login untuk browser atau HTTP Basic Auth untuk curl/script.
13. **Health check:** `GET /api/health` (publik) mengecek database, Redis, dan cache; 200 `ok` atau 503 `degraded`.
14. **`MockProvider`:** dengan `AI_DEFAULT_PROVIDER=mock`, request dijawab stub tanpa memanggil API eksternal.
15. **Routing menghormati provider default:** `AI_DEFAULT_PROVIDER` selalu dicoba pertama, lalu sisanya berdasarkan tier, biaya, dan priority.
16. **Validasi terpusat:** `GenerateAIRequest` (FormRequest) dipakai `generate` dan `generateAsync`.
17. **Pembersihan:** gateway lama `Services/AI`, `AIServiceProvider`, model `AiRequestLog`, dan migrasi `ai_request_logs` sudah dihapus dari kode; `composer.json` diberi nama proyek sendiri.

### Tambahan 22 Desember
- **Chat `/chat`:** pilih/buat/edit/hapus proyek, rename dan share chat (tautan baca-saja `/shared/{token}`, bisa dicabut), edit pesan lalu kirim ulang.
- **Konteks proyek:** tujuan, status, maksimal 12 tugas, dan maksimal 16 pesan dari 5 percakapan lain (anggaran 1400 token).
- **Tool calling:** `read_project_file`, `search_project_files`, `list_project_directory`, `apply_project_edit` (hanya usulan, belum menulis file). Didukung OpenAI, OpenRouter, dan OpenAI-compatible; maksimal 6 putaran.
- **Provider:** default `groq` (`qwen/qwen3.8-27b`), `mistral_local` (`ministral-3:3b` via Ollama) sebagai cadangan terakhir. Mistral cloud dinonaktifkan.
- **Batas waktu:** Ministral lokal 900 detik; Nginx dan endpoint kirim/edit chat 1200 detik.
- **Jawaban terpotong:** `ModelRouter` meneruskan jawaban maksimal dua kali; chat tidak lagi mengirim `max_tokens`.
- **Renderer Markdown:** perbaikan blok kode.

### Tambahan 28 Desember — Pengaturan AI Tahap 1–6
- **Skema:** `ai_providers` mendapat `driver` (`openai_compatible`/`gemini`) dan `timeout`; tabel `ai_provider_keys` menyimpan API key terenkripsi (`cast encrypted`), `priority`, `is_active`, `cooldown_until`, status tes.
- **Model & command:** `AIProvider`, `AIProviderKey` (masking `••••abcd`), `AIModel`; `php artisan ai:import-env-keys [--dry-run]` mengimpor key `.env` secara idempoten.
- **Router:** `ModelRouter` membaca konfigurasi provider & key dari database (key aktif, tidak cooldown, urut priority); `.env` tetap fallback sementara. Dropdown `/chat` memakai `hasUsableKey()`.
- **UI CRUD `/ai-settings`:** kelola provider, model, dan API key lewat halaman wajib login dan endpoint `/api/ai-settings` (middleware `pcos`). Key hanya tampil tersamar `••••abcd`; update key kosong mempertahankan key lama.
- **Tes koneksi:** `POST /api/ai-settings/keys/{key}/test` mengirim request minimal ke provider sesuai driver, menyimpan `last_test_status`/`last_test_at`/`last_error`, dan mendiagnosa 401/403, 404, 429, 400, 5xx, timeout, serta gangguan koneksi dengan redaksi key. Tombol **Tes** tersedia di tiap baris key; endpoint tes manual tidak mengubah cooldown.
- **Rotasi 429:** saat dispatch nyata mendapat HTTP 429, `ModelRouter` menandai key itu `cooldown_until` (default 60 detik atau `Retry-After` jika lebih lama) lalu otomatis mencoba key berikutnya pada provider yang sama urut prioritas sebelum fallback ke provider lain. Error non-429 tidak merotasi key; key kembali tersedia otomatis setelah cooldown lewat.
- **Test PHPUnit:** 56 test (498 asersi) lulus di SQLite `:memory:` dengan `Http::fake()` tanpa request nyata, mencakup enkripsi/masking key, impor `.env` (dry-run & idempoten), rotasi 429/cooldown/`Retry-After`, fallback `.env`, CRUD `/api/ai-settings`, serta tes koneksi (OpenAI-compatible/Gemini, matriks error, timeout, redaksi, batas 500 karakter). Perintah: `docker compose exec app php artisan test`.
- **Status:** Tahap 1–6 selesai dan terverifikasi. API key AI di `.env` sudah dikosongkan setelah backup `APP_KEY` + database (backup di luar repo); key aktif hanya tersimpan terenkripsi di database. Detail di `HANDOFF.md` bagian 9.

### Tambahan 29 Desember — Tool browser, hemat token, kartu konteks, OpenCode CLI
- **Tool browser desktop:** bridge host `http://127.0.0.1:4097` (Node + `playwright-core`, memakai Chrome terpasang), autostart Scheduled Task `PCOS Browser Bridge`. Tool: `browser_open`, `browser_snapshot`, `browser_click`, `browser_fill` (`config/browser_tools.php`); hanya dikirim saat checkbox tools aktif. Tool browser bisa dipakai model provider tool-capable, belum lewat OpenCode CLI (rencana wrapper MCP).
- **OpenCode CLI di Chat:** `opencode serve` dedicated `127.0.0.1:4096` (Scheduled Task `OpenCode Serve PCOS`), `OpenCodeCliService`, default model gratis `opencode/deepseek-v4.1-flash-free`. Mode Otomatis tanpa tools mencoba OpenCode CLI dulu lalu fallback ke `ModelRouter`; percakapan proyek memicu evaluasi kartu.
- **Hemat token & kartu konteks:** kartu konteks proyek dibuat/diperbarui otomatis lewat AI Gateway (default Gemini `gemini-3.5-flash-lite`, fallback provider lain); `config/chat.php` membatasi `max_card_tokens` (800) dan `token_safety_margin` (0.1); `HistorySelector` mengirim 1 tanya jawab terakhir + maks. 3 relevan; pratinjau konteks `POST /api/chat/preview`; jawaban evaluator dipotong maks. 2000 karakter.
- **UI `/chat`:** redesign ala Claude Desktop (tema hangat light/dark, sidebar kolaps tersimpan di localStorage), renderer blok kode Markdown diperbaiki.
- **Pengaturan AI `/ai-settings`:** CRUD provider/model/key terenkripsi, tes koneksi, rotasi key otomatis saat 429 (detail di bagian 9 `HANDOFF.md`).

### Tambahan 31 Desember — Lampiran chat & routing model tool-capable
- **Lampiran gambar & dokumen:** tabel `chat_attachments`, model `ChatAttachment`, `AttachmentService`, `DocumentTextExtractor`, file di `storage/app/private/chat-attachments`. Endpoint `POST /api/chat/attachments`, `DELETE /api/chat/attachments/{attachment}`, `GET /chat/attachments/{attachment}`. Batas 5 file/pesan, 10 MB/file (`CHAT_ATTACHMENT_*`), ekstensi gambar + dokumen teks/kode/pdf/docx/xlsx/pptx/zip. Gambar multimodal (`image_url`/Gemini `inline_data`, 512 token estimasi), dokumen diekstrak jadi blok konteks; lampiran ikut terhapus saat pesan/percakapan dihapus. UI: tombol lampiran, chip pratinjau, tempel Ctrl+V, lampiran bisa diubah saat edit pesan. `src/public/.user.ini` menaikkan batas upload PHP; `/chat` memakai `Cache-Control: no-store`.
- **Routing Otomatis + tools:** mode Otomatis dengan tools melewati OpenCode CLI dan langsung ke `ChatService`/`ModelRouter`; router menyaring kandidat hanya adapter `supportsTools() === true` (Groq, Cloudflare, OpenRouter, OpenAI, Mistral); Gemini/OpenCode API/mock dilewati; model pinned non-tool ditolak. Tanpa tools, mode Otomatis tetap mencoba OpenCode CLI dulu.
- **Test:** `ChatAttachmentTest` (6 test) + `ToolCapableRoutingTest` (4 test); total suite **84 passed (615 assertions)**. Commit `f722814`, sudah di-push ke `origin/main` 31 Desember 2026.

### 🚧 Masalah yang Diketahui
- **Model gratis OpenCode tidak bisa dipakai lewat API.** Request dari aplikasi ditolak (`Model is unavailable` / `FreeUsageLimitError`), sedangkan OpenCode CLI berhasil karena memakai akses gratis bawaannya sendiri. Pilihan: nonaktifkan provider (`ai_providers.is_active = 0`) atau pakai model Zen berbayar (tanpa akhiran `-free`, set `is_free = 0`). Aplikasi tetap berjalan karena auto-fallback ke provider lain.
- *(Terselesaikan)* Dashboard tertahan di `LOADING...` karena `<script>` yang terpotong; sudah diperbaiki.

### ⏭️ Langkah Selanjutnya
- Verifikasi di browser: blok kode, tombol Salin, input multi-baris, buat/pilih proyek, kesinambungan lintas chat.
- Tambah test: parser Markdown dan tool calling.
- Hubungkan alur persetujuan `apply_project_edit`.
- Bungkus tool browser desktop sebagai wrapper MCP agar bisa dipakai OpenCode CLI.
- Buat izin tulis log permanen di Docker.
- Memutuskan nasib provider OpenCode (nonaktifkan atau pakai model berbayar).
- Membangun modul `Assessment` (skor 0–100 per area kompetensi, level kemandirian, bukti; evaluasi 2 mingguan).
- Membangun `Workflows` (`Learning`, `Coach`, `WorkExecution`) dan `MasterAgent` (orkestrator yang membaca `Memory` dan `Assessment`).

---

## 4. Alur Program (Request Flow)

### A. Alur Eksekusi Sinkron (Sync)
```text
User / Dashboard / Postman
   │  POST /api/ai/generate (prompt, task_type, priority)
   ▼
AIResourceController::generate()
   │  Membuat DTO AIRequest
   ▼
ModelRouter::dispatch(AIRequest)
   ├──► TokenEstimator::estimateMessages()  (hitung estimasi awal)
   ├──► BudgetAllocator::currentMode()      (normal / warning / restricted / critical)
   ├──► Query ai_providers + ai_models      (urutkan berdasarkan capability_tier, is_free, priority)
   ▼
Loop Kandidat Provider (Auto-Fallback)
   ├──► Adapter::generate(AIRequest)        (mis. OpenRouter / Gemini / OpenCode / OpenAI)
   ├──► Jika SUKSES: UsageTracker::recordSuccess() ──► Tabel ai_usage_logs (status: success)
   └──► Jika GAGAL:  UsageTracker::recordFailure() ──► Tabel ai_usage_logs (status: failed) ──► Lanjut kandidat berikutnya
   ▼
Return JSON Response (provider, model, content, usage, latency_ms)
```

### B. Alur Eksekusi Asinkron (Async Queue)
```text
User / Dashboard
   │  POST /api/ai/generate-async
   ▼
AIResourceController::generateAsync()
   ├──► Generate UUID job_id
   ├──► Redis Cache: ai_job:{job_id} = { status: "queued" }
   └──► Dispatch ProcessAIRequestJob ke Redis Queue (pcos_worker)
   ▼
HTTP 202 Accepted (mengembalikan job_id & check_url)
   │
   ▼  (Di background oleh container pcos_worker)
ProcessAIRequestJob::handle(ModelRouter)
   ├──► Update Cache: status = "processing"
   ├──► ModelRouter::dispatch(AIRequest)
   └──► Update Cache: status = "completed" (+ hasil) atau "failed" (+ error)
   │
   ▼  (Polling setiap 1.5 detik dari Dashboard)
GET /api/ai/jobs/{job_id} ──► Tampilkan hasil ke layar & refresh tabel/budget
```

---

## 5. Hal Penting yang Harus Diperhatikan

1. **Kejujuran Data Token:**
   - Kolom `actual_tokens` **hanya boleh diisi** jika provider mengembalikan data resmi (`usage.total_tokens` atau `usageMetadata.totalTokenCount`).
   - Jangan pernah menimpa `actual_tokens` dengan angka estimasi.
   - Selisih besar antara `actual_tokens` dan `estimated_tokens` pada model *reasoning* (seperti `nvidia/nemotron-3.5-lightning:free`) adalah **normal** karena API ikut menghitung *thinking/reasoning tokens* di balik layar.
2. **Restart Queue Worker Setelah Ubah Kode:**
   - `pcos_worker` menyimpan kode PHP di memori. Setiap kali mengubah `ProcessAIRequestJob`, `ModelRouter`, atau provider, wajib jalankan:
     ```powershell
     docker restart pcos_worker
     ```
3. **Refresh Autoload & Cache View:**
   - Jika menambah file/class baru di `app/Modules/` → jalankan `docker exec -it pcos_app composer dump-autoload`.
   - Jika mengubah file Blade tetapi tampilan belum berubah → jalankan `docker exec -it pcos_app php artisan view:clear` lalu tekan `Ctrl + Shift + R` di browser.
4. **Keamanan API Key:**
   - phpMyAdmin (`8089`), database (`3307`), dan Redis (`6380`) di `docker-compose.yml` belum dibatasi ke `127.0.0.1`.
   - Semua API key hanya disimpan di `src/.env`, tidak pernah di-*hardcode* di dalam provider atau database.
   - Jangan menempelkan isi `.env` ke chat atau repositori. Jika bocor, segera cabut dan buat ulang key di dashboard provider.
5. **Autentikasi:**
   - Username login adalah **email** (contoh `saiful@local`), bukan nama.
   - Route API baru yang berisi data pribadi wajib dibungkus `Route::middleware('pcos')`.
   - Di PowerShell gunakan `curl.exe` (bukan `curl`) dan sertakan `-u email:password` untuk memanggil API.
   - Sebelum dipindah ke server, set `APP_DEBUG=false` di `.env`.

---

## 6. Petunjuk & Q&A Troubleshooting

**Q: Kenapa `actual_tokens` di `ai_usage_logs` jauh lebih besar dari `estimated_tokens`?**
> **A:** `TokenEstimator` hanya menghitung panjang teks `messages` + jawaban akhir (`content`). Model bertipe *reasoning* menghasilkan token berpikir internal yang tidak tampil di `content`, tetapi tetap dihitung resmi oleh provider.

**Q: Kenapa muncul error `Interface "App\Modules\AIGateway\Contracts\AIProviderInterface" not found`?**
> **A:** Pastikan file berada tepat di `src/app/Modules/AIGateway/Contracts/AIProviderInterface.php` dengan namespace `App\Modules\AIGateway\Contracts`, lalu jalankan `docker exec -it pcos_app composer dump-autoload`.

**Q: Kenapa tampilan `/ai-dashboard` stuck di `LOADING...` padahal API `/api/ai/budget` dan `/api/ai/summary` normal?**
> **A:** Buka Console browser (`F12`). Ketik `typeof $`:
> - Jika `'undefined'`, CDN jQuery gagal dimuat/diblokir.
> - Jika `'function'`, ketik `loadDashboardData()`. Jika muncul `is not defined`, berarti blok `<script>` di `dashboard.blade.php` terpotong atau ada error sintaks JS. Ganti ulang blok `<script>` secara utuh, jalankan `php artisan view:clear`, lalu `Ctrl + Shift + R`.

**Q: Bagaimana cara mengecek isi tabel MariaDB dengan cepat?**
> **A:** Jalankan salah satu perintah berikut di PowerShell:
> - `docker exec -it pcos_app php artisan db:show`
> - Atau pakai GUI (DBeaver/HeidiSQL) ke host `127.0.0.1` port **`3307`**.

**Q: Bagaimana cara memantau apakah `pcos_worker` benar-benar memproses job Async?**
> **A:** Jalankan `docker logs -f pcos_worker` di PowerShell, lalu kirim request lewat mode Async di `/ai-dashboard`.

**Q: Di mana mengatur batas token harian untuk `BudgetAllocator`?**
> **A:** Tambahkan atau ubah variabel `AI_DAILY_TOKEN_BUDGET=100000` di `src/.env` (default 100.000 token/hari).

**Q: Kenapa provider yang sudah di-set default tidak muncul di tabel "Ringkasan per Provider"?**
> **A:** Tabel itu dibaca dari `ai_usage_logs`, jadi hanya provider yang pernah dipanggil yang tampil. Pastikan provider punya baris di `ai_models` (seeder melewati model yang `*_MODEL`-nya kosong di `.env`), lalu jalankan `php artisan db:seed --class=AIProviderAndModelSeeder`.

**Q: Kenapa provider gagal terus (success rate 0%) tetapi request tetap berhasil?**
> **A:** Router otomatis jatuh ke provider berikutnya (kolom Fallback bertambah). Lihat penyebabnya di kolom `error_message` tabel `ai_usage_logs`. `actual_tokens` 0 pada request gagal itu normal, karena hanya diisi jika provider menjawab sukses.

**Q: Bagaimana menambah provider atau model?**
> **A:** Ikuti `src/AGENTS.md` bagian **Menambah provider / model AI** (ringkasnya ada di `HANDOFF.md` bagian 8).

**Q: Bagaimana menjalankan model lokal?**
> **A:** `docker compose up -d ollama`, lalu sekali saja `docker compose exec ollama ollama pull ministral-3:3b`.

**Q: Kenapa login berulang kali gagal padahal password benar?**
> **A:** Kolom pertama harus diisi **email**, bukan nama. Setelah 5 kali salah, tunggu sekitar satu menit. Buat atau reset user: `docker compose exec app php artisan tinker --execute="App\Models\User::updateOrCreate(['email'=>'saiful@local'], ['name'=>'Saiful','password'=>'PASSWORD_BARU']);"`.