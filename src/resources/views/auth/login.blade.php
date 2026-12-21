<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Masuk — Personal Capability OS</title>
    <style>
        :root {
            --bg: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --border: #d5dbe5;
            --input-bg: #ffffff;
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --ring: rgba(79, 70, 229, .25);
            --danger: #b91c1c;
            --danger-bg: #fef2f2;
            --danger-border: #fecaca;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0b0f1a;
                --text: #e6e9f2;
                --muted: #94a3b8;
                --border: #2a3345;
                --input-bg: #111827;
                --primary: #6366f1;
                --primary-hover: #7c7ff5;
                --ring: rgba(129, 140, 248, .35);
                --danger: #fca5a5;
                --danger-bg: #2a1215;
                --danger-border: #5b1d22;
            }
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
            line-height: 1.5;
        }

        .shell {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            min-height: 100vh;
        }

        /* ---------- Panel merek (kiri) ---------- */
        .brand {
            position: relative;
            overflow: hidden;
            color: #e8ebff;
            padding: 48px 56px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background:
                radial-gradient(60% 50% at 15% 10%, rgba(99, 102, 241, .55), transparent 60%),
                radial-gradient(50% 45% at 90% 85%, rgba(14, 165, 233, .35), transparent 60%),
                linear-gradient(160deg, #0b1020, #111a3a 60%, #0b1020);
        }
        .brand::after {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, .04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, .04) 1px, transparent 1px);
            background-size: 44px 44px;
            -webkit-mask-image: radial-gradient(ellipse at center, #000 30%, transparent 75%);
            mask-image: radial-gradient(ellipse at center, #000 30%, transparent 75%);
            pointer-events: none;
        }
        .brand > * { position: relative; z-index: 1; }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
            letter-spacing: .2px;
        }
        .logo-mark {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #6366f1, #22d3ee);
            display: grid;
            place-items: center;
            flex: none;
        }
        .logo-mark svg { width: 20px; height: 20px; }

        .brand h2 {
            font-size: clamp(28px, 3vw, 40px);
            font-weight: 650;
            line-height: 1.15;
            letter-spacing: -.02em;
            max-width: 460px;
            margin-bottom: 16px;
        }
        .brand p.lead {
            color: rgba(232, 235, 255, .72);
            font-size: 16px;
            max-width: 440px;
            margin-bottom: 28px;
        }
        .points { list-style: none; display: grid; gap: 12px; }
        .points li {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 15px;
            color: rgba(232, 235, 255, .88);
        }
        .points svg {
            width: 18px;
            height: 18px;
            flex: none;
            padding: 3px;
            border-radius: 999px;
            background: rgba(99, 102, 241, .35);
            stroke: #c7d2fe;
        }
        .brand small { color: rgba(232, 235, 255, .5); font-size: 13px; }

        /* ---------- Panel form (kanan) ---------- */
        .panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 24px;
        }
        .card { width: 100%; max-width: 400px; }
        .m-logo { display: none; margin-bottom: 28px; }

        .card h1 {
            font-size: 26px;
            font-weight: 650;
            letter-spacing: -.02em;
        }
        .sub { color: var(--muted); font-size: 15px; margin: 8px 0 28px; }

        .alert {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid var(--danger-border);
            background: var(--danger-bg);
            color: var(--danger);
            font-size: 14px;
            margin-bottom: 18px;
        }
        .alert svg { width: 18px; height: 18px; flex: none; margin-top: 1px; }

        .field { margin-bottom: 16px; }
        .field label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 6px;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--input-bg);
            color: var(--text);
            font: inherit;
            font-size: 15px;
            transition: border-color .15s, box-shadow .15s;
        }
        input::placeholder { color: var(--muted); opacity: .7; }
        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--ring);
        }
        input.invalid { border-color: var(--danger); }

        .pw { position: relative; }
        .pw input { padding-right: 46px; }
        .toggle {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
        }
        .toggle:hover { background: rgba(128, 128, 128, .15); color: var(--text); }
        .toggle:focus-visible { outline: none; box-shadow: 0 0 0 3px var(--ring); }
        .toggle svg { width: 18px; height: 18px; }
        .toggle .i-off { display: none; }
        .toggle.on .i-on { display: none; }
        .toggle.on .i-off { display: block; }

        .row { display: flex; align-items: center; margin: 4px 0 20px; }
        .check {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--muted);
            cursor: pointer;
            user-select: none;
        }
        .check input { width: 16px; height: 16px; accent-color: var(--primary); cursor: pointer; }

        .submit {
            width: 100%;
            height: 46px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: none;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font: inherit;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, transform .05s;
        }
        .submit:hover { background: var(--primary-hover); }
        .submit:active { transform: translateY(1px); }
        .submit:focus-visible { outline: none; box-shadow: 0 0 0 4px var(--ring); }
        .submit:disabled { cursor: progress; opacity: .85; }
        .spinner {
            display: none;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, .4);
            border-top-color: #fff;
            animation: spin .7s linear infinite;
        }
        .submit.loading .spinner { display: inline-block; }
        @keyframes spin { to { transform: rotate(360deg); } }
        @media (prefers-reduced-motion: reduce) {
            .spinner { animation-duration: 2s; }
            * { transition: none !important; }
        }

        .foot {
            margin-top: 28px;
            text-align: center;
            font-size: 13px;
            color: var(--muted);
        }

        @media (max-width: 900px) {
            .shell { grid-template-columns: 1fr; }
            .brand { display: none; }
            .m-logo { display: flex; }
            input[type="text"], input[type="password"] { font-size: 16px; }
        }
    </style>
</head>
<body>
<div class="shell">

    <aside class="brand">
        <div class="logo">
            <span class="logo-mark">
                <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><path d="M6 18v-5M12 18V9M18 18V5"/></svg>
            </span>
            <span>Personal Capability OS</span>
        </div>

        <div>
            <h2>Ruang kerja pribadi untuk mengembangkan kemampuanmu.</h2>
            <p class="lead">Kelola proyek, catatan, dan pemakaian AI dalam satu tempat yang terkontrol.</p>
            <ul class="points">
                <li><svg viewBox="0 0 24 24" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Proyek, tugas, dan memori terpusat</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Gateway AI dengan anggaran token terkontrol</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Dirancang untuk mengukur kemajuan dari waktu ke waktu</li>
            </ul>
        </div>

        <small>&copy; {{ date('Y') }} Personal Capability OS</small>
    </aside>

    <main class="panel">
        <div class="card">
            <div class="logo m-logo">
                <span class="logo-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><path d="M6 18v-5M12 18V9M18 18V5"/></svg>
                </span>
                <span>Personal Capability OS</span>
            </div>

            <h1>Masuk</h1>
            <p class="sub">Gunakan email dan kata sandi akunmu.</p>

            @if ($errors->any())
                <div class="alert" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" id="login-form" novalidate>
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="text" inputmode="email" autocomplete="username"
                           placeholder="nama@contoh.com" value="{{ old('email') }}" required
                           class="{{ $errors->has('email') ? 'invalid' : '' }}"
                           {{ old('email') ? '' : 'autofocus' }}>
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <div class="pw">
                        <input id="password" name="password" type="password" autocomplete="current-password"
                               placeholder="••••••••" required
                               class="{{ $errors->has('password') ? 'invalid' : '' }}"
                               {{ old('email') ? 'autofocus' : '' }}>
                        <button type="button" class="toggle" id="toggle-pw" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <svg class="i-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="i-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19C5 19 1 12 1 12a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.1 9.1 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <div class="row">
                    <label class="check">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                </div>

                <button type="submit" class="submit" id="submit-btn">
                    <span class="spinner" aria-hidden="true"></span>
                    <span>Masuk</span>
                </button>
            </form>

            <p class="foot">Akses pribadi &middot; Personal Capability OS</p>
        </div>
    </main>

</div>

<script>
    (function () {
        var form = document.getElementById('login-form');
        var btn = document.getElementById('submit-btn');
        var pw = document.getElementById('password');
        var tg = document.getElementById('toggle-pw');

        tg.addEventListener('click', function () {
            var show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            tg.classList.toggle('on', show);
            tg.setAttribute('aria-pressed', show ? 'true' : 'false');
            tg.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });

        form.addEventListener('submit', function () {
            btn.classList.add('loading');
            btn.disabled = true;
        });

        window.addEventListener('pageshow', function (e) {
            if (e.persisted) {
                btn.classList.remove('loading');
                btn.disabled = false;
            }
        });
    })();
</script>
</body>
</html>
