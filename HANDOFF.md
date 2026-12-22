# HANDOFF — Personal Capability OS (MVP)

## 1. Tujuan Proyek
Membangun MVP **Personal Capability OS** berbasis Laravel yang berjalan dalam stack container terisolasi di Windows (Docker Desktop) dan siap dipindahkan langsung ke server **Proxmox / Linux**.

## 2. Arsitektur & Stack Teknologi
- **Framework**: Laravel v13.47.0 (di dalam folder `src/`)
- **PHP Runtime**: PHP 8.4.28 (`pdo_mysql`, `intl`), container `pcos_app`
- **Web Server**: Nginx Alpine (`http://127.0.0.1:8088` -> `pcos_web:80` -> `app:9000`, root `/var/www/html/public`)
- **Database**: MariaDB 11.4.4 (`127.0.0.1:3307` -> `pcos_db:3306`, db `pcos`, user `pcos`)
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
