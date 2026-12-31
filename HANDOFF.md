---
project: Personal Capability OS
type: handoff
status: active
milestone: Milestone 3
updated: 2026-12-31
stack:
  - Laravel 13
  - PHP 8.4
  - MariaDB
  - Redis
  - Docker
  - Ollama
related:
  - "[[AGENTS]]"
---

# HANDOFF — Personal Capability OS (MVP)



## 📌 Referensi Cepat
- **Tujuan:** [[## 1. Tujuan Proyek]]




## 📝 Catatan Transisi
Gambaran utuh proyek: [[dokumentasi_lengkap_personal_capability_os_v1_0]]

### Update 31 Desember: lampiran chat & penyempurnaan UI
- **Lampiran gambar & dokumen:** tabel baru `chat_attachments` (migrasi `2026_12_31_100000_create_chat_attachments_table.php`), model `ChatAttachment`, `AttachmentService`, `DocumentTextExtractor`. File disimpan di disk `local` (`storage/app/private/chat-attachments`).
  - Endpoint: `POST /api/chat/attachments` (unggah), `DELETE /api/chat/attachments/{attachment}` (batalkan sebelum dikirim), `GET /chat/attachments/{attachment}` (tampil/unduh, wajib login).
  - Batas: maks. 5 file/pesan, 10 MB/file (`config/chat.php` → `CHAT_ATTACHMENT_*`), ekstensi diizinkan default gambar (`jpg,jpeg,png,gif,webp`), dokumen teks/kode, `pdf`, `docx`, `xlsx`, `pptx`, zip, dll.
  - Gambar dikirim sebagai `image_url` multimodal (OpenAI-compatible/Gemini `inline_data`); dokumen diekstrak teksnya (txt, pdf, docx, xlsx) dan disuntik sebagai blok konteks. Lampiran gambar (dan `attachment_ids`) membuat mode Otomatis melewati OpenCode CLI; OpenCode CLI manual menolak lampiran gambar (422). `TokenEstimator` menghitung gambar 512 token (bukan base64 per karakter). Pesan bisa berisi lampiran saja tanpa teks. Lampiran ikut terhapus saat pesan/percakapan dihapus.
  - UI: tombol lampiran di kiri textarea, chip lampiran dengan pratinjau gambar/ukuran file, tempel (Ctrl+V) gambar/file, lampiran tampil di bubble pesan dan bisa diubah saat edit pesan.
- **UI & konfigurasi:** kotak pesan dirapikan (`.box-main`, tombol lampiran di kiri), `/chat` dikirim dengan header `Cache-Control: no-store` agar perubahan Blade langsung terlihat; `src/public/.user.ini` menaikkan `upload_max_filesize=20M`, `post_max_size=25M`, `max_file_uploads=10`.
- **Test:** `src/tests/Feature/ChatAttachmentTest.php` (6 test: unggah tolak ekstensi, dokumen jadi konteks, gambar multimodal skip CLI, CLI manual tolak gambar, Gemini `inline_data`, edit hapus lampiran).
- **Test suite:** `php artisan test` **84 passed (615 assertions)**.
- **Verifikasi nyata:** bridge Chrome dipakai membuka `/login`, mengisi email `saiful@local`, membuka `/chat`, mengirim pesan lewat UI (tercatat di DB); API chat Otomatis+tools menjawab via Groq `qwen/qwen3.8-27b` dan membuka halaman login, Gemini+tools ditolak 502, Otomatis tanpa tools tetap `opencode_cli`.
- **Catatan:** `buka pcos/<route>` adalah shortcut shell di mesin pengguna (PowerShell/CMD/Git Bash, detail di `~/.config/opencode/AGENTS.md`), bukan route aplikasi; `/pesan` tidak ada, halaman chat adalah `/chat`.

### Update 31 Desember: otomatis + tools memilih model tool-capable
- **`ChatController::send`:** mode Otomatis dengan `use_tools=true` tidak lagi lewat OpenCode CLI (tidak menerima tool PCOS); langsung ke `ChatService`/`ModelRouter`. Tanpa tools, mode Otomatis tetap mencoba OpenCode CLI dulu seperti sebelumnya.
- **`ModelRouter::dispatch`:** jika `tools` non-kosong, kandidat provider disaring hanya yang adapter-nya `supportsTools() === true` (Groq, Cloudflare, OpenRouter, OpenAI, Mistral/openai_compatible). Gemini/OpenCode API/mock dilewati. Model pinned yang tidak mendukung tools ditolak dengan pesan `tidak mendukung tool calling`.
- **UI `/chat`:** label checkbox tools menjadi "Izinkan AI memakai tools (file proyek & browser)"; tooltip model Otomatis menjelaskan bahwa dengan tools aktif model tool-capable dipilih langsung (OpenCode CLI dilewati).
- **Test:** `src/tests/Feature/ToolCapableRoutingTest.php` (4 test): auto+tools skip CLI, router skip Gemini dan pilih provider openai_compatible, pinned non-tool ditolak tanpa request, auto tanpa tools tetap pakai CLI.
- **Verifikasi:** `php artisan test` **84 passed (615 assertions)**; Pint bersih; lint PHP bersih; uji API nyata lolos (Otomatis+tools → Groq, Gemini+tools ditolak, Otomatis tanpa tools → OpenCode CLI).

### Update 29 Desember: Pengaturan AI
- **Menu `/ai-settings`:** CRUD provider, model, dan API key (terenkripsi dengan `APP_KEY`); tombol Tes menampilkan penyebab dan langkah perbaikan.
- **Router:** membaca provider, model, dan key dari database; `.env` hanya cadangan bila provider belum punya baris key.
- **Rotasi:** 429 mengikuti cooldown/Retry-After; 401/403 mengistirahatkan key 1 jam.
- **Impor key:** `php artisan ai:import-env-keys` (coba `--dry-run` dulu).
- **Status:** test lulus; impor key dan pengosongan API key di `.env` sudah dilakukan.
- **Cadangan:** `APP_KEY` wajib disimpan; tanpanya key di database tidak terbaca.

### Update 29 Desember: tool browser desktop (klik tombol & isi form)
- **Bridge host:** `browser-bridge/server.js` (Node + `playwright-core` 1.55.0, kompatibel Node host v18) di `http://127.0.0.1:4097`, Bearer token dari `C:\Users\Gradial\.config\opencode\pcos-browser.password` (di luar repo), memakai Chrome terpasang (visible default). Endpoint: `GET /health` (publik), `POST /open`, `/snapshot`, `/click`, `/fill`, `/close`. Snapshot berisi elemen ber-ref (`e1`, `e2`, ...) + teks halaman, dibatasi 4000 karakter.
- **Autostart:** Scheduled Task `PCOS Browser Bridge` (LogonTrigger + TimeTrigger tiap 1 menit, `MultipleInstances=IgnoreNew`) → action PowerShell pembungkus cek port `4097` lalu jalankan `pcos-browser.ps1` (log `logs\pcos-browser.log`). Uji: task Running, 1 listener, container bisa akses via `host.docker.internal:4097`.
- **Laravel:** `config/browser_tools.php` (`BROWSER_TOOLS_ENABLED`, `BROWSER_TOOLS_URL`, `BROWSER_TOOLS_TOKEN`, `BROWSER_TOOLS_TIMEOUT`, `BROWSER_TOOLS_MAX_SNAPSHOT_CHARS`), `BrowserTools` (tool `browser_open`, `browser_snapshot`, `browser_click`, `browser_fill`), registry `ChatTools` (gabungan `ProjectFileTools` + `BrowserTools`) dipakai `ModelRouter`, `ChatService`, dan `ChatController`. Tool browser hanya dikirim saat checkbox tools aktif dan `browser_tools.enabled`; `browser_open` hanya menerima URL http/https. `.env.example` ditambah `BROWSER_TOOLS_*` dan `CHAT_*`.
- **Verifikasi:** uji nyata dari container ke bridge: buka halaman uji lokal → `browser_fill` "Budi" → `browser_click` → teks halaman "Halo Budi"; `BrowserToolsTest` 5 passed; seluruh suite **74 passed (562 assertions)**; Pint bersih; `config:clear` + restart `pcos_worker` dilakukan; Chrome uji dan server tes sudah dibersihkan.
- **Belum diuji:** tool browser lewat chat AI nyata (baru unit/integrasi fake HTTP + uji bridge langsung). Mode Otomatis `/chat` memakai OpenCode CLI yang tidak menerima tool PCOS; pilih model provider tool-capable dan centang tools.
- **Lanjutan:** membahas wrapper MCP agar tool browser desktop juga bisa dipakai OpenCode CLI (tercatat di kolom `next` kartu proyek Menu Chat).

### Update 29 Desember: hemat token konteks chat tahap 2
- **Instruksi ringkas tunggal:** default `system_prompt` tidak lagi memuat "ringkas dan langsung ke inti"; `brief_answers` menjadi satu-satunya penambah instruksi ringkas.
- **Batas token kartu:** `config/chat.php` menambah `max_card_tokens` (default 800) dan `token_safety_margin` (default 0.1 / 10%). `ChatService::buildContext($conversation, $fileContext, $tools)` membatasi kartu dengan prioritas `doing` → `next` → `goal` → `done` → `decisions`, memotong field dengan penanda `…[dipotong]` bila melebihi jatah.
- **Tools dalam anggaran:** definisi tools dihitung di server dan mengurangi anggaran 6000 token (setelah margin). `ChatController::preview` memakai perhitungan yang sama dan mengembalikan `tokens` (`system`, `history`, `tools`, `total`); UI preview menampilkan rincian tersebut.
- **Evaluator kartu hemat:** `UpdateContextCard` memotong jawaban AI yang dikirim ke evaluator maks. 2000 karakter (sebelumnya 4000).
- **Test & verifikasi:** `ChatContextBudgetTest` 3 passed; seluruh suite **69 passed (547 assertions)**; Pint bersih; `config:clear`, `view:cache`/`view:clear`, dan restart `pcos_worker` dilakukan. Preview nyata proyek 7 dengan tools: total 796 token (system 489, riwayat 10, tools 295), instruksi "Jawab singkat" muncul 1x, kartu konteks ada, 4 tool terkirim. Data/user uji sudah dihapus.
- **Belum diuji:** klik UI preview di browser (endpoint preview diuji via HTTP); akurasi estimasi token vs token aktual provider di UI.
- **Lanjutan:** tool pengendali browser desktop (klik tombol, isi form) akan ditambahkan lewat bridge host Windows + tool-calling PCOS; catatan MCP untuk OpenCode CLI dicatat di kolom `next` kartu proyek Menu Chat untuk dibahas terpisah.

### Update 29 Desember: kartu konteks dibuat dari chat pertama
- **UpdateContextCard:** proyek tanpa kartu tidak lagi dilewati; kartu pertama dibuat dari tanya jawab chat pertama lewat AI Gateway (default Gemini `gemini-3.5-flash-lite`, fallback provider lain). `goal` hanya diisi AI bila tujuan proyek kosong; tujuan yang sudah ada dipertahankan. Kartu yang sudah ada tetap diperbarui dengan aturan lama (`goal` tetap, `done`/`decisions` hanya bertambah). Kartu yang diedit manual selama evaluasi tidak ditimpa.
- **Antrean & UI:** `queueFor()` menandai status `queued` untuk proyek tanpa kartu; label kartu kosong di `/chat` menjelaskan kartu akan dibuat AI dari chat pertama.
- **Test:** `UpdateContextCardTest` 4 passed (tambah 2 test: kartu proyek baru dari chat pertama, goal proyek tidak ditimpa); `ToolTokenUsageTest` 1 passed (3 assertions) terkonfirmasi; seluruh suite 66 passed (535 assertions); Pint bersih; `pcos_worker` direstart.
- **Verifikasi nyata:** proyek baru id 8 tanpa goal → chat pertama (OpenCode CLI, jawaban 21,9 dtk) → worker mengevaluasi kartu via Gemini `gemini-3.5-flash-lite` (899 token aktual, 3,2 dtk) → status `updated`, kartu terisi (goal, done, doing, next, decisions). Data uji sudah dihapus.
- **Catatan:** tool browser desktop tidak terhubung saat verifikasi; alur diuji via endpoint HTTP yang sama dengan UI (`/api/projects`, `/api/conversations`, `/api/conversations/{id}/messages`, `/api/projects/{id}/context-card`). Verifikasi klik UI di browser tetap belum dilakukan.

### Update 26 Desember: chat hemat token
- **Create:** pratinjau konteks sebelum dikirim, bisa diedit dan disalin (`POST /api/chat/preview`).
- **Kartu konteks per proyek:** tujuan, selesai, sedang dikerjakan, berikutnya, keputusan (`ContextCardController`).
- **HistorySelector:** 1 tanya jawab terakhir + maks. 3 yang relevan; kode lama dipotong, jawaban lama maks. 500 karakter.
- **UpdateContextCard:** evaluasi otomatis lewat AI Gateway dengan default Gemini `gemini-3.5-flash-lite` (fallback provider lain) di antrean, bisa dibatalkan, dengan status di `/chat`.
- **Setelan:** `REDIS_QUEUE_RETRY_AFTER=960` di `src/.env`; jalankan `php artisan migrate`, lalu restart `pcos_app` dan `pcos_worker`.
- **Test:** `HistorySelectorTest` lulus; `ExampleTest` disesuaikan dengan pengalihan `/` ke `/login`.
- **Belum diverifikasi:** alur di browser (Kartu → Create → Kirim → evaluasi Gemini).

### Update 28 Desember: pengaturan AI tahap 1–2
- **Database:** kolom `ai_providers.driver` & `timeout`; tabel `ai_provider_keys` (key terenkripsi, priority, is_active, cooldown, status tes).
- **Kode:** model `AIProvider`/`AIProviderKey`/`AIModel`, command `ai:import-env-keys` (impor key `.env`, idempoten).
- **Router:** `ModelRouter` membaca provider & key dari database (prioritas, aktif, skip cooldown) dengan fallback `.env`; detail di bagian 9.

### Update 28 Desember: OpenCode CLI di menu Chat
- **Service host:** `opencode serve` dedicated di `127.0.0.1:4096` dengan password tetap (`OPENCODE_SERVER_PASSWORD`), autostart Scheduled Task `OpenCode Serve PCOS` → `C:\Users\Gradial\.config\opencode\pcos-serve.ps1` (password `pcos-serve.password`, log `logs\pcos-serve.log`; di luar repo). Uji: dengan password 200, tanpa password 401, kontainer bisa akses via `host.docker.internal:4096`. **Watchdog:** trigger berkala tiap 1 menit + action PowerShell pembungkus cek port `4096` (mencegah proses ganda); uji matikan paksa → pulih otomatis 25 detik, 1 listener, auth 200.
- **Laravel:** migrasi `2026_12_28_120000_add_opencode_session_id_to_conversations` (Ran); `config/opencode_cli.php`; `OpenCodeCliService`; opsi dropdown **Agent → OpenCode CLI (agent)** di `/chat`; `ChatController::send` menerima `opencode_cli: true`; `editMessage` menolak 422 untuk percakapan OpenCode; `destroy` menghapus sesi opencode. Env `OPENCODE_CLI_*` ditambah ke `.env` dan `.env.example`. `config:clear` + restart `app`/`worker` sudah dilakukan.
- **Alur:** `POST /api/session` (directory `D:\projects\personal-capability-os`, agent `build`, permissions allow-all) → `prompt` → `experimental .../wait` → `GET .../message`; teks asisten + token resmi disimpan (`provider_name=opencode_cli`, `model_key=provider/model`). Non-streaming, auto-approve, tanpa injeksi memori/kartu aplikasi.
- **Verifikasi:** 2 giliran dalam satu sesi mengembalikan jawaban benar (sesi dipakai ulang, hanya jawaban baru yang diambil); auto-approve shell berhasil; endpoint `POST /api/conversations/{id}/messages` dengan `opencode_cli: true` → 200; mode Otomatis tanpa `model_id`/`opencode_cli` → 200 dengan `provider_name=opencode_cli`; simulasi OpenCode gagal → fallback ke `ChatService` (`fake_router`); edit → 422; hapus percakapan menghapus sesi opencode (GET sesi → 404); render `/chat` 200; `php artisan test` 56 passed (498 assertions); `git diff --check` bersih.
- **Default AI chat:** dropdown `/chat` saat dibuka selalu **Otomatis** (tidak memakai localStorage); OpenCode CLI ditampilkan sebagai opsi utama paling atas. Di backend, mode Otomatis (`model_id` kosong & `opencode_cli` tidak diset) mencoba `OpenCodeCliService` dulu lalu fallback ke `ChatService`/`ModelRouter` jika gagal; memilih OpenCode CLI manual = tanpa fallback. `AI_DEFAULT_PROVIDER` untuk AI Gateway tidak diubah.
- **Model & isolasi API key:** default gratis `opencode/deepseek-v4.1-flash-free` diatur di `config/opencode_cli.php` (`env('OPENCODE_CLI_MODEL') ?: ...`), jadi `OPENCODE_CLI_MODEL` di `.env` boleh kosong (hanya override); ini nama model, bukan API key. Verifikasi: seluruh API key provider di `.env` kosong; `ai_provider_keys` berisi 8 baris terenkripsi (8/8 terdekripsi dengan `APP_KEY`), config runtime kosong (kecuali `mistral_local` default lokal `ollama`). Temuan: model default OpenCode CLI sempat jatuh ke Anthropic (kredit habis) → Otomatis fallback ke Groq; setelah model dikunci, uji Otomatis → `provider_name=opencode_cli`, `model_key=opencode/deepseek-v4.1-flash-free` (~2,2 dtk). Auth provider OpenCode CLI diatur sendiri oleh server host dan tidak membaca `ai_provider_keys` Laravel.
- **Batasan v1:** edit pesan belum didukung; `OPENCODE_CLI_DIRECTORY` default folder proyek ini (bisa diganti via `.env`), akses diizinkan untuk seluruh `D:\`.

### Update 28 Desember: evaluator kartu konteks pindah ke Gemini
- **UpdateContextCard:** evaluasi kartu tidak lagi memanggil Ollama langsung; kini lewat `ModelRouter::dispatch(AIRequest)` dengan `taskType=summary`, `preferred_provider` dari `chat.card_provider` (default `gemini`), dan model default provider di database (`gemini-3.5-flash-lite`). Fallback otomatis ke provider lain bila Gemini gagal. Balasan JSON dibersihkan dulu dari pagar kode Markdown (`extractJson`).
- **Config (`config/chat.php`):** `card_provider` (`CHAT_CARD_PROVIDER`, default `gemini`) dan `card_model` (`CHAT_CARD_MODEL`, kosong = pakai model provider di DB); `card_ollama_url` dihapus.
- **ModelRouter:** parameter opsional `$preferredProvider` di `resolve()` + metadata `preferred_provider` di `dispatch()`; provider pilihan diberi bonus prioritas terbesar (tetap boleh fallback; `mistral_local` tetap fallback terakhir).
- **UI `/chat`:** status evaluasi menjadi `⏳ AI masih memproses kartu` (tidak menyebut Ollama lagi).
- **Pemicu dari OpenCode CLI:** `OpenCodeCliService::send()` kini memanggil `UpdateContextCard::queueFor()` (sama seperti `ChatService`), jadi balasan mode Otomatis/OpenCode CLI di percakapan proyek ikut dievaluasi. Sebelumnya hanya jalur `ChatService` yang memicu evaluasi sehingga kartu tidak berubah setelah chat OpenCode CLI. Ditambah `OpenCodeCardQueueTest` (proyek memicu antrean, non-proyek tidak).
- **Verifikasi:** `UpdateContextCardTest` (2 tes: Gemini dipilih pertama + JSON berpagar kode; fallback ke provider lain saat Gemini gagal) dan `OpenCodeCardQueueTest` (2 tes); `php artisan test` 60 passed (512 assertions); urutan kandidat nyata `gemini/gemini-3.5-flash-lite` lalu Groq; `config:clear` dan restart `pcos_worker` sudah dilakukan; evaluasi ulang manual proyek 6 (q=195, a=196) → status `updated` dalam 3 dtk via Gemini. Chat biasa tetap default Groq (`AI_DEFAULT_PROVIDER` tidak diubah).
- **Setelan:** setelah menarik perubahan, jalankan `docker compose exec app php artisan config:clear` lalu `docker compose restart worker`.

### Update 28 Desember: redesign UI `/chat` ala Claude Desktop
- **File:** `src/resources/views/chat/index.blade.php` (hanya view; tanpa perubahan backend/route).
- **Tema & layout:** palet warna hangat (krem/terakota) untuk light & dark mode; warna sidebar dan area chat disatukan lewat variabel CSS (`--side-*`, `--primary`, `--ai-bg`, dll.); bubble pesan user, tombol kirim, blok kode, dan panel konteks menyesuaikan tema.
- **Sidebar:** brand + subjudul "Ruang kerja AI", tombol **Percakapan baru** di atas, kotak **Proyek** (picker, Edit/Hapus, Buat proyek), daftar tugas dengan ikon chevron, aksi percakapan berupa ikon SVG (ubah nama, bagikan, cabut tautan, hapus), footer menu berikon, serta grup proyek yang bisa dibuka/tutup (`data-project-toggle`) dengan status tersimpan di `localStorage` (`pcos_collapsed_projects`).
- **Kolaps sidebar desktop:** tombol ciutkan (`#side-collapse`) dan tampilkan lagi (`#side-reopen`) memakai kelas `.app.side-collapsed`; status tersimpan di `localStorage` (`pcos_side_collapsed`). Di layar ≤800px sidebar tetap drawer overlay/mobile.
- **Label:** "Chat" → "Percakapan"; empty state "Belum ada percakapan".
- **Verifikasi:** `php artisan view:cache` sukses (lalu `view:clear`); `php artisan test` 60 passed (512 assertions); `git diff --check` bersih.

Sebelum melanjutkan pengerjaan, baca aturan global di [[AGENTS]] dan cek progres terakhir pada bagian [[#HANDOFF — Personal Capability OS (MVP)]].

## 1. Tujuan Proyek
Membangun MVP **Personal Capability OS** berbasis Laravel yang berjalan dalam stack container terisolasi di Windows (Docker Desktop) dan siap dipindahkan langsung ke server **Proxmox / Linux**.

## 2. Arsitektur & Stack Teknologi
- **Framework**: Laravel v13.47.0 (di dalam folder `src/`)
- **PHP Runtime**: PHP 8.4.28 (`pdo_mysql`, `intl`), container `pcos_app`
- **Web Server**: Nginx Alpine (`http://127.0.0.1:8088` -> `pcos_web:80` -> `app:9000`, root `/var/www/html/public`) untuk user saiful@local pass hind nama istri
- **Database**: MariaDB 11.4.4 (`127.0.0.1:3307` -> `pcos_db:3306`, db `pcos`, user `pcos`)
- **phpmyadmin**: http://127.0.0.1:8089 user:pcos pass hind nama istri
- **Cache, Session & Queue**: Redis 7 Alpine, Predis, cache/session/queue menggunakan Redis.
- **Queue Worker**: Container `pcos_worker`, menjalankan `php artisan queue:work redis` (restart setelah mengubah kode Job/ModelRouter/provider).

## 3. Keputusan Teknis Penting
- `src/composer.json` mensyaratkan PHP `^8.3`, sehingga kompatibel dengan runtime PHP 8.4.
- Redis memakai `predis/predis` (`REDIS_CLIENT=predis`) untuk build image ringan tanpa compile C di WSL2.
- Port host Nginx diarahkan ke `127.0.0.1:8088:80` untuk menghindari bentrok port `8080` dan bug IPv6 `localhost` di WSL2.
- Permission folder `storage/` dan `bootstrap/cache/` sudah dibuka (`777`) dan `APP_KEY` sudah digenerate.

## 4. Status Milestone & Hasil Pengujian
### Milestone 1 — Application Foundation [DONE]
- `php artisan --version` -> Laravel Framework 13.47.0 (OK)
- `php artisan migrate --force` -> Berhasil ke MariaDB `pcos` (OK)
- `Redis::ping()` -> `PONG` (OK)
- Browser `http://127.0.0.1:8088` -> HTTP 200 OK (halaman awal Laravel v13.47.0 tampil)
- `php artisan db:show` -> Berhasil terhubung ke MariaDB (OK)
- `Redis::ping()` -> PONG (OK)
- `docker compose ps worker` -> Up (OK)
- `php artisan queue:failed` -> No failed jobs found

### Milestone 2 — AI Gateway & Resource Manager [DONE]
- `GET /api/health` (publik) -> cek database, Redis, cache; 200 `ok` atau 503 `degraded`.
- AI Gateway (`Modules/AIGateway`): `ModelRouter` (routing per task_type/priority/mode anggaran + auto-fallback), `UsageTracker`, `TokenEstimator`, provider Mock/OpenRouter/Gemini/OpenAI/OpenCode. Gateway lama `Services/AI` sudah dihapus.
- Resource Manager (`Modules/AIResourceManager`): `BudgetAllocator` (mode normal/warning/restricted/critical dari `AI_DAILY_TOKEN_BUDGET`), tabel `ai_usage_logs` (aturan kejujuran data: actual vs estimated).
- Endpoint: `/api/ai/summary`, `/api/ai/budget`, `/api/ai/generate`, `/api/ai/generate-async`, `/api/ai/jobs/{id}`; dashboard `/ai-dashboard`.
- Mode `AI_DEFAULT_PROVIDER=mock` untuk dev tanpa API key.
- Autentikasi: halaman login `/login` (halaman awal) dengan sesi; API `/api/ai/*`, `/api/projects*`, `/api/tasks*`, `/api/memories*` menerima sesi login atau HTTP Basic Auth (username = email, contoh `saiful@local`). Detail di `src/AGENTS.md`.
- Skema inti PCOS (migrasi `pcos_core_tables`): `ai_providers`, `ai_models`, `ai_usage_logs`, `ai_quota_snapshots`, `projects`, `project_tasks`, `memories`, `assessments`.
- Modul `Projects`: CRUD `projects` dan `tasks` (dilindungi middleware `pcos`).
- Dokumentasi agent/developer: `src/AGENTS.md` (`src/CLAUDE.md` mengimpornya).

## 5. Pekerjaan Berikutnya (Milestone 3)
1. ~~Lindungi route `projects` dan `tasks` dengan middleware `pcos`.~~ [DONE]
2. ~~Modul `Memory` (tabel `memories`: personal/competency/project/activity).~~ [DONE] CRUD `/api/memories` (filter `?category=&project_id=`, `is_editable=false` mengunci ubah/hapus).
3. Modul `Assessment` (tabel `assessments`: skor + level kemandirian).
4. `MasterAgent` dan `Workflows`.
5. ~~Rapikan duplikasi validasi `generate` / `generateAsync` (FormRequest `App\Http\Requests\GenerateAIRequest`).~~ [DONE]

## 6. Progres Sesi Terbaru (2026-12-22)

### Tool calling dan akses file proyek
- `AIRequest` membawa definisi tools dan `AIResponse` membawa tool calls. `AIProviderInterface` menambahkan `supportsTools()`; OpenAI, OpenRouter, dan OpenAI-compatible mendukung tools. Gemini, OpenCode, dan Mock belum mendukungnya.
- `ModelRouter` menjalankan siklus tool call sampai jawaban akhir, dengan batas 6 putaran. Tool definitions dan executor ada di `src/app/Modules/AIGateway/Services/ProjectFileTools.php`.
- Chat menawarkan `read_project_file`, `search_project_files`, `list_project_directory`, dan `apply_project_edit`. Operasi baca memakai batasan path/file dari `ProjectContextService`.
- `apply_project_edit` saat ini hanya mengembalikan usulan (path, konten, hash) dan status `approval_required`; tool tidak menulis file otomatis. Alur UI untuk meninjau/menerapkan usulan AI belum dihubungkan.
- Belum ada test otomatis tool calling. Pemeriksaan PHP lint untuk file gateway yang diubah dan `git diff --check` pernah lolos.

### Integrasi Mistral
- `config/ai.php` mendefinisikan Mistral dengan `driver=openai_compatible`, endpoint `https://api.mistral.ai/openai/v1`, `MISTRAL_API_KEY`, dan default model `mistral-small-latest`.
- `AIProviderAndModelSeeder` kini memakai struktur yang benar (menghapus baris Mistral lama yang bukan format seeder) dan mendaftarkan Small (`$0.15/$0.60` per sejuta token) serta Large (`$0.70/$2.10` per sejuta token), keduanya berbayar. Harga mengikuti [dokumentasi pricing Mistral](https://docs.mistral.ai/inference/pricing).
- Seeder dijalankan ke database aktif; model `mistral-small-latest` dan `mistral-large-latest` terdaftar. Cache config dibersihkan dan container `app` serta `worker` direstart. Pemeriksaan runtime menunjukkan MISTRAL_API_KEY tersedia (nilainya tidak dicatat di dokumentasi).
- Pada percobaan chat 2026-12-22, router benar-benar mencoba Mistral lalu fallback ke Groq: `mistral-small-latest` gagal HTTP 402 `billing_no_api_budget_configured` (API Mistral perlu subscription/budget), `mistral-large-latest` gagal HTTP 403 `tier_not_allowed`, dan Groq berhasil. Jadi kendala saat itu ada pada akses/billing/tier akun Mistral, bukan `AI_DEFAULT_PROVIDER`.
- Untuk menghindari biaya API Mistral, stack kini menambahkan Ollama lokal (`ollama` service pada `docker-compose.yml`) dan model open-weight Ministral 3 3B (`ministral-3:3b`). Default lokal ada di `src/.env` (`AI_DEFAULT_PROVIDER=mistral_local`); fallback dimulai dari provider lokal. URL internal Docker adalah `http://ollama:11434/v1`; file `.env.example` berisi konfigurasi yang sama. Mistral Small/Large cloud dinonaktifkan pada seeder, sedangkan model lokal aktif dan ditandai gratis.
- Model Ollama berhasil diunduh ke volume persisten `ollama_data` (sekitar 3 GB), dan dispatch router ke `mistral_local` berhasil. Model berjalan pada resource mesin lokal; pengujian pertama di CPU memerlukan sekitar 40 detik untuk warm-up. API hosted Mistral Free tidak menyediakan kuota pemanggilan API, sehingga jalur lokal ini menghindari tagihan per token Mistral. Lihat [Ministral 3 3B](https://docs.mistral.ai/models/ministral-3-3b-25-12) dan [Ollama model registry](https://registry.ollama.com/library/ministral-3%3A3b).
- Cara menjalankan setelah Docker tersedia: `docker compose up -d ollama`, lalu `docker compose exec ollama ollama pull ministral-3:3b` (pull hanya perlu jika volume belum memiliki model). Pilih `Ministral 3 3B (Lokal)` di `/chat` atau gunakan Otomatis; metadata jawaban semestinya menunjukkan provider `mistral_local` dan model `ministral-3:3b`. Jika lokal gagal, router masih boleh mencoba provider fallback lain, yang biaya/kuotanya mengikuti akun provider tersebut.
- Pemeriksaan ulang Docker pada sesi dokumentasi ini terhalang karena Docker Desktop API menolak koneksi pipe (`dockerDesktopLinuxEngine`); catatan bahwa pull dan dispatch sukses berasal dari verifikasi runtime sebelumnya di sesi yang sama.
- Chat test berikutnya mendapat HTTP 504. Log Nginx menunjukkan `upstream timed out` setelah 180 detik pada `POST /api/conversations/10/messages`, sedangkan provider Ministral lokal dapat berjalan sampai 300 detik. Batas `fastcgi_read_timeout` di `docker/nginx/default.conf` dinaikkan ke 360 detik dan container web dibuat ulang; `nginx -t` sukses. Retest chat dari browser masih perlu dilakukan.
- Log Ollama untuk uji sebelumnya menunjukkan prompt 2.516 token, prefill sekitar 78 detik, lalu generasi di CPU sekitar 3,3 token/detik; request lokal berakhir 500 sesudah timeout lima menit. Metadata `Groq · ... · 2,3 dtk` hanya mengukur panggilan Groq setelah fallback, bukan total waktu dari submit sampai jawaban. Batas 384 token sempat diterapkan untuk mempercepat chat, tetapi terlalu pendek untuk jawaban lengkap.
- Setelah pengguna meminta Groq menjadi default, `.env` aktif dan `.env.example` menetapkan `AI_DEFAULT_PROVIDER=groq`, `GROQ_MODEL=qwen/qwen3.8-27b`, dan fallback order berakhir dengan `mistral_local`. Seeder aktif dijalankan ulang ke DB. `ModelRouter` memberi penalti urutan besar pada `mistral_local` agar tetap kandidat terakhir dalam urutan DB, sebab fallback order env hanya digunakan jika tabel model kosong. Batas keluaran 2048 token sempat diterapkan, namun pengguna melaporkan jawaban masih terasa terpotong.
- Batas token buatan aplikasi dihapus dari pemanggilan ChatService dan `AI_CHAT_MAX_TOKENS` dihapus dari konfigurasi/env. Request chat sekarang tidak mengirim `max_tokens`, sehingga provider memakai batas/default masing-masing. Cache config dibersihkan dan `php -l` untuk ChatService serta config AI lolos.
- Pengguna menemukan jawaban 110 tersimpan hanya 126 karakter dan berakhir persis di `Karena latar belakangmu kuat`, bukan sekadar terpotong tampilan. Metadata menunjukkan provider `gemini-3.5-flash-lite`, latency 3,75 detik, total token aktual 2272 (output estimasi 32 token). `ModelRouter` kini mengulang maksimal dua kali untuk meneruskan jawaban bila provider melaporkan `MAX_TOKENS`/`LENGTH` atau konten berakhir di tengah teks tanpa tanda akhir; instruksi sistem meminta jawaban diselesaikan utuh. Sintaks `ModelRouter.php` dan `config/chat.php` lolos lint, cache config dibersihkan. Retest chat browser masih diperlukan.
- Atas permintaan pengguna, timeout Ministral lokal dinaikkan menjadi 900 detik (15 menit). Batas Nginx FastCGI dan `set_time_limit` untuk endpoint kirim/edit chat dinaikkan ke 1200 detik agar request lokal tidak diputus lebih awal, termasuk waktu fallback sebelumnya. Nilai provider 900 detik telah diverifikasi runtime dan `nginx -t` berhasil; container web sudah dibuat ulang.

### Perbaikan runtime dan database
- Container app sebelumnya gagal menulis `storage/logs/laravel.log` karena mode file `0644`; mode file aktif diubah menjadi `0666` agar proses PHP-FPM `www-data` dapat menulis. Perubahan ini dilakukan pada bind mount yang aktif, belum dibuat permanen lewat bootstrap/entrypoint, sehingga perlu dipastikan setelah container atau host restart.
- Migrasi `2026_12_22_100000_add_include_personal_to_conversations` awalnya Pending, lalu diterapkan ke database aktif. Kolom `include_personal` kini berstatus migrasi Ran.
- OpenCode mengembalikan HTTP 400 `Model is unavailable` pada satu percobaan. Ini menunjukkan model upstream tidak tersedia saat itu; gunakan Otomatis atau provider/model lain untuk percobaan berikutnya.

### Renderer Markdown chat
- `src/resources/views/chat/index.blade.php`: parser blok kode sekarang mengenali fence pada awal baris, mencocokkan panjang fence penutup, dan mempertahankan fence yang tidak tertutup sampai akhir pesan. Backtick di tengah baris tidak lagi memecah blok kode.
- Blok kode memakai wrapping supaya baris panjang terlihat, dan ruang atas ditambah supaya tombol Salin tidak menimpa isi kode. `git diff --check` lolos setelah perubahan ini; verifikasi visual browser belum dilakukan.
- Kode yang model keluarkan satu baris tetap bisa tampak satu baris secara sumber; CSS kini membungkus teks panjang secara visual. Untuk menguji baris baru, gunakan prompt dengan fence Markdown dan isi kode pada beberapa baris terpisah.

### Langkah lanjutan yang disarankan
1. Reload `/chat` dengan hard refresh dan verifikasi blok kode panjang, tombol Salin, serta input jawaban multi-baris di browser.
2. Tambahkan test untuk parser Markdown: fence tiga/empat backtick, backtick literal di dalam kode/teks, fence tidak tertutup, dan escaping HTML.
3. Tambahkan test provider/router untuk tool call bertingkat, tool tidak dikenal/argumen invalid, batas 6 putaran, serta provider yang `supportsTools() === false`.
4. Selesaikan alur persetujuan `apply_project_edit`: tampilkan usulan dari AI dan terapkan hanya lewat endpoint existing yang memeriksa `expected_sha256` setelah pengguna menyetujui.
5. Buat izin log permanen untuk Docker Desktop/Windows, lalu restart container dan pastikan PHP-FPM tetap dapat menulis log; hindari mengandalkan `chmod` manual saja.
6. Coba ulang provider OpenCode setelah memilih model upstream yang aktif; jangan gunakan OpenCode untuk menguji tool calling sampai dukungannya tersedia.

## 7. Konteks Proyek di Chat (2026-12-22)
- Sidebar `/chat` sekarang memuat pemilih proyek untuk chat baru dan tombol buat proyek sederhana (nama + tujuan). Percakapan baru disimpan dengan `project_id`; percakapan lama tetap membawa proyek yang sudah terhubung.
- Proyek terpilih bisa diedit (nama/tujuan) atau dihapus dari kontrol sidebar. Menghapus proyek membiarkan percakapan tetap tersimpan; foreign key mengosongkan `project_id` pada percakapan terkait.
- Sidebar chat dikelompokkan menjadi bagian Proyek (masing-masing proyek dan chat di dalamnya) serta bagian Chat umum. Tiap chat memiliki aksi rename dan share; share membuat tautan token acak baca-saja, dan pemilik dapat mencabut tautannya.
- Pesan user di thread dapat diedit lalu dikirim ulang. Endpoint edit mengganti pesan tersebut, menghapus semua pesan setelahnya (dengan konfirmasi di UI), lalu meminta jawaban baru. Jika provider gagal, teks edit tetap di kotak input dan pesan user yang diedit dipertahankan untuk dicoba lagi.
- Migrasi `2026_12_22_120000_add_share_token_to_conversations` sudah diterapkan ke database aktif. Halaman `/shared/{token}` bersifat publik hanya jika token valid; isi ditampilkan sebagai teks escaped/read-only.
- Header dan daftar percakapan menampilkan nama proyek. Endpoint konteks menerima `project_id` untuk preview memori proyek sebelum percakapan dibuat. `PATCH /api/conversations/{id}` juga menerima `project_id` untuk pengaitan eksplisit lewat API.
- `ChatService::buildContext()` menambahkan nama/tujuan/status/tanggal target dan maksimal 12 tugas terbaru proyek. Ia juga membawa maksimal 16 pesan terbaru dari paling banyak 5 percakapan lain dalam proyek (dibatasi anggaran 1400 token), dengan label sebagai konteks historis yang tidak tepercaya.
- Ini membuat chat baru dalam proyek melanjutkan konteks kerja terdahulu; konteks tetap berasal dari data proyek, memori proyek yang ada, dan pesan percakapan historis. Belum ada ringkasan proyek yang dikurasi/diedit terpisah seperti project instructions.
- PHP lint untuk `ChatController.php` dan `ChatService.php` serta `git diff --check` lolos. Verifikasi browser dan test otomatis belum dilakukan.
- Query kesinambungan riwayat proyek memakai `pluck()` ID percakapan lalu `whereIn` daftar ID; jangan gunakan subquery `IN` yang mengandung `LIMIT`, karena versi MariaDB aktif menolaknya.
- Lanjutan: verifikasi create/select project dan kesinambungan lintas chat di browser; uji batas token serta proyek tanpa riwayat; pertimbangkan UI instruksi proyek/ringkasan tetap dan grouping/filter chat per proyek.

## 8. Panduan Menambah Provider atau Model
Rujukan lengkap dan aturan teknis ada di `src/AGENTS.md` → **Menambah provider / model AI**. Ringkasan operasional:
1. Tentukan apakah yang ditambah hanya model baru pada provider yang sudah ada atau provider/API baru. `.env` bukan daftar pilihan model; dropdown `/chat` membaca `ai_providers` dan `ai_models` dari database.
2. Verifikasi ID model dan format/base URL di dokumentasi resmi provider. Tambah default/secret ke `.env` lokal dan nama variabel kosong ke `src/.env.example`; jangan commit rahasia.
3. Untuk model di provider lama, tambah blok model di `AIProviderAndModelSeeder.php`. Untuk provider OpenAI-compatible, tambahkan config `driver=openai_compatible` dan baris provider+models seeder; tidak perlu class adapter baru. Untuk API khusus, implement `AIProviderInterface` di `Modules/AIGateway/Providers` dan daftarkan di `ModelRouter::makeProvider()`.
4. Isi `model_key`, capability tier, biaya per 1 juta token yang sudah diverifikasi, `is_free`, dan `is_active`; nama provider di seeder harus sama persis dengan key di `config/ai.php`.
5. Aktivasi dari root: `docker compose exec app php artisan config:clear`; `docker compose exec app php artisan db:seed --class=AIProviderAndModelSeeder --force`; `docker compose restart app worker`.
6. Verifikasi model muncul di dropdown `/chat` atau `GET /api/chat/models`. Endpoint hanya menampilkan provider/model aktif yang API key-nya tersedia. Uji call dengan model pilihan; mode Otomatis juga dipengaruhi `AI_DEFAULT_PROVIDER`, tier/prioritas, dan budget.

## 9. Pengaturan AI (`/ai-settings`) — Tahap 1–6 (2026-12-28)

Status: Tahap 1–6 selesai dan terverifikasi. API key AI di `.env` sudah dikosongkan setelah backup `APP_KEY` + database (backup di luar repo); key aktif hanya tersimpan terenkripsi di database.

### Tahap 1 — Database, Model, Impor `.env`
- Migrasi `2026_12_28_100000_create_ai_provider_keys` (Ran):
  - `ai_providers`: `driver` (string 30, default `openai_compatible`; nilai `openai_compatible` / `gemini`) dan `timeout` (unsigned int, default `30`).
  - Tabel `ai_provider_keys`: `provider_id` (FK cascade), `label`, `api_key` (TEXT, ciphertext), `priority` (default `1`), `is_active` (default `true`), `cooldown_until`, `last_test_status`, `last_test_at`, `last_error`, timestamps, index `(provider_id, is_active, priority)`.
- Model Eloquent di `App\Modules\AIGateway\Models`: `AIProvider`, `AIProviderKey` (cast `encrypted`, `api_key` hidden, accessor `masked_key` → `••••abcd`, scope `available()`, helper `isInCooldown()`), `AIModel`.
- Command `php artisan ai:import-env-keys [--dry-run]`: impor key dari `.env` via `config/ai.php` ke DB (terenkripsi), idempoten, tidak pernah mencetak key asli, menyelaraskan `driver`, `base_url`, `timeout` provider. Hasil: 8 key diimpor; run ulang 0 diimpor. Key `mistral_local` memakai placeholder `ollama` dari config.
- `AIProviderAndModelSeeder` mengisi `driver`/`timeout` dari config untuk instalasi baru.
- Verifikasi: semua `api_key` di DB ciphertext, didekripsi cocok dengan `.env`, JSON hanya memuat `masked_key`.

### Tahap 2 — ModelRouter & fallback `.env`
- `ModelRouter::resolveApiKey()`: pilih key dari `ai_provider_keys` (`is_active = true`, tidak cooldown, urut `priority` lalu `id`). Fallback ke `config/ai.php`/`.env` hanya jika provider belum punya baris key sama sekali; jika baris key ada tapi semuanya nonaktif/cooldown, tidak fallback ke `.env`.
- `ModelRouter::providerConfig()`: `driver`, `base_url`, `timeout`, dan `model_key` dari DB menang; kolom kosong jatuh ke `config/ai.php`.
- `resolve()` hanya memakai daftar fallback config jika tabel `ai_providers`/`ai_models` belum berisi data; jika sudah terisi, `is_active` dan aturan anggaran DB dihormati.
- `makeProvider($name, $config)`: driver `gemini` → `GeminiProvider`; `openai_compatible` → `OpenAICompatibleProvider`; adapter khusus (`openrouter`, `openai`, `opencode`) tetap dipakai berdasarkan nama provider.
- `ChatController::models()` memakai `ModelRouter::hasUsableKey()` sehingga dropdown `/chat` membaca ketersediaan key dari DB.
- Verifikasi: `resolveApiKey` cocok dengan key DB terdekripsi; fallback `.env` jalan saat provider belum punya baris key; urutan priority/cooldown/nonaktif benar; `providerConfig` memakai nilai DB; 9 kandidat `resolve()` membawa kolom provider. Test suite: 4 passed (6 assertions). `worker` sudah di-restart.

### Tahap 3 — UI CRUD `/ai-settings`
- `AISettingsController` + 6 FormRequest (`Store/Update` untuk provider, model, key) + view `resources/views/ai/settings.blade.php` + route web `/ai-settings` dan endpoint `/api/ai-settings` di grup `pcos`.
- CRUD provider/model/key, normalisasi nama provider lowercase, validasi unik, key hanya `masked_key`, update key dengan `api_key` kosong mempertahankan key lama, placeholder `••••abcd` ditolak, hapus provider cascade model/key. Tautan **Pengaturan AI** ditambahkan di navigasi Chat, Tugas, Memori, Dashboard AI.

### Tahap 4 — Endpoint tes koneksi & diagnosa error
- `ConnectionTester` + `TestAIProviderKeyRequest`; endpoint `POST /api/ai-settings/keys/{key}/test` (opsional `model_id`, default model aktif pertama).
- Request minimal per driver: `openai_compatible` → `POST {base_url}/chat/completions` (`Bearer`, `max_tokens=1`); `gemini` → `POST {base_url}/models/{model}:generateContent` (`x-goog-api-key`, `maxOutputTokens=1`). Timeout mengikuti `provider.timeout`.
- Status tersimpan di `last_test_status`: `ok`, `invalid_key` (401/403), `not_found` (404), `rate_limited` (429), `bad_request` (400/422), `server_error` (5xx), `timeout`, `connection_error`, `invalid_response`, `config_error`, `http_error`; `last_test_at` diperbarui, `last_error` berisi pesan tersanitasi (maks. 500 karakter) atau `null` saat `ok`.
- Redaksi: key asli/URL-encoded → `••••abcd`; pola `Bearer`, `?key=`, `x-goog-api-key`, token umum → `[REDACTED]`.
- UI `/ai-settings`: tombol **Tes** per key, tampilan status berwarna + pesan + HTTP status/latency/model. Tahap 4 belum mengubah `cooldown_until` atau merotasi key saat 429.

### Tahap 5 — Rotasi key otomatis saat HTTP 429
- `ProviderHttpException` (baru) membawa `status` HTTP dan `retryAfterSeconds` dari header `Retry-After`; kelima adapter provider melempar exception ini saat respons gagal, dengan format pesan error yang sama.
- `ModelRouter::resolveApiKeyWithRecord()` memilih baris key DB aktif/non-cooldown urut `priority` lalu `id` (scope `available()`), atau fallback `.env` jika provider belum punya baris key sama sekali. `resolveApiKey()` publik tetap dipertahankan.
- Saat `ModelRouter::dispatch()` mendapat HTTP 429 dari key DB: catat kegagalan di `ai_usage_logs`, set `cooldown_until = now() + max(AI_KEY_COOLDOWN_SECONDS, Retry-After)` (default 60 detik via `config/ai.php`), lalu coba key berikutnya pada provider yang sama sebelum fallback ke kandidat provider lain. Jika semua key 429, exception 429 terakhir dilempar.
- Error non-429 (401/403, 404, 400, 5xx, timeout) tidak mengubah cooldown dan tidak mencoba key lain pada provider yang sama. `last_test_*` tidak ditimpa oleh 429 runtime; endpoint tes manual Tahap 4 tetap diagnostik.
- Fallback `.env` tidak punya baris key sehingga tidak bisa di-cooldown; provider yang punya baris key tapi semuanya nonaktif/cooldown tetap tidak fallback ke `.env`. Key otomatis tersedia lagi setelah `cooldown_until` lewat (tanpa cron).

### Tahap 6 — PHPUnit Test
- File test: `tests/Support/CreatesAIGatewayFixtures.php` (fixture provider/model/key + fake HTTP), `tests/Feature/AIProviderKeyTest.php`, `tests/Feature/ModelRouterRotationTest.php`, `tests/Feature/AISettingsApiTest.php`, `tests/Unit/ProviderHttpExceptionTest.php`.
- Cakupan enkripsi/impor: ciphertext di DB vs plaintext, `masked_key` `••••abcd`, `api_key` tidak masuk JSON, `ai:import-env-keys --dry-run` tidak menulis, impor idempoten, key tersimpan terenkripsi.
- Cakupan rotasi 429: urutan rotasi key dan cooldown `Retry-After`/default/override config, fallback ke provider lain saat semua key 429, melempar 429 terakhir bila tanpa cadangan, dispatch berikutnya melewati provider yang semua key-nya cooldown, model pinned hanya rotasi dalam provider sama tanpa fallback lintas provider, error non-429 (401/500) tidak merotasi/mengubah cooldown, cooldown kedaluwarsa tersedia lagi, fallback `.env` saat provider belum punya baris key dan tetap diblokir jika baris key nonaktif/cooldown, 429 pada key `.env` lanjut ke provider berikutnya.
- Cakupan API & tes koneksi: `/api/ai-settings` menolak tanpa kredensial (401), CRUD via Basic Auth, masking key, update key kosong mempertahankan key lama, hapus provider cascade, validasi key tersamar ditolak; tes koneksi OpenAI-compatible & Gemini sukses (URL, header, payload minimal, status tersimpan), matriks error HTTP (`invalid_key`, `not_found`, `rate_limited`, `bad_request`, `server_error`, `http_error`, `invalid_response`), `timeout`/`connection_error`, `config_error` (base URL kosong, driver tidak didukung, key tidak bisa didekripsi), redaksi key asli/URL-encoded/Bearer/query `key=`/token umum + batas 500 karakter, 429 manual tidak mengubah `cooldown_until`, validasi model aktif/`model_id` milik provider lain.
- Lingkungan: SQLite `:memory:` dari `phpunit.xml`, `RefreshDatabase`, `Http::fake()` per kasus tanpa request nyata, `Carbon::setTestNow()` untuk menguji cooldown.
- Verifikasi: `docker compose exec app php artisan test --no-ansi` → **56 passed (498 assertions)**; `./vendor/bin/pint` pada file test baru bersih; `git diff --check` bersih.

### Lanjutan
- Tahap 1–6 selesai. API key AI di `.env` sudah dikosongkan setelah backup `APP_KEY` + database; mengisi ulang variabel tersebut akan mengaktifkan fallback `.env` kembali.
- **Keamanan:** enkripsi bergantung pada `APP_KEY`; cadangkan `APP_KEY` dan database sebelum menghapus key dari `.env`. Jika `APP_KEY` berubah/hilang, key terenkripsi tidak bisa didekripsi.
