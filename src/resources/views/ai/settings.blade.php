<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Pengaturan AI — Personal Capability OS</title>
    <style>
        :root {
            --bg: #ffffff;
            --surface: #f6f7fb;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e6ee;
            --input-bg: #ffffff;
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --ring: rgba(79, 70, 229, .25);
            --danger: #b91c1c;
            --danger-bg: #fef2f2;
            --danger-border: #fecaca;
            --hover: rgba(100, 116, 139, .12);
            --warn-bg: #fffbeb;
            --warn-border: #fde68a;
            --warn-text: #92400e;
            --ok: #15803d;
            --ok-bg: #f0fdf4;
            --ok-border: #bbf7d0;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0b0f1a;
                --surface: #0f1524;
                --text: #e6e9f2;
                --muted: #94a3b8;
                --border: #252e42;
                --input-bg: #111827;
                --primary: #6366f1;
                --primary-hover: #7c7ff5;
                --ring: rgba(129, 140, 248, .35);
                --danger: #fca5a5;
                --danger-bg: #2a1215;
                --danger-border: #5b1d22;
                --hover: rgba(148, 163, 184, .12);
                --warn-bg: #2a2110;
                --warn-border: #5b4a1d;
                --warn-text: #fcd34d;
                --ok: #4ade80;
                --ok-bg: #10261a;
                --ok-border: #1f5a36;
            }
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg); color: var(--text); line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        button, select, textarea, input { font: inherit; color: inherit; }

        .bar {
            display: flex; align-items: center; gap: 16px; padding: 0 24px; height: 56px;
            border-bottom: 1px solid var(--border); background: var(--surface);
        }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 15px; }
        .logo-mark {
            width: 28px; height: 28px; border-radius: 8px; flex: none;
            background: linear-gradient(135deg, #6366f1, #22d3ee); display: grid; place-items: center;
        }
        .logo-mark svg { width: 16px; height: 16px; }
        .nav { display: flex; gap: 4px; margin-left: 12px; flex: 1; flex-wrap: wrap; }
        .nav a, .bar form button {
            color: var(--muted); text-decoration: none; font-size: 14px; padding: 6px 12px;
            border-radius: 8px; border: none; background: none; cursor: pointer;
        }
        .nav a:hover, .bar form button:hover { background: var(--hover); color: var(--text); }
        .nav a.on { color: var(--text); font-weight: 600; background: var(--hover); }
        .bar form { margin: 0; }

        .wrap { max-width: 1100px; margin: 0 auto; padding: 28px 20px 60px; }
        .head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 8px; }
        h1 { font-size: 26px; font-weight: 650; letter-spacing: -.02em; }
        .sub { color: var(--muted); font-size: 15px; margin-bottom: 18px; max-width: 700px; }

        .btn {
            height: 38px; padding: 0 16px; border-radius: 10px; border: 1px solid var(--border);
            background: var(--bg); cursor: pointer; font-size: 14px; font-weight: 500; white-space: nowrap;
        }
        .btn:hover { background: var(--hover); }
        .btn.primary { background: var(--primary); border-color: var(--primary); color: #fff; font-weight: 600; }
        .btn.primary:hover { background: var(--primary-hover); }
        .btn:disabled { opacity: .55; cursor: progress; }
        .btn.sm { height: 30px; padding: 0 12px; font-size: 13px; border-radius: 8px; }
        .btn.danger:hover { color: var(--danger); border-color: var(--danger-border); }

        .info {
            border: 1px solid var(--warn-border); background: var(--warn-bg); color: var(--warn-text);
            border-radius: 10px; padding: 10px 14px; font-size: 13.5px; margin-bottom: 18px;
        }
        .error {
            border: 1px solid var(--danger-border); background: var(--danger-bg); color: var(--danger);
            border-radius: 10px; padding: 10px 14px; font-size: 14px; margin-bottom: 14px;
        }
        .error[hidden] { display: none; }

        .provider {
            border: 1px solid var(--border); border-radius: 14px; padding: 18px;
            margin-bottom: 18px; background: var(--bg);
        }
        .provider-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; margin-bottom: 14px; }
        .provider-id { min-width: 0; }
        .pname { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-weight: 650; font-size: 18px; }
        .pmeta { color: var(--muted); font-size: 13px; margin-top: 4px; word-break: break-word; }
        .actions { display: flex; gap: 6px; flex-wrap: wrap; }

        .section-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 18px 0 8px; }
        .section-head h3 { font-size: 15px; font-weight: 600; }
        .count { color: var(--muted); font-weight: 400; }

        .badge {
            font-size: 12px; font-weight: 600; padding: 2px 9px; border-radius: 999px;
            border: 1px solid var(--border); color: var(--muted); white-space: nowrap;
        }
        .badge.driver { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 500; }
        .badge.on { color: var(--ok); border-color: var(--ok-border); background: var(--ok-bg); }
        .badge.off { color: var(--muted); }
        .badge.warn { color: var(--warn-text); border-color: var(--warn-border); background: var(--warn-bg); }
        .badge.free { color: var(--ok); border-color: var(--ok-border); background: var(--ok-bg); }
        .badge.ok { color: var(--ok); border-color: var(--ok-border); background: var(--ok-bg); }
        .badge.fail { color: var(--danger); border-color: var(--danger-border); background: var(--danger-bg); }
        .badge.paid { color: #b45309; border-color: var(--warn-border); background: var(--warn-bg); }
        .badge.tier { color: var(--primary); border-color: rgba(99, 102, 241, .35); }

        .test-result {
            margin-top: 5px; padding: 5px 8px; border-radius: 8px; border: 1px solid var(--border);
            font-size: 12.5px; max-width: 430px; word-break: break-word;
        }
        .test-result.ok { color: var(--ok); border-color: var(--ok-border); background: var(--ok-bg); }
        .test-result.warn { color: var(--warn-text); border-color: var(--warn-border); background: var(--warn-bg); }
        .test-result.fail { color: var(--danger); border-color: var(--danger-border); background: var(--danger-bg); }
        .test-meta { margin-top: 2px; font-size: 11.5px; opacity: .85; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 9px 8px; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { color: var(--muted); font-size: 12.5px; font-weight: 600; white-space: nowrap; }
        tr:last-child td { border-bottom: none; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 13px; word-break: break-all; }
        .mask { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: .03em; }
        .muted { color: var(--muted); }
        .small { font-size: 12.5px; margin-top: 3px; }
        .actions-cell { white-space: nowrap; }
        .actions-cell .btn { margin-right: 4px; }

        .card {
            border: 1px solid var(--border); border-radius: 12px; padding: 16px;
            margin-bottom: 18px; background: var(--surface);
        }
        .form-title { font-weight: 600; margin-bottom: 12px; font-size: 15px; }
        .grid { display: grid; gap: 12px; margin-bottom: 12px; }
        .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .span-2 { grid-column: span 2; }
        @media (max-width: 760px) {
            .grid-3 { grid-template-columns: 1fr; }
            .span-2 { grid-column: auto; }
        }
        label { display: block; font-size: 12.5px; color: var(--muted); margin-bottom: 4px; }
        input[type="text"], input[type="number"], input[type="password"], select {
            width: 100%; height: 38px; border: 1px solid var(--border); border-radius: 8px;
            background: var(--input-bg); padding: 0 10px; font-size: 14px;
        }
        input:focus, select:focus {
            outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px var(--ring);
        }
        .check { display: flex; align-items: center; gap: 8px; font-size: 14px; color: var(--text); margin: 4px 0 10px; }
        .check input { width: 16px; height: 16px; accent-color: var(--primary); }
        .hint { color: var(--muted); font-size: 12.5px; margin: -2px 0 10px; }
        .row { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-top: 10px; }

        .empty { text-align: center; padding: 40px 10px; color: var(--muted); }
        .empty h3 { color: var(--text); font-size: 18px; margin-bottom: 6px; }

        @media (max-width: 640px) {
            .bar { padding: 0 12px; gap: 8px; }
            .brand span:last-child { display: none; }
            .head, .provider-head { flex-direction: column; }
        }
    </style>
</head>
<body>
<header class="bar">
    <div class="brand">
        <span class="logo-mark"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><path d="M6 18v-5M12 18V9M18 18V5"/></svg></span>
        <span>Personal Capability OS</span>
    </div>
    <nav class="nav">
        <a href="/chat">Chat</a>
        <a href="/tasks">Tugas</a>
        <a href="/memory">Memori</a>
        <a href="/ai-dashboard">Dashboard AI</a>
        <a href="/ai-settings" class="on">Pengaturan AI</a>
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Keluar</button>
    </form>
</header>

<main class="wrap">
    <div class="head">
        <div>
            <h1>Pengaturan AI</h1>
            <p class="sub">Kelola provider, daftar model, dan API key untuk router AI. Perubahan langsung dibaca oleh <b>ModelRouter</b>.</p>
        </div>
        <button type="button" class="btn primary" id="add-provider-btn" data-act="add-provider">+ Tambah provider</button>
    </div>

    <div class="info">
        API key disimpan terenkripsi menggunakan <b>APP_KEY</b> dan tidak pernah dikirim balik ke browser — hanya ditampilkan sebagai
        <span class="mask">••••abcd</span>. Jika provider belum punya baris key di database, router masih memakai API key dari
        <code>.env</code> sebagai fallback sementara. Tombol <b>Tes</b> mengirim request minimal (maks. 1 token) ke provider dan
        menyimpan status di baris key. Saat 429, 401, atau 403, router pindah ke key berikutnya dan mengistirahatkan key tersebut.
    </div>

    <div class="error" id="error" hidden></div>

    <div id="provider-form-slot"></div>
    <div id="list"><div class="empty">Memuat pengaturan...</div></div>
</main>

<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };

    var DRIVERS = [
        { k: 'openai_compatible', l: 'openai_compatible (Chat Completions)' },
        { k: 'gemini', l: 'gemini (Google Gemini)' }
    ];
    var TIERS = [
        { k: 'lightweight', l: 'lightweight' },
        { k: 'standard', l: 'standard' },
        { k: 'coding', l: 'coding' },
        { k: 'reasoning', l: 'reasoning' }
    ];

    var TEST_LABELS = {
        ok: 'OK',
        invalid_key: 'Key ditolak',
        not_found: 'Endpoint/model tidak ditemukan',
        rate_limited: 'Rate limit (429)',
        bad_request: 'Permintaan ditolak (400)',
        server_error: 'Error server (5xx)',
        timeout: 'Timeout',
        connection_error: 'Gagal terhubung',
        invalid_response: 'Respons tidak valid',
        config_error: 'Konfigurasi error',
        http_error: 'Error HTTP'
    };

    // Langkah perbaikan per status tes (lihat ConnectionTester).
    var TEST_FIXES = {
        invalid_key: 'Buat key baru di dashboard provider, tempel lewat Ubah, lalu cek izin atau saldo akun.',
        not_found: 'Cocokkan Base URL (umumnya diakhiri /v1) dan model key dengan dokumentasi provider.',
        rate_limited: 'Tunggu sampai limit pulih, tambah key lain, atau cek kuota akun.',
        bad_request: 'Cek driver (openai_compatible atau gemini) dan model key.',
        server_error: 'Gangguan di sisi provider. Coba lagi beberapa menit lagi.',
        timeout: 'Cek koneksi internet atau naikkan Timeout provider.',
        connection_error: 'Cek Base URL dan internet. Untuk Ollama, pastikan container pcos_ollama berjalan.',
        invalid_response: 'Pastikan Base URL mengarah ke endpoint API, bukan halaman web.',
        config_error: 'Lengkapi Base URL, driver, dan model aktif. Jika key tidak terbaca, cek APP_KEY.',
        http_error: 'Baca pesan asli di atas dan log aplikasi.'
    };

    var state = {
        providers: [],
        providerForm: null,
        modelForm: null,
        keyForm: null,
        testingKeyId: null,
        lastTest: null
    };

    /* ---------- Util ---------- */
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function fmtCost(v) {
        var n = Number(v == null ? 0 : v);
        if (!isFinite(n)) { return '0'; }
        return n.toLocaleString('id-ID', { maximumFractionDigits: 6 });
    }
    function fmtDate(s, withTime) {
        if (!s) { return ''; }
        var d = new Date(s);
        if (isNaN(d.getTime())) { return ''; }
        if (withTime) {
            return d.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        }
        return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
    }
    function api(method, url, body) {
        return fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body ? JSON.stringify(body) : undefined
        }).then(function (r) {
            if (r.status === 401) { window.location.href = '/login'; throw new Error('Sesi habis, silakan masuk lagi.'); }
            return r.json().catch(function () { return {}; }).then(function (j) {
                if (!r.ok) {
                    var msg = j.message || ('Terjadi kesalahan (' + r.status + ').');
                    if (j.errors) { msg = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; }).join(' '); }
                    throw new Error(msg);
                }
                return j;
            });
        });
    }
    function showError(m) { var e = $('error'); e.textContent = m; e.hidden = false; }
    function hideError() { $('error').hidden = true; }

    function findProvider(id) {
        return state.providers.filter(function (p) { return String(p.id) === String(id); })[0] || null;
    }
    function findModel(providerId, modelId) {
        var p = findProvider(providerId);
        if (!p) { return null; }
        return (p.models || []).filter(function (m) { return String(m.id) === String(modelId); })[0] || null;
    }
    function findKey(providerId, keyId) {
        var p = findProvider(providerId);
        if (!p) { return null; }
        return (p.keys || []).filter(function (k) { return String(k.id) === String(keyId); })[0] || null;
    }
    function isCooling(k) {
        return !!(k.cooldown_until && new Date(k.cooldown_until).getTime() > Date.now());
    }
    function testLabel(status) {
        return TEST_LABELS[status] || status || '';
    }
    function testBadgeClass(status) {
        if (status === 'ok') { return 'ok'; }
        if (status === 'rate_limited') { return 'warn'; }
        return 'fail';
    }
    function tierOptions(selected) {
        return TIERS.map(function (t) {
            return '<option value="' + t.k + '"' + (t.k === selected ? ' selected' : '') + '>' + esc(t.l) + '</option>';
        }).join('');
    }
    function driverOptions(selected) {
        return DRIVERS.map(function (d) {
            return '<option value="' + d.k + '"' + (d.k === selected ? ' selected' : '') + '>' + esc(d.l) + '</option>';
        }).join('');
    }

    /* ---------- Form ---------- */
    function renderProviderForm() {
        var slot = $('provider-form-slot');
        if (!state.providerForm) { slot.innerHTML = ''; return; }

        var id = state.providerForm.id;
        var p = id ? findProvider(id) : null;
        if (id && !p) { state.providerForm = null; slot.innerHTML = ''; return; }

        var value = function (field, fallback) {
            return p && p[field] != null && p[field] !== '' ? p[field] : fallback;
        };
        var active = p ? !!p.is_active : true;

        slot.innerHTML = '<div class="card" id="provider-form" data-id="' + (p ? p.id : '') + '">' +
            '<div class="form-title">' + (p ? 'Ubah provider' : 'Tambah provider') + '</div>' +
            '<div class="grid grid-3">' +
                '<div><label for="pf-name">Nama provider</label><input id="pf-name" type="text" maxlength="50" value="' + esc(value('name', '')) + '" placeholder="contoh: groq, mistral, custom"></div>' +
                '<div><label for="pf-driver">Driver</label><select id="pf-driver">' + driverOptions(value('driver', 'openai_compatible')) + '</select></div>' +
                '<div><label for="pf-priority">Prioritas</label><input id="pf-priority" type="number" min="0" max="10000" value="' + esc(value('priority', 100)) + '"></div>' +
            '</div>' +
            '<div class="grid grid-3">' +
                '<div class="span-2"><label for="pf-base-url">Base URL</label><input id="pf-base-url" type="text" maxlength="255" value="' + esc(value('base_url', '')) + '" placeholder="https://api.example.com/v1"></div>' +
                '<div><label for="pf-timeout">Timeout (detik)</label><input id="pf-timeout" type="number" min="1" max="1200" value="' + esc(value('timeout', 30)) + '"></div>' +
            '</div>' +
            '<label class="check"><input id="pf-active" type="checkbox"' + (active ? ' checked' : '') + '> Provider aktif</label>' +
            '<p class="hint">Driver menentukan protokol adapter. Nama provider khusus (openrouter, openai, opencode) tetap memakai adapter bawaannya.</p>' +
            '<div class="row">' +
                '<button type="button" class="btn primary sm" data-act="save-provider">Simpan</button>' +
                '<button type="button" class="btn sm" data-act="cancel-provider">Batal</button>' +
            '</div>' +
        '</div>';
    }

    function renderModelForm(providerId) {
        if (!state.modelForm || String(state.modelForm.providerId) !== String(providerId)) { return ''; }
        var modelId = state.modelForm.modelId;
        var m = modelId ? findModel(providerId, modelId) : null;
        if (modelId && !m) { state.modelForm = null; return ''; }

        return '<div class="card" id="model-form" data-id="' + (m ? m.id : '') + '" data-provider="' + esc(providerId) + '">' +
            '<div class="form-title">' + (m ? 'Ubah model' : 'Tambah model') + '</div>' +
            '<div class="grid grid-3">' +
                '<div><label for="mf-model-key">Model key</label><input id="mf-model-key" type="text" maxlength="120" value="' + esc(m ? m.model_key : '') + '" placeholder="contoh: qwen/qwen3.8-27b"></div>' +
                '<div><label for="mf-tier">Capability tier</label><select id="mf-tier">' + tierOptions(m ? m.capability_tier : 'standard') + '</select></div>' +
                '<div><label for="mf-input-cost">Input cost / 1J token</label><input id="mf-input-cost" type="number" min="0" step="any" value="' + esc(m ? m.input_cost : 0) + '"></div>' +
            '</div>' +
            '<div class="grid grid-3">' +
                '<div><label for="mf-output-cost">Output cost / 1J token</label><input id="mf-output-cost" type="number" min="0" step="any" value="' + esc(m ? m.output_cost : 0) + '"></div>' +
                '<div><label>&nbsp;</label><label class="check"><input id="mf-free" type="checkbox"' + (m && m.is_free ? ' checked' : '') + '> Gratis</label></div>' +
                '<div><label>&nbsp;</label><label class="check"><input id="mf-active" type="checkbox"' + (!m || m.is_active ? ' checked' : '') + '> Model aktif</label></div>' +
            '</div>' +
            '<div class="row">' +
                '<button type="button" class="btn primary sm" data-act="save-model">Simpan</button>' +
                '<button type="button" class="btn sm" data-act="cancel-model">Batal</button>' +
            '</div>' +
        '</div>';
    }

    function renderKeyForm(providerId) {
        if (!state.keyForm || String(state.keyForm.providerId) !== String(providerId)) { return ''; }
        var keyId = state.keyForm.keyId;
        var k = keyId ? findKey(providerId, keyId) : null;
        if (keyId && !k) { state.keyForm = null; return ''; }

        var placeholder = k
            ? k.masked_key + ' — kosongkan jika tidak diganti'
            : 'tempel API key di sini';

        return '<div class="card" id="key-form" data-id="' + (k ? k.id : '') + '" data-provider="' + esc(providerId) + '">' +
            '<div class="form-title">' + (k ? 'Ubah API key' : 'Tambah API key') + '</div>' +
            '<div class="grid grid-3">' +
                '<div><label for="kf-label">Label</label><input id="kf-label" type="text" maxlength="60" value="' + esc(k ? k.label : '') + '" placeholder="contoh: akun utama"></div>' +
                '<div><label for="kf-key">API key</label><input id="kf-key" type="password" maxlength="2000" autocomplete="new-password" placeholder="' + esc(placeholder) + '"></div>' +
                '<div><label for="kf-priority">Prioritas</label><input id="kf-priority" type="number" min="1" max="10000" value="' + esc(k ? k.priority : 1) + '"></div>' +
            '</div>' +
            (k ? '<p class="hint">Key saat ini: <span class="mask">' + esc(k.masked_key) + '</span>. Isi API key hanya jika ingin mengganti; kosongkan untuk mempertahankan key lama.</p>' : '') +
            '<label class="check"><input id="kf-active" type="checkbox"' + (!k || k.is_active ? ' checked' : '') + '> Key aktif</label>' +
            '<div class="row">' +
                '<button type="button" class="btn primary sm" data-act="save-key">Simpan</button>' +
                '<button type="button" class="btn sm" data-act="cancel-key">Batal</button>' +
            '</div>' +
        '</div>';
    }

    /* ---------- Render ---------- */
    function modelRow(p, m) {
        return '<tr>' +
            '<td class="mono">' + esc(m.model_key) + '</td>' +
            '<td><span class="badge tier">' + esc(m.capability_tier) + '</span></td>' +
            '<td>' + esc(fmtCost(m.input_cost)) + ' / ' + esc(fmtCost(m.output_cost)) + ' <span class="muted">per 1J token</span></td>' +
            '<td>' +
                (m.is_free ? '<span class="badge free">Gratis</span>' : '<span class="badge paid">Berbayar</span>') + ' ' +
                (m.is_active ? '<span class="badge on">Aktif</span>' : '<span class="badge off">Nonaktif</span>') +
            '</td>' +
            '<td class="actions-cell">' +
                '<button type="button" class="btn sm" data-act="edit-model" data-provider="' + p.id + '" data-id="' + m.id + '">Ubah</button>' +
                '<button type="button" class="btn sm danger" data-act="delete-model" data-provider="' + p.id + '" data-id="' + m.id + '">Hapus</button>' +
            '</td>' +
        '</tr>';
    }

    function keyRow(p, k) {
        var status = k.is_active
            ? '<span class="badge on">Aktif</span>'
            : '<span class="badge off">Nonaktif</span>';

        if (isCooling(k)) {
            status += ' <span class="badge warn">Cooldown s/d ' + esc(fmtDate(k.cooldown_until, true)) + '</span>';
        }

        var currentResult = state.lastTest && String(state.lastTest.keyId) === String(k.id)
            ? state.lastTest
            : null;

        var test = '';
        if (k.last_test_status) {
            var statusClass = testBadgeClass(k.last_test_status);
            var message = currentResult && currentResult.message ? currentResult.message : k.last_error;
            var meta = [];

            if (currentResult) {
                if (currentResult.http_status != null) { meta.push('HTTP ' + currentResult.http_status); }
                if (currentResult.latency_ms != null) { meta.push(currentResult.latency_ms + ' ms'); }
                if (currentResult.model_key) { meta.push('model ' + currentResult.model_key); }
            }

            test = '<div class="small">Tes terakhir: <span class="badge ' + statusClass + '">' +
                esc(testLabel(k.last_test_status)) + '</span>' +
                (k.last_test_at ? ' <span class="muted">' + esc(fmtDate(k.last_test_at, true)) + '</span>' : '') + '</div>';

            if (message) {
                test += '<div class="test-result ' + statusClass + '">' + esc(message) +
                    (meta.length ? '<div class="test-meta">' + esc(meta.join(' · ')) + '</div>' : '') + '</div>';
            } else if (meta.length) {
                test += '<div class="small muted">' + esc(meta.join(' · ')) + '</div>';
            }
            if (TEST_FIXES[k.last_test_status]) {
                test += '<div class="small"><b>Perbaikan:</b> ' + esc(TEST_FIXES[k.last_test_status]) + '</div>';
            }
        } else if (k.last_error) {
            test = '<div class="test-result fail">' + esc(k.last_error) + '</div>';
        }

        var isTesting = state.testingKeyId && String(state.testingKeyId) === String(k.id);

        return '<tr>' +
            '<td>' + esc(k.label) + '</td>' +
            '<td><span class="mask">' + esc(k.masked_key || '••••') + '</span></td>' +
            '<td>' + esc(k.priority) + '</td>' +
            '<td>' + status + test + '</td>' +
            '<td class="actions-cell">' +
                '<button type="button" class="btn sm" data-act="test-key" data-provider="' + p.id + '" data-id="' + k.id + '"' + (state.testingKeyId ? ' disabled' : '') + '>' + (isTesting ? 'Menguji...' : 'Tes') + '</button>' +
                '<button type="button" class="btn sm" data-act="edit-key" data-provider="' + p.id + '" data-id="' + k.id + '">Ubah</button>' +
                '<button type="button" class="btn sm danger" data-act="delete-key" data-provider="' + p.id + '" data-id="' + k.id + '">Hapus</button>' +
            '</td>' +
        '</tr>';
    }

    function renderProviderCard(p) {
        var models = p.models || [];
        var keys = p.keys || [];

        var modelRows = models.length
            ? models.map(function (m) { return modelRow(p, m); }).join('')
            : '<tr><td colspan="5" class="muted">Belum ada model untuk provider ini.</td></tr>';

        var keyRows = keys.length
            ? keys.map(function (k) { return keyRow(p, k); }).join('')
            : '<tr><td colspan="5" class="muted">Belum ada API key di database. Router memakai fallback <code>.env</code> jika tersedia.</td></tr>';

        return '<section class="provider" data-provider="' + p.id + '">' +
            '<div class="provider-head">' +
                '<div class="provider-id">' +
                    '<div class="pname">' + esc(p.name) +
                        ' <span class="badge driver">' + esc(p.driver) + '</span> ' +
                        (p.is_active ? '<span class="badge on">Aktif</span>' : '<span class="badge off">Nonaktif</span>') +
                    '</div>' +
                    '<div class="pmeta">Base URL: ' + esc(p.base_url || '-') +
                        ' · Timeout: ' + esc(p.timeout) + ' dtk' +
                        ' · Prioritas: ' + esc(p.priority) +
                        ' · Tipe: ' + esc(p.type || 'api') + '</div>' +
                '</div>' +
                '<div class="actions">' +
                    '<button type="button" class="btn sm" data-act="edit-provider" data-id="' + p.id + '">Ubah</button>' +
                    '<button type="button" class="btn sm danger" data-act="delete-provider" data-id="' + p.id + '">Hapus</button>' +
                '</div>' +
            '</div>' +

            '<div class="section-head">' +
                '<h3>Model <span class="count">(' + models.length + ')</span></h3>' +
                '<button type="button" class="btn sm" data-act="add-model" data-provider="' + p.id + '">+ Model</button>' +
            '</div>' +
            renderModelForm(p.id) +
            '<div class="table-wrap"><table>' +
                '<thead><tr><th>Model key</th><th>Tier</th><th>Biaya (input / output)</th><th>Status</th><th>Aksi</th></tr></thead>' +
                '<tbody>' + modelRows + '</tbody>' +
            '</table></div>' +

            '<div class="section-head">' +
                '<h3>API Key <span class="count">(' + keys.length + ')</span></h3>' +
                '<button type="button" class="btn sm" data-act="add-key" data-provider="' + p.id + '">+ Key</button>' +
            '</div>' +
            renderKeyForm(p.id) +
            '<div class="table-wrap"><table>' +
                '<thead><tr><th>Label</th><th>Key</th><th>Prioritas</th><th>Status</th><th>Aksi</th></tr></thead>' +
                '<tbody>' + keyRows + '</tbody>' +
            '</table></div>' +
        '</section>';
    }

    function render() {
        renderProviderForm();
        if (!state.providers.length) {
            $('list').innerHTML = '<div class="empty"><h3>Belum ada provider</h3>' +
                '<p>Tambahkan provider AI pertama dengan tombol <b>+ Tambah provider</b>.</p></div>';
            return;
        }
        $('list').innerHTML = state.providers.map(renderProviderCard).join('');
    }

    function load() {
        return api('GET', '/api/ai-settings').then(function (j) {
            state.providers = j.data || [];
            render();
        }).catch(function (e) {
            showError(e.message);
            $('list').innerHTML = '';
        });
    }

    function numberValue(id, fallback) {
        var n = Number($(id).value);
        return isFinite(n) ? n : fallback;
    }
    function costValue(id) {
        var n = parseFloat($(id).value);
        return isFinite(n) && n >= 0 ? n : 0;
    }

    /* ---------- Aksi ---------- */
    function saveProvider() {
        var root = $('provider-form');
        if (!root) { return; }
        var id = root.getAttribute('data-id');
        var payload = {
            name: $('pf-name').value.trim(),
            driver: $('pf-driver').value,
            base_url: $('pf-base-url').value.trim() || null,
            timeout: numberValue('pf-timeout', 0),
            priority: numberValue('pf-priority', 0),
            is_active: $('pf-active').checked
        };
        if (!payload.name) { showError('Nama provider wajib diisi.'); return; }
        hideError();

        var req = id
            ? api('PATCH', '/api/ai-settings/providers/' + id, payload)
            : api('POST', '/api/ai-settings/providers', payload);

        req.then(function () {
            state.providerForm = null;
            return load();
        }).catch(function (e) { showError(e.message); });
    }

    function saveModel() {
        var root = $('model-form');
        if (!root) { return; }
        var id = root.getAttribute('data-id');
        var providerId = root.getAttribute('data-provider');
        var payload = {
            model_key: $('mf-model-key').value.trim(),
            capability_tier: $('mf-tier').value,
            input_cost: costValue('mf-input-cost'),
            output_cost: costValue('mf-output-cost'),
            is_free: $('mf-free').checked,
            is_active: $('mf-active').checked
        };
        if (!payload.model_key) { showError('Model key wajib diisi.'); return; }
        hideError();

        var req = id
            ? api('PATCH', '/api/ai-settings/models/' + id, payload)
            : api('POST', '/api/ai-settings/providers/' + providerId + '/models', payload);

        req.then(function () {
            state.modelForm = null;
            return load();
        }).catch(function (e) { showError(e.message); });
    }

    function testKey(providerId, keyId) {
        if (state.testingKeyId) { return; }
        var k = findKey(providerId, keyId);
        if (!k) { return; }
        hideError();
        state.testingKeyId = k.id;
        state.lastTest = null;
        render();

        api('POST', '/api/ai-settings/keys/' + k.id + '/test', {}).then(function (j) {
            state.lastTest = {
                keyId: k.id,
                status: j.test_status,
                message: j.message,
                http_status: j.http_status,
                latency_ms: j.latency_ms,
                model_key: j.model_key
            };
            state.testingKeyId = null;
            return load();
        }).catch(function (err) {
            state.testingKeyId = null;
            render();
            showError(err.message);
        });
    }

    function saveKey() {
        var root = $('key-form');
        if (!root) { return; }
        var id = root.getAttribute('data-id');
        var providerId = root.getAttribute('data-provider');
        var apiKey = $('kf-key').value.trim();
        var payload = {
            label: $('kf-label').value.trim(),
            priority: numberValue('kf-priority', 1),
            is_active: $('kf-active').checked
        };
        if (!payload.label) { showError('Label key wajib diisi.'); return; }
        if (!id && !apiKey) { showError('API key wajib diisi untuk key baru.'); return; }
        if (apiKey) { payload.api_key = apiKey; }
        hideError();

        var req = id
            ? api('PATCH', '/api/ai-settings/keys/' + id, payload)
            : api('POST', '/api/ai-settings/providers/' + providerId + '/keys', payload);

        req.then(function () {
            state.keyForm = null;
            state.lastTest = null;
            return load();
        }).catch(function (e) { showError(e.message); });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-act]');
        if (!btn) { return; }

        var act = btn.getAttribute('data-act');
        var id = btn.getAttribute('data-id');
        var providerId = btn.getAttribute('data-provider');

        if (act === 'add-provider') {
            state.providerForm = { id: null };
            state.modelForm = null;
            state.keyForm = null;
            hideError();
            render();
            if ($('pf-name')) { $('pf-name').focus(); }
            return;
        }
        if (act === 'cancel-provider') {
            state.providerForm = null;
            hideError();
            render();
            return;
        }
        if (act === 'edit-provider') {
            state.providerForm = { id: parseInt(id, 10) };
            state.modelForm = null;
            state.keyForm = null;
            hideError();
            render();
            return;
        }
        if (act === 'delete-provider') {
            var p = findProvider(id);
            if (!p) { return; }
            if (!window.confirm('Hapus provider "' + p.name + '"? Semua model dan API key di dalamnya ikut terhapus.')) { return; }
            hideError();
            api('DELETE', '/api/ai-settings/providers/' + p.id).then(function () {
                if (state.providerForm && String(state.providerForm.id) === String(p.id)) { state.providerForm = null; }
                if (state.modelForm && String(state.modelForm.providerId) === String(p.id)) { state.modelForm = null; }
                if (state.keyForm && String(state.keyForm.providerId) === String(p.id)) { state.keyForm = null; }
                return load();
            }).catch(function (err) { showError(err.message); });
            return;
        }
        if (act === 'add-model') {
            state.modelForm = { providerId: parseInt(providerId, 10), modelId: null };
            state.keyForm = null;
            state.providerForm = null;
            hideError();
            render();
            if ($('mf-model-key')) { $('mf-model-key').focus(); }
            return;
        }
        if (act === 'cancel-model') {
            state.modelForm = null;
            hideError();
            render();
            return;
        }
        if (act === 'edit-model') {
            state.modelForm = { providerId: parseInt(providerId, 10), modelId: parseInt(id, 10) };
            state.keyForm = null;
            state.providerForm = null;
            hideError();
            render();
            return;
        }
        if (act === 'delete-model') {
            var m = findModel(providerId, id);
            if (!m) { return; }
            if (!window.confirm('Hapus model "' + m.model_key + '"?')) { return; }
            hideError();
            api('DELETE', '/api/ai-settings/models/' + m.id).then(function () {
                if (state.modelForm && String(state.modelForm.modelId) === String(m.id)) { state.modelForm = null; }
                return load();
            }).catch(function (err) { showError(err.message); });
            return;
        }
        if (act === 'add-key') {
            state.keyForm = { providerId: parseInt(providerId, 10), keyId: null };
            state.modelForm = null;
            state.providerForm = null;
            hideError();
            render();
            if ($('kf-label')) { $('kf-label').focus(); }
            return;
        }
        if (act === 'cancel-key') {
            state.keyForm = null;
            hideError();
            render();
            return;
        }
        if (act === 'edit-key') {
            state.keyForm = { providerId: parseInt(providerId, 10), keyId: parseInt(id, 10) };
            state.modelForm = null;
            state.providerForm = null;
            hideError();
            render();
            return;
        }
        if (act === 'delete-key') {
            var k = findKey(providerId, id);
            if (!k) { return; }
            if (!window.confirm('Hapus API key "' + k.label + '"? Tindakan ini tidak bisa dibatalkan.')) { return; }
            hideError();
            api('DELETE', '/api/ai-settings/keys/' + k.id).then(function () {
                if (state.keyForm && String(state.keyForm.keyId) === String(k.id)) { state.keyForm = null; }
                return load();
            }).catch(function (err) { showError(err.message); });
            return;
        }
        if (act === 'test-key') { testKey(providerId, id); return; }
        if (act === 'save-provider') { saveProvider(); return; }
        if (act === 'save-model') { saveModel(); return; }
        if (act === 'save-key') { saveKey(); }
    });

    load();
})();
</script>
</body>
</html>
