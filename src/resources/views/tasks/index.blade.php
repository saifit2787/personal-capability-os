<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Tugas — Personal Capability OS</title>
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
            --ok: #15803d;
            --run-bg: #eef2ff;
            --run-border: #c7d2fe;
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
                --ok: #4ade80;
                --run-bg: #171c3a;
                --run-border: #343c80;
            }
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg); color: var(--text); line-height: 1.55; -webkit-font-smoothing: antialiased;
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
        .nav { display: flex; gap: 4px; margin-left: 12px; flex: 1; }
        .nav a, .bar form button {
            color: var(--muted); text-decoration: none; font-size: 14px; padding: 6px 12px;
            border-radius: 8px; border: none; background: none; cursor: pointer;
        }
        .nav a:hover, .bar form button:hover { background: var(--hover); color: var(--text); }
        .nav a.on { color: var(--text); font-weight: 600; background: var(--hover); }
        .bar form { margin: 0; }

        .wrap { max-width: 900px; margin: 0 auto; padding: 28px 20px 60px; }
        .head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 8px; }
        h1 { font-size: 26px; font-weight: 650; letter-spacing: -.02em; }
        .sub { color: var(--muted); font-size: 15px; margin-bottom: 18px; }

        .btn {
            height: 36px; padding: 0 14px; border-radius: 10px; border: 1px solid var(--border);
            background: var(--bg); cursor: pointer; font-size: 14px; font-weight: 500; white-space: nowrap;
        }
        .btn:hover { background: var(--hover); }
        .btn.primary { background: var(--primary); border-color: var(--primary); color: #fff; font-weight: 600; }
        .btn.primary:hover { background: var(--primary-hover); }
        .btn.sm { height: 30px; padding: 0 12px; font-size: 13px; border-radius: 8px; }
        .btn.danger:hover { color: var(--danger); border-color: var(--danger-border); }
        .btn:disabled { opacity: .55; cursor: progress; }

        .error {
            border: 1px solid var(--danger-border); background: var(--danger-bg); color: var(--danger);
            border-radius: 10px; padding: 10px 14px; font-size: 14px; margin-bottom: 14px;
        }
        .error[hidden] { display: none; }

        .now {
            border: 1px solid var(--run-border); background: var(--run-bg);
            border-radius: 14px; padding: 16px 18px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 16px; flex-wrap: wrap;
        }
        .now.idle { border-color: var(--border); background: var(--surface); color: var(--muted); }
        .now .info { flex: 1; min-width: 180px; }
        .now .lbl { font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
        .now .ttl { font-weight: 600; font-size: 17px; }
        .now .pj { font-size: 13px; color: var(--muted); }
        .clock { font-variant-numeric: tabular-nums; font-size: 30px; font-weight: 650; letter-spacing: .02em; }
        .now .acts { display: flex; gap: 8px; }

        .tools { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 14px; }
        .tabs { display: flex; gap: 6px; flex-wrap: wrap; flex: 1; }
        .tab {
            border: 1px solid var(--border); background: var(--bg); border-radius: 999px;
            padding: 5px 14px; font-size: 13.5px; cursor: pointer; color: var(--muted);
        }
        .tab:hover { background: var(--hover); }
        .tab.on { background: var(--primary); border-color: var(--primary); color: #fff; }
        .tab .n { opacity: .75; margin-left: 4px; }
        select.pf, .form select, .form input[type="text"], .form textarea {
            border: 1px solid var(--border); border-radius: 10px; background: var(--input-bg);
            padding: 0 12px; font-size: 14px;
        }
        select.pf { height: 36px; max-width: 220px; }
        .form select, .form input[type="text"] { height: 38px; width: 100%; margin-bottom: 10px; }
        .form textarea { width: 100%; min-height: 80px; padding: 8px 12px; resize: vertical; margin-bottom: 10px; }
        .form select:focus, .form input:focus, .form textarea:focus, select.pf:focus {
            outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px var(--ring);
        }
        .form .row { display: flex; gap: 8px; }

        .card {
            border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px;
            margin-bottom: 12px; background: var(--bg);
        }
        .card.st-in_progress { border-color: var(--run-border); background: var(--run-bg); }
        .card.st-done .title { text-decoration: line-through; color: var(--muted); }
        .card.st-cancelled { opacity: .7; }
        .card-top { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px; }
        .badge {
            font-size: 12px; font-weight: 600; padding: 2px 10px; border-radius: 999px;
            border: 1px solid var(--border); color: var(--muted);
        }
        .badge.in_progress { color: #4f46e5; border-color: rgba(79, 70, 229, .45); }
        .badge.proposed { color: #d97706; border-color: rgba(217, 119, 6, .45); }
        .badge.approved { color: #0891b2; border-color: rgba(8, 145, 178, .45); }
        .badge.paused { color: #7c3aed; border-color: rgba(124, 58, 237, .45); }
        .badge.deferred { color: #64748b; }
        .badge.done { color: var(--ok); border-color: rgba(22, 163, 74, .45); }
        .badge.cancelled { color: var(--danger); border-color: var(--danger-border); }
        .pj { font-size: 13px; color: var(--muted); }
        .time { margin-left: auto; font-size: 13px; color: var(--muted); font-variant-numeric: tabular-nums; }
        .title { font-weight: 600; font-size: 16px; }
        .desc { color: var(--muted); font-size: 14px; white-space: pre-wrap; margin-top: 4px; word-wrap: break-word; }
        .note { font-size: 13px; color: var(--muted); margin-top: 6px; font-style: italic; }
        .actions { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 12px; }
        .actions .sp { flex: 1; }

        .empty { text-align: center; padding: 36px 10px; color: var(--muted); }

        @media (max-width: 640px) {
            .bar { padding: 0 12px; gap: 8px; }
            .brand span:last-child { display: none; }
            .head { flex-direction: column; }
            .clock { font-size: 26px; }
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
        <a href="/tasks" class="on">Tugas</a>
        <a href="/memory">Memori</a>
        <a href="/ai-dashboard">Dashboard AI</a>
        <a href="/ai-settings">Pengaturan AI</a>
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Keluar</button>
    </form>
</header>

<main class="wrap">
    <div class="head">
        <h1>Tugas</h1>
        <button type="button" class="btn primary" id="add-btn">+ Tambah tugas</button>
    </div>
    <p class="sub">Satu tugas dikerjakan satu waktu. Timer berjalan di server, jadi tetap tercatat walau halaman ditutup.</p>

    <div class="error" id="error" hidden></div>

    <section class="now idle" id="now"></section>

    <div id="form-slot"></div>

    <div class="tools">
        <div class="tabs" id="tabs"></div>
        <select class="pf" id="pf" aria-label="Filter proyek"><option value="">Semua proyek</option></select>
    </div>

    <div id="list"></div>
</main>

<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };

    var STATUS_LABEL = {
        proposed: 'Diusulkan', approved: 'Disetujui', in_progress: 'Dikerjakan', paused: 'Dijeda',
        deferred: 'Ditunda', cancelled: 'Dibatalkan', done: 'Selesai'
    };
    var ORDER = { in_progress: 0, paused: 1, approved: 2, proposed: 3, deferred: 4, done: 5, cancelled: 6 };
    var TABS = [
        { k: 'active', l: 'Aktif', st: ['in_progress', 'paused', 'approved'] },
        { k: 'proposed', l: 'Diusulkan', st: ['proposed'] },
        { k: 'deferred', l: 'Ditunda', st: ['deferred'] },
        { k: 'done', l: 'Selesai', st: ['done'] },
        { k: 'cancelled', l: 'Dibatalkan', st: ['cancelled'] },
        { k: 'all', l: 'Semua', st: null }
    ];
    var ACTIONS = {
        proposed:    [['approve', 'ACC', 'primary'], ['cancel', 'Tolak', 'danger']],
        approved:    [['start', 'Mulai', 'primary'], ['complete', 'Selesai'], ['defer', 'Tunda'], ['cancel', 'Batalkan', 'danger']],
        in_progress: [['pause', 'Jeda', 'primary'], ['complete', 'Selesai'], ['defer', 'Tunda'], ['cancel', 'Batalkan', 'danger']],
        paused:      [['start', 'Lanjut', 'primary'], ['complete', 'Selesai'], ['defer', 'Tunda'], ['cancel', 'Batalkan', 'danger']],
        deferred:    [['start', 'Mulai'], ['reopen', 'Aktifkan kembali'], ['cancel', 'Batalkan', 'danger']],
        cancelled:   [['reopen', 'Buka kembali']],
        done:        [['reopen', 'Buka kembali']]
    };
    var ASK_NOTE = { defer: 'Alasan menunda (boleh kosong):', cancel: 'Alasan tidak jadi dikerjakan (boleh kosong):' };

    var state = { tasks: [], projects: [], tab: 'active', pf: '', adding: false, editing: null, fetchedAt: Date.now() };

    /* ---------- Util ---------- */
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function clock(sec) {
        sec = Math.max(0, Math.floor(sec));
        return pad(Math.floor(sec / 3600)) + ':' + pad(Math.floor(sec % 3600 / 60)) + ':' + pad(sec % 60);
    }
    function dur(sec) {
        if (sec < 60) { return sec > 0 ? 'kurang dari 1 menit' : 'belum ada waktu'; }
        var h = Math.floor(sec / 3600), m = Math.floor(sec % 3600 / 60);
        return (h ? h + ' j ' : '') + m + ' m';
    }
    function api(method, url, body) {
        return fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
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

    // Detik berjalan sejak data diambil: time_spent_seconds sudah memuat sesi berjalan sampai saat fetch.
    function liveSeconds(t) {
        var extra = t.running_since ? (Date.now() - state.fetchedAt) / 1000 : 0;
        return t.time_spent_seconds + extra;
    }
    function projectName(t) {
        if (t.project_title) { return t.project_title; }
        var p = state.projects.filter(function (x) { return x.id === t.project_id; })[0];
        return p ? p.title : 'Proyek #' + t.project_id;
    }

    /* ---------- Render ---------- */
    function visibleTasks() {
        var tab = TABS.filter(function (x) { return x.k === state.tab; })[0];
        return state.tasks.filter(function (t) {
            return (!tab.st || tab.st.indexOf(t.status) > -1) && (!state.pf || String(t.project_id) === state.pf);
        }).sort(function (a, b) { return (ORDER[a.status] - ORDER[b.status]) || (a.id - b.id); });
    }

    function renderNow() {
        var run = state.tasks.filter(function (t) { return t.status === 'in_progress'; })[0];
        var box = $('now');
        if (!run) {
            box.className = 'now idle';
            box.innerHTML = '<div class="info">Tidak ada tugas yang sedang dikerjakan. Tekan <b>Mulai</b> pada sebuah tugas untuk menjalankan timer.</div>';
            return;
        }
        box.className = 'now';
        box.innerHTML = '<div class="info"><div class="lbl">Sedang dikerjakan</div><div class="ttl">' + esc(run.title) + '</div>' +
            '<div class="pj">' + esc(projectName(run)) + '</div></div>' +
            '<div class="clock" data-live="' + run.id + '">' + clock(liveSeconds(run)) + '</div>' +
            '<div class="acts" data-id="' + run.id + '">' +
            '<button type="button" class="btn primary" data-act="pause">Jeda</button>' +
            '<button type="button" class="btn" data-act="complete">Selesai</button></div>';
    }

    function renderTabs() {
        $('tabs').innerHTML = TABS.map(function (tab) {
            var n = state.tasks.filter(function (t) {
                return (!tab.st || tab.st.indexOf(t.status) > -1) && (!state.pf || String(t.project_id) === state.pf);
            }).length;
            return '<button type="button" class="tab' + (state.tab === tab.k ? ' on' : '') + '" data-tab="' + tab.k + '">' +
                   esc(tab.l) + '<span class="n">' + n + '</span></button>';
        }).join('');
    }

    function renderFilter() {
        $('pf').innerHTML = '<option value="">Semua proyek</option>' + state.projects.map(function (p) {
            return '<option value="' + p.id + '"' + (String(p.id) === state.pf ? ' selected' : '') + '>' + esc(p.title) + '</option>';
        }).join('');
    }

    function editHtml(t) {
        return '<div class="form" data-form="' + t.id + '">' +
               '<input type="text" data-f="title" maxlength="255" value="' + esc(t.title) + '">' +
               '<textarea data-f="description" maxlength="5000" placeholder="Detail tugas (opsional)">' + esc(t.description || '') + '</textarea>' +
               '<div class="row"><button type="button" class="btn primary sm" data-act="save-edit">Simpan</button>' +
               '<button type="button" class="btn sm" data-act="cancel-edit">Batal</button></div></div>';
    }

    function renderList() {
        var rows = visibleTasks();
        if (!rows.length) {
            $('list').innerHTML = '<div class="empty">' + (state.tasks.length ? 'Tidak ada tugas di tab ini.' : 'Belum ada tugas. Tambahkan satu dengan tombol di kanan atas.') + '</div>';
            return;
        }
        $('list').innerHTML = rows.map(function (t) {
            if (state.editing === t.id) { return '<div class="card">' + editHtml(t) + '</div>'; }
            var running = t.status === 'in_progress';
            var acts = (ACTIONS[t.status] || []).map(function (a) {
                return '<button type="button" class="btn sm' + (a[2] ? ' ' + a[2] : '') + '" data-act="' + a[0] + '">' + esc(a[1]) + '</button>';
            }).join('');
            return '<div class="card st-' + esc(t.status) + '" data-id="' + t.id + '">' +
                   '<div class="card-top"><span class="badge ' + esc(t.status) + '">' + esc(STATUS_LABEL[t.status] || t.status) + '</span>' +
                   '<span class="pj">' + esc(projectName(t)) + '</span>' +
                   '<span class="time"' + (running ? ' data-live="' + t.id + '"' : '') + '>' +
                   (running ? clock(liveSeconds(t)) : (t.time_spent_seconds > 0 ? esc(dur(t.time_spent_seconds)) : '')) + '</span></div>' +
                   '<div class="title">' + esc(t.title) + '</div>' +
                   (t.description ? '<div class="desc">' + esc(t.description) + '</div>' : '') +
                   (t.status_note ? '<div class="note">Alasan: ' + esc(t.status_note) + '</div>' : '') +
                   '<div class="actions">' + acts + '<span class="sp"></span>' +
                   '<button type="button" class="btn sm" data-act="edit">Ubah</button>' +
                   '<button type="button" class="btn sm danger" data-act="del">Hapus</button></div></div>';
        }).join('');
    }

    function renderForm() {
        if (!state.adding) { $('form-slot').innerHTML = ''; $('add-btn').textContent = '+ Tambah tugas'; return; }
        $('add-btn').textContent = 'Tutup formulir';
        if (!state.projects.length) {
            $('form-slot').innerHTML = '<div class="card">Belum ada proyek. Buat proyek dulu lewat halaman <a href="/chat">Chat</a> (tombol "+ Buat proyek").</div>';
            return;
        }
        var opts = state.projects.map(function (p) {
            return '<option value="' + p.id + '"' + (String(p.id) === state.pf ? ' selected' : '') + '>' + esc(p.title) + '</option>';
        }).join('');
        $('form-slot').innerHTML = '<div class="card"><div class="form" data-form="new">' +
            '<select data-f="project_id">' + opts + '</select>' +
            '<input type="text" data-f="title" maxlength="255" placeholder="Nama tugas">' +
            '<textarea data-f="description" maxlength="5000" placeholder="Detail tugas (opsional)"></textarea>' +
            '<div class="row"><button type="button" class="btn primary sm" data-act="save-new">Simpan</button>' +
            '<button type="button" class="btn sm" data-act="cancel-new">Batal</button></div></div></div>';
        var t = $('form-slot').querySelector('[data-f="title"]');
        if (t) { t.focus(); }
    }

    function renderAll() { renderNow(); renderTabs(); renderFilter(); renderForm(); renderList(); }

    // Detik berjalan: hanya perbarui teks timer, tanpa render ulang (agar tombol tidak "berkedip").
    setInterval(function () {
        var nodes = document.querySelectorAll('[data-live]');
        for (var i = 0; i < nodes.length; i++) {
            var t = state.tasks.filter(function (x) { return String(x.id) === nodes[i].getAttribute('data-live'); })[0];
            if (t) { nodes[i].textContent = clock(liveSeconds(t)); }
        }
    }, 1000);

    /* ---------- Aksi ---------- */
    function load() {
        return Promise.all([
            api('GET', '/api/tasks'),
            api('GET', '/api/projects').catch(function () { return { data: [] }; })
        ]).then(function (rs) {
            state.tasks = rs[0].data || [];
            state.projects = rs[1].data || [];
            state.fetchedAt = Date.now();
            renderAll();
        }).catch(function (e) { showError(e.message); });
    }

    function doAction(id, action) {
        var body = {};
        if (ASK_NOTE[action]) {
            var note = window.prompt(ASK_NOTE[action], '');
            if (note === null) { return; }   // dibatalkan pengguna
            body.note = note;
        }
        hideError();
        api('POST', '/api/tasks/' + id + '/' + action, body).then(load).catch(function (e) { showError(e.message); load(); });
    }

    function saveNew(form) {
        var title = form.querySelector('[data-f="title"]').value.trim();
        if (!title) { showError('Nama tugas wajib diisi.'); return; }
        var pid = form.querySelector('[data-f="project_id"]').value;
        var desc = form.querySelector('[data-f="description"]').value.trim();
        hideError();
        api('POST', '/api/projects/' + pid + '/tasks', { title: title, description: desc || null }).then(function () {
            state.adding = false;
            return load();
        }).catch(function (e) { showError(e.message); });
    }

    function saveEdit(form) {
        var id = form.getAttribute('data-form');
        var title = form.querySelector('[data-f="title"]').value.trim();
        if (!title) { showError('Nama tugas wajib diisi.'); return; }
        var desc = form.querySelector('[data-f="description"]').value.trim();
        hideError();
        api('PATCH', '/api/tasks/' + id, { title: title, description: desc || null }).then(function () {
            state.editing = null;
            return load();
        }).catch(function (e) { showError(e.message); });
    }

    /* ---------- Event ---------- */
    function onClick(e) {
        var btn = e.target.closest('[data-act]');
        if (!btn) { return; }
        var act = btn.getAttribute('data-act');
        var form = btn.closest('[data-form]');
        var holder = btn.closest('[data-id]');
        var id = holder ? parseInt(holder.getAttribute('data-id'), 10) : null;

        if (act === 'save-new' && form) { saveNew(form); }
        else if (act === 'cancel-new') { state.adding = false; hideError(); renderForm(); }
        else if (act === 'save-edit' && form) { saveEdit(form); }
        else if (act === 'cancel-edit') { state.editing = null; hideError(); renderList(); }
        else if (act === 'edit' && id) { state.editing = id; hideError(); renderList(); }
        else if (act === 'del' && id) {
            if (window.confirm('Hapus tugas ini beserta catatan waktunya?')) {
                api('DELETE', '/api/tasks/' + id).then(load).catch(function (er) { showError(er.message); });
            }
        }
        else if (id) { doAction(id, act); }
    }
    $('list').addEventListener('click', onClick);
    $('form-slot').addEventListener('click', onClick);
    $('now').addEventListener('click', onClick);

    $('add-btn').addEventListener('click', function () { state.adding = !state.adding; hideError(); renderForm(); });
    $('tabs').addEventListener('click', function (e) {
        var t = e.target.closest('[data-tab]');
        if (!t) { return; }
        state.tab = t.getAttribute('data-tab');
        renderTabs(); renderList();
    });
    $('pf').addEventListener('change', function () { state.pf = this.value; renderTabs(); renderList(); });

    /* ---------- Mulai ---------- */
    renderAll();
    load();
})();
</script>
</body>
</html>
