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
