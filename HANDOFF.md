# HANDOFF — Personal Capability OS (MVP)

## 1. Tujuan Proyek
Membangun MVP **Personal Capability OS** berbasis Laravel yang berjalan dalam stack container terisolasi di Windows (Docker Desktop) dan siap dipindahkan langsung ke server **Proxmox / Linux**.

## 2. Arsitektur & Stack Teknologi
- **Framework**: Laravel v13.47.0 (di dalam folder `src/`)
- **PHP Runtime**: PHP 8.3.37 (`php:8.3-fpm-alpine` + `pdo_mysql`, container `pcos_app`)
- **Web Server**: Nginx Alpine (`http://127.0.0.1:8088` -> `pcos_web:80` -> `app:9000`, root `/var/www/html/public`)
- **Database**: MariaDB 11.4.4 (`127.0.0.1:3307` -> `pcos_db:3306`, db `pcos`, user `pcos`)
- **Cache, Session & Queue**: Redis 7 Alpine (`127.0.0.1:6380` -> `pcos_redis:6379`, client `predis/predis`)

## 3. Keputusan Teknis Penting
- `platform.php` dikunci ke `8.3.37` di `src/composer.json` agar dependency Composer sinkron dengan container PHP 8.3.
- Redis memakai `predis/predis` (`REDIS_CLIENT=predis`) untuk build image ringan tanpa compile C di WSL2.
- Port host Nginx diarahkan ke `127.0.0.1:8088:80` untuk menghindari bentrok port `8080` dan bug IPv6 `localhost` di WSL2.
- Permission folder `storage/` dan `bootstrap/cache/` sudah dibuka (`777`) dan `APP_KEY` sudah digenerate.

## 4. Status Milestone & Hasil Pengujian
### Milestone 1 — Application Foundation [DONE]
- `php artisan --version` -> Laravel Framework 13.47.0 (OK)
- `php artisan migrate --force` -> Berhasil ke MariaDB `pcos` (OK)
- `Redis::ping()` -> `PONG` (OK)
- Browser `http://127.0.0.1:8088` -> HTTP 200 OK (halaman awal Laravel v13.47.0 tampil)

## 5. Pekerjaan Berikutnya (Milestone 2)
1. Buat endpoint `/api/health` (cek status Laravel, MariaDB, dan Redis).
2. Buat skema database & service **AI Gateway**.
3. Buat skema database & service **Resource Manager**.
