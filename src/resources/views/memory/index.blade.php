<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Memori — Personal Capability OS</title>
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
        .nav { display: flex; gap: 4px; margin-left: 12px; flex: 1; }
        .nav a, .bar form button {
            color: var(--muted); text-decoration: none; font-size: 14px; padding: 6px 12px;
            border-radius: 8px; border: none; background: none; cursor: pointer;
        }
        .nav a:hover, .bar form button:hover { background: var(--hover); color: var(--text); }
        .nav a.on { color: var(--text); font-weight: 600; background: var(--hover); }
        .bar form { margin: 0; }

        .wrap { max-width: 820px; margin: 0 auto; padding: 28px 20px 60px; }
        .head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 8px; }
        h1 { font-size: 26px; font-weight: 650; letter-spacing: -.02em; }
        .sub { color: var(--muted); font-size: 15px; margin-bottom: 18px; max-width: 620px; }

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

        .tools { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 16px; }
        .tabs { display: flex; gap: 6px; flex-wrap: wrap; flex: 1; }
        .tab {
            border: 1px solid var(--border); background: var(--bg); border-radius: 999px;
            padding: 5px 14px; font-size: 13.5px; cursor: pointer; color: var(--muted);
        }
        .tab:hover { background: var(--hover); }
        .tab.on { background: var(--primary); border-color: var(--primary); color: #fff; }
        .tab .n { opacity: .75; margin-left: 4px; }
        .search {
            height: 36px; border: 1px solid var(--border); border-radius: 10px; padding: 0 12px;
            background: var(--input-bg); font-size: 14px; width: 200px; max-width: 100%;
        }
        .search:focus, textarea:focus, select:focus {
            outline: none; border-color: var(--primary); box-shadow: 0 0 0 4px var(--ring);
        }

        .card {
            border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px;
            margin-bottom: 12px; background: var(--bg);
        }
        .card.locked { background: var(--surface); }
        .card-top { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
        .badge {
            font-size: 12px; font-weight: 600; padding: 2px 10px; border-radius: 999px;
            border: 1px solid var(--border); color: var(--muted);
        }
        .badge.personal { color: #7c3aed; border-color: rgba(124, 58, 237, .35); }
        .badge.competency { color: #0891b2; border-color: rgba(8, 145, 178, .35); }
        .badge.project { color: #d97706; border-color: rgba(217, 119, 6, .35); }
        .badge.activity { color: #16a34a; border-color: rgba(22, 163, 74, .35); }
        .lock { font-size: 12px; color: var(--muted); }
        .date { margin-left: auto; font-size: 12px; color: var(--muted); }
        .content { white-space: pre-wrap; word-wrap: break-word; font-size: 15px; }
        .actions { display: flex; gap: 8px; margin-top: 12px; }

        .form select, .form textarea {
            width: 100%; border: 1px solid var(--border); border-radius: 10px; background: var(--input-bg);
            padding: 8px 12px; font-size: 15px;
        }
        .form select { height: 38px; margin-bottom: 10px; width: auto; min-width: 180px; }
        .form textarea { min-height: 96px; resize: vertical; }
        .form .row { display: flex; gap: 8px; align-items: center; margin-top: 10px; }
        .form .count { margin-left: auto; font-size: 12px; color: var(--muted); }
        .hintcat { font-size: 13px; color: var(--muted); margin: -2px 0 10px; }

        .empty { text-align: center; padding: 40px 10px; color: var(--muted); }
        .empty h3 { color: var(--text); font-size: 18px; margin-bottom: 6px; }
        .legend { display: grid; gap: 8px; max-width: 520px; margin: 18px auto 0; text-align: left; font-size: 14px; }
        .legend div { display: flex; gap: 10px; align-items: baseline; }
        .legend .badge { flex: none; min-width: 92px; text-align: center; }

        @media (max-width: 640px) {
            .bar { padding: 0 12px; gap: 8px; }
            .brand span:last-child { display: none; }
            .head { flex-direction: column; }
            .search { width: 100%; }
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
        <a href="/memory" class="on">Memori</a>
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
        <h1>Memori</h1>
        <button type="button" class="btn primary" id="add-btn">+ Tambah memori</button>
    </div>
    <p class="sub">Catatan tentang dirimu, kemampuanmu, dan proyekmu. Kamu yang mengendalikannya: semua bisa diubah, dikunci, atau dihapus kapan saja.</p>

    <div class="info" id="info">Yang ikut ke chat: memori <b>Kompetensi</b> selalu ikut; memori <b>Proyek</b> ikut jika percakapan terhubung ke proyek itu; <b>Personal</b> dan <b>Aktivitas</b> hanya jika kamu menyalakannya per percakapan. Semua dikirim ke provider AI yang menjawab (termasuk yang gratis), jadi jangan menulis data rahasia di sini.</div>
    <div class="error" id="error" hidden></div>

    <div class="tools">
        <div class="tabs" id="tabs"></div>
        <input type="search" class="search" id="search" placeholder="Cari isi memori...">
    </div>

    <div id="form-slot"></div>
    <div id="list"></div>
</main>

<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };

    var CATS = [
        { k: 'personal',   l: 'Personal',   d: 'Siapa kamu: latar belakang, preferensi, cara belajar.' },
        { k: 'competency', l: 'Kompetensi', d: 'Apa yang sudah dan belum kamu kuasai.' },
        { k: 'project',    l: 'Proyek',     d: 'Konteks, keputusan, dan aturan sebuah proyek.' },
        { k: 'activity',   l: 'Aktivitas',  d: 'Apa yang baru kamu kerjakan atau pelajari.' }
    ];
    var MAX = 2000;
    var state = { items: [], projects: [], filter: 'all', q: '', editing: null, adding: false, busy: false };

    /* ---------- Util ---------- */
    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function catLabel(k) {
        var c = CATS.filter(function (x) { return x.k === k; })[0];
        return c ? c.l : k;
    }
    function fmtDate(s) {
        if (!s) { return ''; }
        var d = new Date(s);
        return isNaN(d) ? '' : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
    }
    function projectName(id) {
        var p = state.projects.filter(function (x) { return String(x.id) === String(id); })[0];
        return p ? p.title : 'Proyek #' + id;
    }
    function projectOptions(selected) {
        return '<option value="">Tanpa proyek (umum)</option>' + state.projects.map(function (p) {
            return '<option value="' + p.id + '"' + (String(p.id) === String(selected) ? ' selected' : '') + '>' + esc(p.title) + '</option>';
        }).join('');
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
    function showError(msg) { var e = $('error'); e.textContent = msg; e.hidden = false; }
    function hideError() { $('error').hidden = true; }

    /* ---------- Render ---------- */
    function renderTabs() {
        var counts = { all: state.items.length };
        CATS.forEach(function (c) { counts[c.k] = 0; });
        state.items.forEach(function (m) { counts[m.category] = (counts[m.category] || 0) + 1; });

        var html = '<button type="button" class="tab' + (state.filter === 'all' ? ' on' : '') + '" data-filter="all">Semua<span class="n">' + counts.all + '</span></button>';
        CATS.forEach(function (c) {
            html += '<button type="button" class="tab' + (state.filter === c.k ? ' on' : '') + '" data-filter="' + c.k + '" title="' + esc(c.d) + '">' +
                    esc(c.l) + '<span class="n">' + counts[c.k] + '</span></button>';
        });
        $('tabs').innerHTML = html;
    }

    function formHtml(m) {
        var isNew = !m;
        var cat = m ? m.category : (state.filter !== 'all' ? state.filter : 'personal');
        var opts = CATS.map(function (c) {
            return '<option value="' + c.k + '"' + (c.k === cat ? ' selected' : '') + '>' + esc(c.l) + '</option>';
        }).join('');
        var cur = CATS.filter(function (c) { return c.k === cat; })[0];
        return '<div class="form" data-form="' + (isNew ? 'new' : m.id) + '">' +
               '<select data-f="category">' + opts + '</select>' +
               '<div class="hintcat" data-f="hint">' + esc(cur ? cur.d : '') + '</div>' +
               '<select data-f="project_id" title="Proyek terkait" style="' + (cat === 'project' ? '' : 'display:none;') + '">' + projectOptions(m ? m.project_id : null) + '</select>' +
               '<textarea data-f="content" maxlength="' + MAX + '" placeholder="Tulis satu catatan singkat dan jelas...">' + esc(m ? m.content : '') + '</textarea>' +
               '<div class="row">' +
               '<button type="button" class="btn primary sm" data-act="save">Simpan</button>' +
               '<button type="button" class="btn sm" data-act="cancel">Batal</button>' +
               '<span class="count" data-f="count">' + (m ? m.content.length : 0) + ' / ' + MAX + '</span>' +
               '</div></div>';
    }

    function renderList() {
        var q = state.q.trim().toLowerCase();
        var rows = state.items.filter(function (m) {
            return (state.filter === 'all' || m.category === state.filter) &&
                   (!q || m.content.toLowerCase().indexOf(q) > -1);
        });

        if (!state.items.length) {
            if (state.adding) { $('list').innerHTML = ''; return; }
            var legend = CATS.map(function (c) {
                return '<div><span class="badge ' + c.k + '">' + esc(c.l) + '</span><span>' + esc(c.d) + '</span></div>';
            }).join('');
            $('list').innerHTML = '<div class="empty"><h3>Belum ada memori</h3>' +
                '<p>Mulai dengan satu catatan tentang dirimu. Ada empat kategori:</p>' +
                '<div class="legend">' + legend + '</div></div>';
            return;
        }
        if (!rows.length) {
            $('list').innerHTML = '<div class="empty"><p>Tidak ada memori yang cocok.</p></div>';
            return;
        }

        $('list').innerHTML = rows.map(function (m) {
            if (state.editing === m.id) { return '<div class="card">' + formHtml(m) + '</div>'; }
            var locked = !m.is_editable;
            return '<div class="card' + (locked ? ' locked' : '') + '" data-id="' + m.id + '">' +
                   '<div class="card-top"><span class="badge ' + esc(m.category) + '">' + esc(catLabel(m.category)) + '</span>' +
                   (m.project_id ? '<span class="lock">&#128193; ' + esc(projectName(m.project_id)) + '</span>' : '') +
                   (locked ? '<span class="lock" title="Terkunci">&#128274; terkunci</span>' : '') +
                   '<span class="date">' + esc(fmtDate(m.updated_at)) + '</span></div>' +
                   '<div class="content">' + esc(m.content) + '</div>' +
                   '<div class="actions">' +
                   (locked ? '' : '<button type="button" class="btn sm" data-act="edit">Ubah</button>') +
                   '<button type="button" class="btn sm" data-act="lock">' + (locked ? 'Buka kunci' : 'Kunci') + '</button>' +
                   (locked ? '' : '<button type="button" class="btn sm danger" data-act="del">Hapus</button>') +
                   '</div></div>';
        }).join('');
    }

    function renderForm() {
        $('form-slot').innerHTML = state.adding ? '<div class="card">' + formHtml(null) + '</div>' : '';
        if (state.adding) {
            var t = $('form-slot').querySelector('textarea');
            if (t) { t.focus(); }
        }
        $('add-btn').textContent = state.adding ? 'Tutup formulir' : '+ Tambah memori';
    }

    function renderAll() { renderTabs(); renderForm(); renderList(); }

    /* ---------- Aksi ---------- */
    function load() {
        return Promise.all([
            api('GET', '/api/memories'),
            api('GET', '/api/projects').catch(function () { return { data: [] }; })
        ]).then(function (rs) {
            state.items = rs[0].data || [];
            state.projects = rs[1].data || [];
            renderAll();
        }).catch(function (e) { showError(e.message); });
    }

    function readForm(root) {
        var cat = root.querySelector('[data-f="category"]').value;
        var pid = root.querySelector('[data-f="project_id"]').value;
        return {
            category: cat,
            content: root.querySelector('[data-f="content"]').value.trim(),
            // hanya memori kategori Proyek yang boleh terhubung ke proyek
            project_id: (cat === 'project' && pid) ? parseInt(pid, 10) : null
        };
    }

    function save(root) {
        var id = root.getAttribute('data-form');
        var data = readForm(root);
        if (!data.content) { showError('Isi memori tidak boleh kosong.'); return; }
        hideError();

        var req = id === 'new' ? api('POST', '/api/memories', data) : api('PATCH', '/api/memories/' + id, data);
        req.then(function () {
            state.adding = false;
            state.editing = null;
            return load();
        }).catch(function (e) { showError(e.message); });
    }

    function toggleLock(m) {
        api('PATCH', '/api/memories/' + m.id, { is_editable: !m.is_editable })
            .then(load).catch(function (e) { showError(e.message); });
    }

    function remove(m) {
        if (!window.confirm('Hapus memori ini?')) { return; }
        api('DELETE', '/api/memories/' + m.id).then(load).catch(function (e) { showError(e.message); });
    }

    function findItem(id) {
        return state.items.filter(function (m) { return m.id === parseInt(id, 10); })[0];
    }

    /* ---------- Event ---------- */
    $('add-btn').addEventListener('click', function () {
        state.adding = !state.adding;
        state.editing = null;
        hideError();
        renderAll();
    });

    $('tabs').addEventListener('click', function (e) {
        var t = e.target.closest('[data-filter]');
        if (!t) { return; }
        state.filter = t.getAttribute('data-filter');
        renderTabs();
        renderList();   // formulir yang sedang terbuka tidak ikut di-render ulang (teks tidak hilang)
    });

    $('search').addEventListener('input', function () { state.q = this.value; renderList(); });

    function handle(e) {
        var btn = e.target.closest('[data-act]');
        if (!btn) { return; }
        var act = btn.getAttribute('data-act');
        var form = btn.closest('[data-form]');
        var card = btn.closest('[data-id]');

        if (act === 'save' && form) { save(form); }
        else if (act === 'cancel') { state.adding = false; state.editing = null; hideError(); renderAll(); }
        else if (card) {
            var m = findItem(card.getAttribute('data-id'));
            if (!m) { return; }
            if (act === 'edit') { state.editing = m.id; state.adding = false; hideError(); renderAll(); }
            else if (act === 'lock') { toggleLock(m); }
            else if (act === 'del') { remove(m); }
        }
    }
    $('list').addEventListener('click', handle);
    $('form-slot').addEventListener('click', handle);

    function formInput(e) {
        var form = e.target.closest('[data-form]');
        if (!form) { return; }
        var f = e.target.getAttribute('data-f');
        if (f === 'content') {
            form.querySelector('[data-f="count"]').textContent = e.target.value.length + ' / ' + MAX;
        } else if (f === 'category') {
            var c = CATS.filter(function (x) { return x.k === e.target.value; })[0];
            form.querySelector('[data-f="hint"]').textContent = c ? c.d : '';
            form.querySelector('[data-f="project_id"]').style.display = e.target.value === 'project' ? '' : 'none';
        }
    }
    $('list').addEventListener('input', formInput);
    $('form-slot').addEventListener('input', formInput);
    $('list').addEventListener('change', formInput);
    $('form-slot').addEventListener('change', formInput);

    /* ---------- Mulai ---------- */
    renderAll();
    load();
})();
</script>
</body>
</html>
