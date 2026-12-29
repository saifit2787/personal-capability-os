# PCOS Browser Bridge

Bridge HTTP lokal di host Windows untuk mengendalikan Chrome/Edge desktop dari tool PCOS
(`browser_open`, `browser_snapshot`, `browser_click`, `browser_fill`).

## Menjalankan

```powershell
cd browser-bridge
npm install
$env:BROWSER_BRIDGE_TOKEN = 'token-rahasia'
node server.js
```

Token juga dibaca dari file password di luar repo melalui `pcos-browser.ps1`
(`%USERPROFILE%\.config\opencode\pcos-browser.password`). Jangan commit token.

## Environment

| Variabel | Default | Fungsi |
|---|---|---|
| `BROWSER_BRIDGE_TOKEN` | wajib | Bearer token untuk semua endpoint kecuali `/health` |
| `BROWSER_BRIDGE_HOST` | `127.0.0.1` | Alamat listen |
| `BROWSER_BRIDGE_PORT` | `4097` | Port listen |
| `BROWSER_BRIDGE_HEADLESS` | `0` | `1` = tanpa jendela Chrome |
| `BROWSER_BRIDGE_CHROME` | deteksi otomatis | Path Chrome/Edge |
| `BROWSER_BRIDGE_MAX_SNAPSHOT_CHARS` | `4000` | Batas panjang snapshot (hemat token) |
| `BROWSER_BRIDGE_ACTION_TIMEOUT_MS` | `15000` | Timeout aksi Playwright |
| `BROWSER_BRIDGE_NAV_TIMEOUT_MS` | `30000` | Timeout navigasi |

## Endpoint

- `GET /health` → `{ "ok": true }`
- `POST /open` `{ "url": "https://..." }` → snapshot halaman
- `POST /snapshot` `{}` → snapshot halaman saat ini
- `POST /click` `{ "ref": "e3" }` atau `{ "selector": "..." }` / `{ "text": "..." }` → snapshot baru
- `POST /fill` `{ "ref": "e2", "value": "..." }` → konfirmasi isian
- `POST /close` `{}` → tutup browser

Semua endpoint kecuali `/health` memerlukan header `Authorization: Bearer <token>`.
