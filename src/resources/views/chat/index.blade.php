<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Chat — Personal Capability OS</title>
    <style>
        :root {
            /* Satu palet hangat untuk sidebar dan area chat */
            --bg: #f7f6f2;
            --side: #f7f6f2;
            --side-border: #e8e3d9;
            --side-border-strong: #d8d1c4;
            --side-text: #2b2824;
            --side-muted: #857d71;
            --side-hover: rgba(43, 40, 36, .055);
            --side-active: rgba(43, 40, 36, .09);
            --side-card: #fffefb;
            --side-card-hover: #f2efe8;
            --side-accent: #c2684a;
            --side-accent-strong: #a9553a;
            --side-ring: rgba(194, 104, 74, .22);
            --text: #2b2824;
            --muted: #857d71;
            --border: #e8e3d9;
            --input-bg: #fffefb;
            --primary: #c2684a;
            --primary-hover: #a9553a;
            --ring: rgba(194, 104, 74, .22);
            --user-bg: #b96246;
            --user-text: #fffaf6;
            --code-bg: #2b2824;
            --code-text: #eee8de;
            --inline-code: #ece7dd;
            --danger: #a84232;
            --danger-bg: #fbeeea;
            --danger-border: #e8c4b8;
            --hover: rgba(43, 40, 36, .055);
            --ai-bg: #fffefb;
            --shadow: 0 10px 30px rgba(60, 50, 38, .08);
            --shadow-sm: 0 2px 10px rgba(60, 50, 38, .05);
            --accent-gradient: linear-gradient(135deg, #c2684a, #a9553a);
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #1f1e1b;
                --side: #1f1e1b;
                --side-border: #322f2a;
                --side-border-strong: #46413a;
                --side-text: #ece7dd;
                --side-muted: #9c9589;
                --side-hover: rgba(255, 255, 255, .055);
                --side-active: rgba(255, 255, 255, .09);
                --side-card: #262420;
                --side-card-hover: #2e2c27;
                --side-accent: #d98362;
                --side-accent-strong: #e59a7c;
                --side-ring: rgba(217, 131, 98, .28);
                --text: #ece7dd;
                --muted: #a39b8e;
                --border: #322f2a;
                --input-bg: #262420;
                --primary: #d98362;
                --primary-hover: #e59a7c;
                --ring: rgba(217, 131, 98, .28);
                --user-bg: #b96a4e;
                --user-text: #fffaf6;
                --code-bg: #171614;
                --code-text: #e8e2d8;
                --inline-code: #322f2a;
                --danger: #f0a196;
                --danger-bg: #331c18;
                --danger-border: #5e3027;
                --hover: rgba(255, 255, 255, .06);
                --ai-bg: #262420;
                --shadow: 0 12px 34px rgba(0, 0, 0, .35);
                --shadow-sm: 0 2px 12px rgba(0, 0, 0, .22);
                --accent-gradient: linear-gradient(135deg, #d98362, #b8684a);
            }
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
            line-height: 1.55;
            overflow: hidden;
        }
        button, select, textarea { font: inherit; color: inherit; }

        .app { display: flex; height: 100vh; height: 100dvh; }

        /* ---------- Sidebar (referensi Claude desktop) ---------- */
        .side {
            --side-w: 292px;
            width: var(--side-w);
            flex: none;
            display: flex;
            flex-direction: column;
            background: var(--side);
            color: var(--side-text);
            border-right: 1px solid var(--side-border);
            transition: margin-left .24s cubic-bezier(.4, 0, .2, 1);
        }
        @media (min-width: 801px) {
            .app.side-collapsed .side { margin-left: calc(var(--side-w) * -1); }
        }
        .side-head { padding: 18px 14px 8px; display: flex; flex-direction: column; gap: 10px; }
        .brand-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .logo-mark {
            width: 32px; height: 32px; border-radius: 10px; flex: none;
            background: linear-gradient(145deg, var(--side-accent), var(--side-accent-strong));
            display: grid; place-items: center;
            box-shadow: 0 2px 8px rgba(180, 92, 62, .28), inset 0 1px 0 rgba(255, 255, 255, .22);
        }
        .logo-mark svg { width: 17px; height: 17px; }
        .brand-text { display: flex; flex-direction: column; min-width: 0; line-height: 1.25; }
        .brand-name {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 15.5px; font-weight: 600; letter-spacing: -.015em;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .brand-sub { font-size: 11px; color: var(--side-muted); letter-spacing: .02em; }
        .collapse-btn {
            width: 28px; height: 28px; flex: none; border: 0; border-radius: 8px;
            background: transparent; color: var(--side-muted); cursor: pointer;
            display: grid; place-items: center;
            transition: background .15s, color .15s;
        }
        .collapse-btn:hover { background: var(--side-hover); color: var(--side-text); }
        .collapse-btn svg { width: 17px; height: 17px; }
        .new-btn {
            width: 100%; height: 40px; padding: 0 12px;
            display: flex; align-items: center; gap: 8px;
            border: 1px solid var(--side-border); border-radius: 12px;
            background: var(--side-card); color: var(--side-text);
            cursor: pointer; font-weight: 550; font-size: 13.5px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .03);
            transition: background .15s, border-color .15s, box-shadow .15s;
        }
        .new-btn svg { width: 16px; height: 16px; color: var(--side-accent); flex: none; }
        .new-btn:hover { background: var(--side-card-hover); border-color: var(--side-border-strong); box-shadow: 0 2px 6px rgba(0, 0, 0, .05); }
        .new-btn:focus-visible { outline: none; border-color: var(--side-accent); box-shadow: 0 0 0 3px var(--side-ring); }
        .project-box { display: flex; flex-direction: column; gap: 6px; }
        .side-label {
            padding: 2px 4px 0; font-size: 11px; font-weight: 650;
            letter-spacing: .07em; text-transform: uppercase; color: var(--side-muted);
        }
        .project-picker {
            width: 100%; height: 36px; margin: 0; padding: 0 30px 0 10px;
            border: 1px solid var(--side-border); border-radius: 10px;
            background-color: var(--side-card); color: var(--side-text);
            font-size: 13px; cursor: pointer;
            appearance: none; -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23857d71' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 10px center;
            text-overflow: ellipsis;
            transition: border-color .15s, box-shadow .15s;
        }
        .project-picker:hover { border-color: var(--side-border-strong); }
        .project-picker:focus { outline: none; border-color: var(--side-accent); box-shadow: 0 0 0 3px var(--side-ring); }
        .project-picker:disabled { opacity: .5; cursor: not-allowed; }
        .project-actions { display: flex; gap: 4px; }
        .project-actions button, .project-new {
            height: 28px; padding: 0 8px; border: 0; border-radius: 8px;
            background: transparent; color: var(--side-muted); cursor: pointer;
            font-size: 12px; text-align: center;
            transition: background .15s, color .15s;
        }
        .project-actions button { flex: 1; }
        .project-new { width: 100%; display: flex; align-items: center; gap: 6px; text-align: left; padding: 0 10px; }
        .project-new svg { width: 13px; height: 13px; flex: none; }
        .project-actions button:not(:disabled):hover, .project-new:hover { background: var(--side-hover); color: var(--side-text); }
        .project-actions button:disabled { opacity: .4; cursor: default; }
        .tasks { margin: 0; border: 1px solid var(--side-border); border-radius: 10px; background: var(--side-card); font-size: 12.5px; overflow: hidden; }
        .tasks summary {
            cursor: pointer; padding: 8px 10px; color: var(--side-muted); user-select: none;
            list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 8px;
        }
        .tasks summary::-webkit-details-marker { display: none; }
        .tasks summary::after {
            content: ''; width: 6px; height: 6px; flex: none;
            border-right: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor;
            transform: rotate(-45deg); transition: transform .15s; opacity: .8;
        }
        .tasks[open] summary { border-bottom: 1px solid var(--side-border); color: var(--side-text); }
        .tasks[open] summary::after { transform: rotate(45deg); }
        .tasks-list { max-height: 190px; overflow-y: auto; padding: 4px; }
        .task { display: flex; align-items: center; gap: 6px; padding: 4px 6px; border-radius: 7px; }
        .task:hover { background: var(--side-hover); }
        .task .tbadge { font-size: 10.5px; color: var(--side-muted); border: 1px solid var(--side-border); border-radius: 999px; padding: 1px 7px; white-space: nowrap; }
        .tasks-link { display: block; padding: 4px 10px 8px; font-size: 12px; color: var(--side-muted); text-decoration: none; }
        .tasks-link:hover { color: var(--side-accent); }
        .task .tt { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .task.done .tt { text-decoration: line-through; color: var(--side-muted); }
        .task .tdel { border: none; background: transparent; color: var(--side-muted); cursor: pointer; width: 22px; height: 22px; border-radius: 6px; font-size: 15px; line-height: 1; }
        .task .tdel:hover { color: var(--danger); background: var(--side-hover); }
        .task-new {
            display: block; width: calc(100% - 12px); margin: 2px 6px 6px; padding: 6px 8px;
            border: 1px solid var(--side-border); border-radius: 8px;
            background: transparent; font-size: 12.5px; color: var(--side-text);
            font-family: inherit;
        }
        .task-new::placeholder { color: var(--side-muted); }
        .task-new:focus { outline: none; border-color: var(--side-accent); box-shadow: 0 0 0 3px var(--side-ring); background: var(--side); }
        .tasks-empty { color: var(--side-muted); padding: 6px 8px; font-size: 12px; }
        .list {
            flex: 1; overflow-y: auto; padding: 4px 8px 10px;
            scrollbar-width: thin; scrollbar-color: var(--side-border-strong) transparent;
        }
        .list::-webkit-scrollbar { width: 8px; }
        .list::-webkit-scrollbar-track { background: transparent; }
        .list::-webkit-scrollbar-thumb { background: transparent; border-radius: 999px; border: 2px solid transparent; background-clip: padding-box; }
        .list:hover::-webkit-scrollbar-thumb { background: var(--side-border-strong); background-clip: padding-box; }
        .group { margin: 4px 0 12px; }
        .group .group { margin: 2px 0 8px; }
        .group-title {
            padding: 8px 10px 4px; color: var(--side-muted);
            font-size: 11px; font-weight: 650; text-transform: uppercase; letter-spacing: .07em;
        }
        .group-title.project {
            display: flex; justify-content: space-between; align-items: center;
            text-transform: none; letter-spacing: 0; font-size: 12.5px; font-weight: 550;
            padding: 4px 6px 4px 10px;
        }
        .group-title.project button {
            border: 0; background: transparent; color: inherit; cursor: pointer;
            font: inherit; text-align: left; display: inline-flex; align-items: center; gap: 6px;
            padding: 3px 0; border-radius: 6px; min-width: 0;
        }
        .group-title.project button::before {
            content: ''; width: 6px; height: 6px; flex: none;
            border-right: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor;
            transform: rotate(45deg); transition: transform .15s; opacity: .65;
        }
        .project-group.collapsed .group-title.project button::before { transform: rotate(-45deg); }
        .group-title.project button:hover { color: var(--side-text); }
        .project-chats[hidden] { display: none; }
        .item {
            display: flex; align-items: center; gap: 6px;
            padding: 8px 10px; border-radius: 10px; cursor: pointer;
            font-size: 13.5px; color: var(--side-text); line-height: 1.35;
            transition: background .12s ease;
        }
        .item:hover { background: var(--side-hover); }
        .item.active { background: var(--side-active); font-weight: 600; }
        .item .t { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .item-actions { display: none; align-items: center; gap: 1px; flex: none; }
        .item:hover .item-actions, .item.active .item-actions { display: flex; }
        .item-actions button {
            border: 0; background: transparent; cursor: pointer; color: var(--side-muted);
            width: 23px; height: 23px; padding: 0; border-radius: 6px;
            display: grid; place-items: center; line-height: 1;
            transition: background .12s, color .12s;
        }
        .item-actions button svg { width: 13.5px; height: 13.5px; }
        .item-actions button:hover { color: var(--side-text); background: var(--side-active); }
        .item-actions .delete:hover { color: var(--danger); }
        .empty-list { color: var(--side-muted); font-size: 12.5px; padding: 4px 10px 8px; }
        .side-foot {
            padding: 10px 10px 12px; border-top: 1px solid var(--side-border);
            display: flex; flex-direction: column; gap: 2px;
        }
        .side-foot a, .side-foot button {
            display: flex; align-items: center; gap: 9px; width: 100%;
            padding: 7px 10px; border: 0; border-radius: 9px;
            background: none; color: var(--side-muted); text-decoration: none;
            cursor: pointer; font-size: 13px; text-align: left;
            transition: background .12s, color .12s;
        }
        .side-foot a svg, .side-foot button svg { width: 15px; height: 15px; flex: none; opacity: .85; }
        .side-foot a:hover, .side-foot button:hover { background: var(--side-hover); color: var(--side-text); }
        .side-foot form { margin: 4px 0 0; padding-top: 4px; border-top: 1px solid var(--side-border); }
        .side-foot form button:hover { color: var(--danger); }

        /* ---------- Main ---------- */
        .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .top {
            height: 54px; flex: none; display: flex; align-items: center; gap: 12px;
            padding: 0 18px; border-bottom: 1px solid var(--border);
        }
        .menu-btn, .reopen-btn {
            display: none; width: 34px; height: 34px; border-radius: 8px; border: none;
            background: transparent; color: var(--muted); cursor: pointer; font-size: 20px;
        }
        .menu-btn:hover, .reopen-btn:hover { background: var(--hover); color: var(--text); }
        .reopen-btn svg { width: 18px; height: 18px; }
        @media (min-width: 801px) {
            .app.side-collapsed .reopen-btn { display: grid; place-items: center; }
        }
        .top .title { flex: 1; font-weight: 600; font-size: 15px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .chip {
            font-size: 12px; color: var(--muted); border: 1px solid var(--border);
            border-radius: 999px; padding: 3px 10px; white-space: nowrap; max-width: 46%;
            overflow: hidden; text-overflow: ellipsis;
        }
        .chip:empty { display: none; }

        .scroll { flex: 1; overflow-y: auto; scroll-behavior: smooth; }
        .thread { width: 100%; max-width: 1080px; margin: 0 auto; padding: 28px 32px 16px; }

        .welcome { text-align: center; padding: 14vh 10px 0; }
        .welcome h2 { font-size: 28px; font-weight: 650; letter-spacing: -.02em; margin-bottom: 10px; }
        .welcome p { color: var(--muted); max-width: 520px; margin: 0 auto; font-size: 15px; }

        .msg { margin-bottom: 24px; display: flex; flex-direction: column; }
        .msg.user { align-items: flex-end; }
        .msg.user .bubble {
            background: var(--user-bg); color: var(--user-text);
            padding: 11px 16px; border-radius: 18px 18px 6px 18px;
            max-width: 78%; white-space: pre-wrap; word-wrap: break-word;
            font-size: 15px; line-height: 1.6;
            box-shadow: 0 6px 16px rgba(185, 98, 70, .22);
        }
        .msg.user .edit-message { align-self: flex-end; margin: 0 2px 4px; border: 0; background: transparent; color: var(--muted); cursor: pointer; font-size: 12px; }
        .msg.user .edit-message:hover { color: var(--primary); text-decoration: underline; }
        .msg.ai .bubble {
            background: var(--ai-bg); border: 1px solid var(--border);
            border-radius: 18px 18px 18px 6px; padding: 15px 20px;
            box-shadow: var(--shadow-sm);
            font-size: 15.5px; line-height: 1.68; word-wrap: break-word; max-width: 100%;
        }
        .meta { font-size: 12px; color: var(--muted); margin-top: 7px; padding-left: 4px; }

        .md p { margin-bottom: 12px; }
        .md p:last-child { margin-bottom: 0; }
        .md ul, .md ol { margin: 0 0 12px 22px; }
        .md li { margin-bottom: 4px; }
        .md h4 { font-size: 15px; margin: 14px 0 8px; }
        .md code {
            background: var(--inline-code); padding: 1px 6px; border-radius: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 13.5px;
        }
        .code { position: relative; margin: 0 0 12px; }
        .code pre {
            background: var(--code-bg); color: var(--code-text);
            padding: 40px 16px 14px; border-radius: 10px; overflow-x: auto;
            white-space: pre-wrap; overflow-wrap: anywhere; word-break: break-word;
            font-size: 13.5px; line-height: 1.5;
        }
        .code pre code { background: none; padding: 0; color: inherit; font-size: inherit; }
        .copy {
            position: absolute; top: 8px; right: 8px; font-size: 12px;
            background: rgba(255, 255, 255, .1); color: var(--code-text); border: none;
            border-radius: 6px; padding: 3px 9px; cursor: pointer;
        }
        .copy:hover { background: rgba(255, 255, 255, .22); }

        .switch {
            align-self: center; font-size: 12.5px; color: var(--muted);
            border: 1px dashed var(--border); border-radius: 999px; padding: 4px 14px;
            margin: 2px 0 22px; text-align: center;
        }

        .typing { display: inline-flex; gap: 5px; padding: 6px 0; }
        .typing span {
            width: 7px; height: 7px; border-radius: 50%; background: var(--muted);
            animation: blink 1.2s infinite ease-in-out;
        }
        .typing span:nth-child(2) { animation-delay: .2s; }
        .typing span:nth-child(3) { animation-delay: .4s; }
        @keyframes blink { 0%, 80%, 100% { opacity: .25; } 40% { opacity: 1; } }

        /* ---------- Composer ---------- */
        .composer { flex: none; padding: 8px 32px 20px; }
        .composer-inner { width: 100%; max-width: 1080px; margin: 0 auto; }
        .error {
            display: flex; gap: 10px; align-items: flex-start;
            border: 1px solid var(--danger-border); background: var(--danger-bg); color: var(--danger);
            border-radius: 10px; padding: 10px 14px; font-size: 14px; margin-bottom: 10px;
        }
        .error[hidden] { display: none; }
        .edit-banner { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 8px; padding: 8px 12px; border: 1px solid var(--border); border-radius: 9px; color: var(--muted); font-size: 13px; }
        .edit-banner[hidden] { display: none; }
        .edit-banner button { border: 0; background: transparent; color: var(--primary); cursor: pointer; }
        .box {
            display: flex; flex-direction: column; gap: 10px;
            border: 1px solid var(--border); background: var(--input-bg);
            border-radius: 18px; padding: 12px 14px 10px;
            box-shadow: var(--shadow);
            transition: border-color .15s, box-shadow .15s;
        }
        .box:focus-within { border-color: var(--primary); box-shadow: 0 0 0 4px var(--ring), var(--shadow); }
        .box-main { display: flex; align-items: flex-start; gap: 10px; }
        .box-main textarea { flex: 1; min-width: 0; }
        .box-main .attach-main { margin-top: 1px; }
        textarea {
            width: 100%; border: none; outline: none; resize: none; background: transparent;
            font-size: 15px; line-height: 1.55; max-height: 200px; padding: 2px 0;
        }
        textarea::placeholder { color: var(--muted); opacity: .8; }
        .box-bar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .box-tools { display: flex; align-items: center; gap: 8px; min-width: 0; flex-wrap: wrap; }
        .box-actions { display: flex; align-items: center; gap: 6px; margin-left: auto; }
        .box select {
            border: 1px solid var(--border); background: var(--input-bg); border-radius: 999px;
            height: 32px; padding: 0 11px; font-size: 12.5px; color: var(--muted); cursor: pointer;
            transition: border-color .15s, color .15s, background .15s;
        }
        .box select:hover:not(:disabled) { border-color: var(--primary); color: var(--text); }
        .box select:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px var(--ring); }
        select#model { max-width: 220px; text-overflow: ellipsis; }
        .box select:disabled { opacity: .5; cursor: not-allowed; }
        .icon-btn {
            width: 36px; height: 36px; display: grid; place-items: center; flex: none;
            border: 1px solid var(--border); border-radius: 50%;
            background: transparent; color: var(--muted); cursor: pointer;
            transition: background .15s, color .15s, border-color .15s, transform .15s, box-shadow .15s;
        }
        .icon-btn svg { width: 17px; height: 17px; }
        .icon-btn:hover:not(:disabled) {
            color: var(--primary); border-color: var(--primary); background: var(--hover);
            transform: translateY(-1px); box-shadow: var(--shadow-sm);
        }
        .icon-btn:active:not(:disabled) { transform: translateY(0); }
        .icon-btn:focus-visible { outline: none; box-shadow: 0 0 0 3px var(--ring); }
        .icon-btn:disabled { opacity: .4; cursor: not-allowed; }
        .send {
            height: 36px; padding: 0 16px; display: inline-flex; align-items: center; justify-content: center; gap: 7px;
            border: none; border-radius: 999px;
            background: var(--accent-gradient); color: #fffaf6; font-weight: 600; font-size: 13.5px; cursor: pointer;
            box-shadow: 0 4px 14px rgba(185, 98, 70, .28);
            transition: transform .15s, box-shadow .15s, filter .15s;
        }
        .send svg { width: 15px; height: 15px; }
        .send:hover:not(:disabled) { filter: brightness(1.08); transform: translateY(-1px); box-shadow: 0 6px 18px rgba(185, 98, 70, .36); }
        .send:active:not(:disabled) { transform: translateY(0); }
        .send:focus-visible { outline: none; box-shadow: 0 0 0 3px var(--ring); }
        .send:disabled { opacity: .55; cursor: progress; transform: none; box-shadow: none; }
        .hint { text-align: center; font-size: 12px; color: var(--muted); margin-top: 8px; }

        .ctx {
            display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
            font-size: 12.5px; color: var(--muted); margin-bottom: 8px;
        }
        .linkbtn { background: none; border: none; color: var(--primary); cursor: pointer; padding: 0; font-size: 12.5px; }
        .linkbtn:hover { text-decoration: underline; }
        .ctx label { display: inline-flex; align-items: center; gap: 6px; cursor: pointer; user-select: none; }
        .ctx input { accent-color: var(--primary); }
        .ctxpanel {
            border: 1px solid var(--border); border-radius: 10px; background: var(--ai-bg);
            padding: 10px 14px; margin-bottom: 10px; font-size: 13px; max-height: 220px; overflow: auto;
        }
        .ctxpanel[hidden] { display: none; }
        .ctxpanel h5 { font-size: 11.5px; color: var(--muted); margin: 8px 0 4px; text-transform: uppercase; letter-spacing: .04em; }
        .ctxpanel h5:first-child { margin-top: 0; }
        .ctxpanel li { margin-left: 18px; margin-bottom: 3px; }
        .ctxpanel .foot { margin-top: 8px; color: var(--muted); font-size: 12px; }
        .ctxpanel a { color: var(--primary); }


        .file-tools { margin-bottom: 10px; border: 1px solid var(--border); border-radius: 10px; padding: 10px; background: var(--ai-bg); }
        .file-tools summary { cursor: pointer; font-size: 13px; font-weight: 600; }
        .file-row { display: flex; gap: 8px; margin-top: 9px; }
        .file-row input { flex: 1; min-width: 0; border: 1px solid var(--border); border-radius: 7px; padding: 7px 9px; background: var(--input-bg); color: var(--text); }
        .file-row button { border: 1px solid var(--border); border-radius: 7px; padding: 6px 10px; background: var(--bg); cursor: pointer; }
        .file-editor { width: 100%; min-height: 180px; max-height: 360px; margin-top: 9px; padding: 10px; border: 1px solid var(--border); border-radius: 7px; background: var(--input-bg); color: var(--text); font: 13px/1.5 ui-monospace, monospace; }
        .file-status { color: var(--muted); font-size: 12px; margin-top: 6px; }
        .file-tools button:disabled { opacity: .5; cursor: not-allowed; }
        .scrim { display: none; }

        /* ---------- Lampiran chat ---------- */
        .attachments {
            display: flex; flex-direction: column; flex-wrap: nowrap; gap: 6px;
            flex: none; max-width: 260px; max-height: 170px; overflow-y: auto;
            border: 1px dashed var(--border); border-radius: 12px; padding: 6px; background: var(--ai-bg);
        }
        .attachments[hidden] { display: none; }
        .att-chip {
            display: flex; align-items: center; gap: 8px; width: 100%; max-width: 100%;
            border: 1px solid var(--border); border-radius: 10px; padding: 6px 8px;
            background: var(--input-bg); font-size: 12.5px;
        }
        .att-chip img { width: 38px; height: 38px; object-fit: cover; border-radius: 6px; flex: none; }
        .att-chip .att-icon { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 6px; background: var(--hover); font-size: 17px; flex: none; }
        .att-chip .att-info { min-width: 0; display: flex; flex-direction: column; line-height: 1.3; }
        .att-chip .att-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 500; }
        .att-chip .att-meta { color: var(--muted); font-size: 11px; }
        .att-chip button { border: 0; background: transparent; color: var(--muted); cursor: pointer; font-size: 16px; line-height: 1; padding: 2px 3px; flex: none; }
        .att-chip button:hover { color: var(--danger); }
        .msg.user .user-row { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: flex-end; gap: 10px; max-width: 100%; }
        .msg-attachments { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; justify-content: flex-end; max-width: 78%; }
        .msg.user .user-row .msg-attachments { margin-top: 0; max-width: 44%; }
        .msg-att {
            display: inline-flex; align-items: center; gap: 6px; max-width: 260px;
            padding: 6px 10px; border: 1px solid var(--border); border-radius: 10px;
            background: var(--ai-bg); color: var(--text); font-size: 12.5px; text-decoration: none;
        }
        .msg-att:hover { border-color: var(--primary); }
        .msg-att .att-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .msg-att-img { padding: 0; overflow: hidden; background: transparent; }
        .msg-att-img img { display: block; max-width: 220px; max-height: 220px; object-fit: contain; border-radius: 9px; }
        .box input[type="file"] { display: none; }

        @media (max-width: 800px) {
            .side {
                position: fixed; z-index: 20; inset: 0 auto 0 0; transform: translateX(-100%);
                transition: transform .22s cubic-bezier(.4, 0, .2, 1); width: var(--side-w);
                box-shadow: 0 0 40px rgba(0, 0, 0, .18);
            }
            .side.open { transform: none; }
            .collapse-btn { display: none; }
            .scrim.show { display: block; position: fixed; inset: 0; z-index: 10; background: rgba(0, 0, 0, .45); }
            .menu-btn { display: block; }
            .reopen-btn { display: none; }
            .chip { display: none; }
            textarea { font-size: 16px; }
            .hint { display: none; }
            .thread { padding: 20px 14px 12px; }
            .composer { padding: 8px 12px 14px; }
            .box { border-radius: 16px; padding: 10px 12px 8px; }
            .box-main { flex-wrap: wrap; gap: 8px; }
            .attachments { order: 3; flex-direction: row; flex-wrap: wrap; max-width: 100%; width: 100%; max-height: none; }
            .att-chip { width: auto; max-width: 100%; }
            .msg.user .user-row .msg-attachments { max-width: 60%; }
            .msg.user .bubble { max-width: 88%; }
            select#model { max-width: 150px; }
            .box .send-label { display: none; }
            .box .send { width: 36px; padding: 0; }
        }
        @media (prefers-reduced-motion: reduce) { .typing span { animation: none; opacity: .6; } * { transition: none !important; } }
    </style>
</head>
<body>
<div class="app">

    <aside class="side" id="side">
        <div class="side-head">
            <div class="brand-row">
                <div class="brand">
                    <span class="logo-mark"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"><path d="M6 18v-5M12 18V9M18 18V5"/></svg></span>
                    <span class="brand-text">
                        <span class="brand-name">Personal Capability OS</span>
                        <span class="brand-sub">Ruang kerja AI</span>
                    </span>
                </div>
                <button type="button" class="collapse-btn" id="side-collapse" title="Ciutkan sidebar" aria-label="Ciutkan sidebar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/><path d="m14 10-2 2 2 2"/></svg>
                </button>
            </div>
            <button type="button" class="new-btn" id="new-chat">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <span>Percakapan baru</span>
            </button>
            <div class="project-box">
                <label class="side-label" for="project-picker">Proyek</label>
                <select class="project-picker" id="project-picker" aria-label="Proyek untuk percakapan baru">
                    <option value="">Chat umum (tanpa proyek)</option>
                </select>
                <div class="project-actions">
                    <button type="button" id="project-edit" disabled>Edit proyek</button>
                    <button type="button" id="project-delete" disabled>Hapus proyek</button>
                </div>
                <button type="button" class="project-new" id="project-new">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Buat proyek
                </button>
            </div>
            <details class="tasks" id="tasks" hidden>
                <summary id="tasks-summary">Tugas proyek</summary>
                <div class="tasks-list" id="tasks-list"></div>
                <input type="text" class="task-new" id="task-new" maxlength="255" placeholder="Tugas baru, lalu Enter" autocomplete="off">
                <a href="/tasks" class="tasks-link">Mulai timer &amp; kelola di halaman Tugas &rarr;</a>
            </details>
        </div>
        <div class="list" id="list"></div>
        <div class="side-foot">
            <a href="/tasks">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><path d="m8 12 3 3 5-6"/></svg>
                Tugas
            </a>
            <a href="/memory">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                Memori
            </a>
            <a href="/ai-dashboard">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                Dashboard AI
            </a>
            <a href="/ai-settings">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2.2"/><circle cx="15" cy="12" r="2.2"/><circle cx="8" cy="18" r="2.2"/></svg>
                Pengaturan AI
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>
    <div class="scrim" id="scrim"></div>

    <main class="main">
        <header class="top">
            <button type="button" class="menu-btn" id="menu" aria-label="Buka daftar percakapan">&#9776;</button>
            <button type="button" class="reopen-btn" id="side-reopen" aria-label="Tampilkan sidebar" title="Tampilkan sidebar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16"/><path d="m13 10 2 2-2 2"/></svg>
            </button>
            <div class="title" id="title">Percakapan baru</div>
            <div class="chip" id="chip"></div>
        </header>

        <div class="scroll" id="scroll"><div class="thread" id="thread"></div></div>

        <div class="composer">
            <div class="composer-inner">
                <div class="error" id="error" hidden></div>
                <div class="edit-banner" id="edit-banner" hidden><span>Pesan sedang diedit. Mengirim akan mengganti jawaban dan menghapus pesan setelahnya.</span><button type="button" id="cancel-edit">Batal</button></div>
                <div class="ctx">
                    <button type="button" class="linkbtn" id="ctx-btn" title="Lihat memori yang dikirim ke model">Konteks: ...</button>
                    <label title="Jika dinyalakan, memori Personal dan Aktivitas ikut dikirim ke provider AI yang menjawab">
                        <input type="checkbox" id="ctx-personal"> Sertakan memori personal &amp; aktivitas
                    </label>
                    <label title="Jika dinyalakan, AI boleh membaca/mencari file proyek dan mengendalikan browser desktop lewat tool PCOS; isi file dan halaman yang dibaca ikut terkirim ke provider AI yang menjawab">
                        <input type="checkbox" id="use-tools"> Izinkan AI memakai tools (file proyek &amp; browser)
                    </label>
                </div>
                <div class="ctxpanel" id="ctx-panel" hidden></div>

                <details class="file-tools" id="file-tools">
                    <summary>Baca / edit file proyek</summary>
                    <div class="file-row">
                        <input id="file-path" type="text" placeholder="Path relatif, contoh: app/Services/Example.php" autocomplete="off">
                        <button type="button" id="file-read">Baca</button>
                    </div>
                    <textarea id="file-content" class="file-editor" placeholder="Isi file akan tampil di sini setelah dibaca..." spellcheck="false" hidden></textarea>
                    <div class="file-row">
                        <button type="button" id="file-apply" disabled>Terapkan perubahan</button>
                        <button type="button" id="file-discard" disabled>Batalkan edit</button>
                    </div>
                    <div class="file-status" id="file-status">File hanya dapat diubah setelah dibaca dan disetujui melalui tombol Terapkan perubahan.</div>
                </details>
                <div class="box">
                    <div class="box-main">
                        <button type="button" class="icon-btn attach-main" id="attach-btn" title="Tambah gambar atau dokumen (maks. 5 file, 10 MB/file)" aria-label="Lampirkan gambar atau dokumen">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.4 11.1-8.8 8.8a5 5 0 0 1-7.1-7.1l8.9-8.9a3.3 3.3 0 0 1 4.7 4.7l-8.8 8.8a1.7 1.7 0 0 1-2.4-2.4l8.1-8.1"/></svg>
                        </button>
                        <div class="attachments" id="attachments" hidden></div>
                        <textarea id="input" rows="1" placeholder="Tulis pesan..." autofocus></textarea>
                    </div>
                    <div class="box-bar">
                        <div class="box-tools">
                            <select id="model" title="Otomatis: OpenCode CLI diutamakan, fallback ke provider lain">
                                <option value="" selected>Otomatis</option>
                            </select>
                            <select id="task" title="Jenis tugas (dipakai mode Otomatis untuk memilih model)">
                                <option value="general">Umum</option>
                                <option value="coding">Coding</option>
                                <option value="analysis">Analisis</option>
                                <option value="summary">Ringkas</option>
                            </select>
                        </div>
                        <div class="box-actions">
                            <input type="file" id="attach-input" multiple accept="image/*,.pdf,.txt,.md,.markdown,.csv,.tsv,.json,.xml,.yaml,.yml,.html,.htm,.css,.js,.ts,.tsx,.jsx,.php,.py,.rb,.java,.sql,.log,.docx,.xlsx,.doc,.xls,.ppt,.pptx,.zip">
                            <button type="button" class="icon-btn" id="card-open" title="Kartu konteks proyek" aria-label="Kartu konteks proyek">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M7 9h10M7 13h10M7 17h6"/></svg>
                            </button>
                            <button type="button" class="icon-btn" id="create" title="Lihat versi lengkap sebelum dikirim" aria-label="Pratinjau konteks">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="2.8"/></svg>
                            </button>
                            <button type="button" class="send" id="send" title="Kirim" aria-label="Kirim">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                <span class="send-label">Kirim</span>
                            </button>
                        </div>
                    </div>
                </div>
                <div id="card-status" style="font-size:12px;color:var(--muted)"></div>
                <dialog id="card" style="margin:auto;width:min(640px,94vw);padding:14px;border:1px solid var(--border);border-radius:12px;background:var(--bg);color:var(--text)">
                    <div id="card-info" style="font-size:13px;color:var(--muted);margin-bottom:8px"></div>
                    <div id="card-fields" style="max-height:65vh;overflow:auto"></div>
                    <div style="display:flex;gap:8px;justify-content:flex-end">
                        <button type="button" class="send" id="card-undo" hidden>Batalkan perubahan AI</button>
                        <button type="button" class="send" id="card-close">Tutup</button>
                        <button type="button" class="send" id="card-save">Simpan</button>
                    </div>
                </dialog>
                <dialog id="preview" style="margin:auto;width:min(760px,94vw);padding:14px;border:1px solid var(--border);border-radius:12px;background:var(--bg);color:var(--text)">
                    <div id="preview-info" style="font-size:13px;color:var(--muted);margin-bottom:8px"></div>
                    <div id="preview-text" style="max-height:65vh;overflow:auto;margin-bottom:10px"></div>
                    <div style="display:flex;gap:8px;justify-content:flex-end">
                        <button type="button" class="send" id="preview-copy">Copy semua</button>
                        <button type="button" class="send" id="preview-copy-chat">Copy tanya jawab</button>
                        <button type="button" class="send" id="preview-close">Tutup</button>
                        <button type="button" class="send" id="preview-send">Kirim</button>
                    </div>
                </dialog>
                <div class="hint">Enter kirim &middot; Shift+Enter baris baru &middot; Klik ikon klip atau tempel (Ctrl+V) gambar/file ke kotak pesan untuk melampirkan otomatis &middot; Riwayat dikirim utuh ke model yang menjawab.</div>
            </div>
        </div>
    </main>
</div>

<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var state = { convs: [], projects: [], projectId: null, tasks: [], tasksFor: null, current: null, messages: [], sending: false, editMessageId: null, fileHash: null, fileOriginal: null, filePath: null, collapsedProjects: {}, pendingAttachments: [], uploading: 0 };
    var MAX_ATTACHMENTS = {{ (int) config('chat.attachments.max_files', 5) }};

    /* ---------- API ---------- */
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
                if (!r.ok) { throw new Error(j.message || ('Terjadi kesalahan (' + r.status + ').')); }
                return j;
            });
        });
    }

    /* ---------- Lampiran ---------- */
    function attSize(bytes) {
        if (bytes >= 1048576) { return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB'; }
        if (bytes >= 1024) { return Math.round(bytes / 1024) + ' KB'; }
        return bytes + ' B';
    }

    function attIcon(a) {
        if (a.kind === 'image') { return ''; }
        var ext = String(a.original_name || '').split('.').pop().toLowerCase();
        if (ext === 'pdf') { return '📕'; }
        if (ext === 'doc' || ext === 'docx') { return '📘'; }
        if (ext === 'xls' || ext === 'xlsx' || ext === 'csv') { return '📗'; }
        if (ext === 'ppt' || ext === 'pptx') { return '📙'; }
        return '📄';
    }

    function renderPending() {
        var box = $('attachments');
        var list = state.pendingAttachments;
        box.hidden = !list.length && !state.uploading;
        box.innerHTML = list.map(function (a) {
            var preview = a.kind === 'image'
                ? '<img src="' + esc(a.url) + '" alt="' + esc(a.original_name) + '">'
                : '<span class="att-icon">' + attIcon(a) + '</span>';
            return '<div class="att-chip">' + preview +
                '<span class="att-info"><span class="att-name" title="' + esc(a.original_name) + '">' + esc(a.original_name) + '</span>' +
                '<span class="att-meta">' + esc(attSize(a.size || 0)) + '</span></span>' +
                '<button type="button" data-remove-attachment="' + a.id + '" title="Hapus lampiran" aria-label="Hapus lampiran">&times;</button></div>';
        }).join('') + (state.uploading ? '<div class="att-chip"><span class="att-info"><span class="att-name">Mengunggah lampiran...</span></span></div>' : '');
    }

    function updateAttachBusy() {
        $('attach-btn').disabled = state.uploading > 0 || state.pendingAttachments.length >= MAX_ATTACHMENTS;
        if (state.uploading > 0) { $('send').disabled = true; }
        else if (!state.sending) { $('send').disabled = false; }
        renderPending();
    }

    function clearPendingAttachments() {
        state.pendingAttachments = [];
        renderPending();
        updateAttachBusy();
    }

    function uploadAttachmentFile(file) {
        if (state.pendingAttachments.length + state.uploading >= MAX_ATTACHMENTS) {
            showError('Maksimal ' + MAX_ATTACHMENTS + ' lampiran per pesan.');
            return;
        }
        state.uploading++;
        updateAttachBusy();
        var fd = new FormData();
        fd.append('file', file);
        if (state.current) { fd.append('conversation_id', state.current); }
        fetch('/api/chat/attachments', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        }).then(function (r) {
            if (r.status === 401) { window.location.href = '/login'; throw new Error('Sesi habis, silakan masuk lagi.'); }
            return r.json().catch(function () { return {}; }).then(function (j) {
                if (!r.ok) { throw new Error(j.message || ('Gagal mengunggah lampiran (' + r.status + ').')); }
                return j;
            });
        }).then(function (j) {
            state.pendingAttachments.push(j.data);
            hideError();
        }).catch(function (e) {
            showError(e.message);
        }).then(function () {
            state.uploading = Math.max(0, state.uploading - 1);
            updateAttachBusy();
        });
    }

    function pastedFileName(file, index) {
        var name = (file && file.name) ? String(file.name) : '';
        if (/\.[a-z0-9]+$/i.test(name)) { return name; }
        var type = String((file && file.type) || '').toLowerCase();
        var map = {
            'image/png': 'png', 'image/jpeg': 'jpg', 'image/jpg': 'jpg', 'image/gif': 'gif', 'image/webp': 'webp',
            'application/pdf': 'pdf', 'text/plain': 'txt', 'text/markdown': 'md', 'text/csv': 'csv',
            'application/json': 'json', 'application/zip': 'zip',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'docx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'xlsx',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation': 'pptx'
        };
        var ext = map[type] || (type.indexOf('image/') === 0 ? type.split('/')[1].replace('jpeg', 'jpg') : 'bin');
        var base = name.replace(/[\\/:*?"<>|]/g, '_') || ('tempel-' + Date.now() + (index ? '-' + index : ''));
        if (!/\.[a-z0-9]+$/i.test(base)) { base += '.' + ext; }
        return base;
    }

    function handlePasteFiles(files) {
        var list = Array.prototype.slice.call(files || []);
        if (!list.length) { return; }
        if (state.sending) { showError('Tunggu jawaban selesai sebelum menempel lampiran.'); return; }
        var remaining = MAX_ATTACHMENTS - state.pendingAttachments.length - state.uploading;
        if (remaining <= 0) { showError('Maksimal ' + MAX_ATTACHMENTS + ' lampiran per pesan.'); return; }
        list.slice(0, remaining).forEach(function (file, index) {
            var name = pastedFileName(file, index);
            var named = (file.name && file.name === name) ? file : new File([file], name, { type: file.type || 'application/octet-stream' });
            uploadAttachmentFile(named);
        });
        if (list.length > remaining) {
            showError('Hanya ' + remaining + ' lampiran yang bisa ditambahkan (maks. ' + MAX_ATTACHMENTS + ').');
        }
    }

    function contentText(content) {
        if (!Array.isArray(content)) { return content == null ? '' : String(content); }
        return content.map(function (part) {
            if (part && part.type === 'text') { return part.text || ''; }
            if (part && part.type === 'image_url') { return '[gambar dilampirkan]'; }
            return '';
        }).join('\n').trim();
    }

    function messageAttachmentsHtml(list) {
        if (!list || !list.length) { return ''; }
        return '<div class="msg-attachments">' + list.map(function (a) {
            if (a.kind === 'image') {
                return '<a class="msg-att msg-att-img" href="' + esc(a.url) + '" target="_blank" rel="noopener" title="' + esc(a.original_name) + '">' +
                    '<img src="' + esc(a.url) + '" alt="' + esc(a.original_name) + '" loading="lazy"></a>';
            }
            return '<a class="msg-att" href="' + esc(a.url) + '" target="_blank" rel="noopener" title="' + esc(a.original_name) + '">' +
                '<span>' + attIcon(a) + '</span><span class="att-name">' + esc(a.original_name) + '</span></a>';
        }).join('') + '</div>';
    }

    /* ---------- Render teks (aman: escape dulu, baru beri tag) ---------- */
    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function fmt(t) {
        return t.replace(/`([^`\n]+)`/g, '<code>$1</code>').replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>');
    }
    function paragraphs(text) {
        return text.split(/\n{2,}/).map(function (par) {
            par = par.trim();
            if (!par) { return ''; }
            var lines = par.split('\n');
            if (lines.every(function (l) { return /^\s*[-*]\s+/.test(l); })) {
                return '<ul>' + lines.map(function (l) { return '<li>' + fmt(l.replace(/^\s*[-*]\s+/, '')) + '</li>'; }).join('') + '</ul>';
            }
            if (lines.every(function (l) { return /^\s*\d+[.)]\s+/.test(l); })) {
                return '<ol>' + lines.map(function (l) { return '<li>' + fmt(l.replace(/^\s*\d+[.)]\s+/, '')) + '</li>'; }).join('') + '</ol>';
            }
            var h = par.match(/^#{1,4}\s+(.+)$/);
            if (h && lines.length === 1) { return '<h4>' + fmt(h[1]) + '</h4>'; }
            return '<p>' + fmt(par).replace(/\n/g, '<br>') + '</p>';
        }).join('');
    }
    function md(text) {
        var lines = String(text).replace(/\r\n?/g, '\n').split('\n');
        var out = '', prose = [], code = [], fenceLength = 0;

        function flushProse() {
            if (prose.length) { out += paragraphs(esc(prose.join('\n'))); prose = []; }
        }
        function renderCode() {
            var source = code.join('\n');
            out += '<div class="code"><button type="button" class="copy">Salin</button><pre><code>' +
                   esc(source) + '</code></pre></div>';
            code = [];
        }

        lines.forEach(function (line) {
            var open = line.match(/^ {0,3}(`{3,})([^`]*)$/);
            if (!fenceLength && open) {
                flushProse();
                fenceLength = open[1].length;
                return;
            }

            if (fenceLength) {
                var close = line.match(/^ {0,3}(`{3,})\s*$/);
                if (close && close[1].length >= fenceLength) {
                    renderCode();
                    fenceLength = 0;
                } else {
                    code.push(line);
                }
                return;
            }

            prose.push(line);
        });

        if (fenceLength) {
            // Fence yang tidak ditutup tetap ditampilkan sebagai kode hingga akhir pesan.
            renderCode();
        }
        flushProse();
        return out;
    }

    /* ---------- Tampilan ---------- */
    function providerLabel(name) {
        return name === 'opencode_cli' ? 'OpenCode CLI' : (name || '?');
    }

    function metaText(m) {
        var bits = [];
        if (m.provider_name) { bits.push(providerLabel(m.provider_name)); }
        if (m.model_key) { bits.push(m.model_key); }
        if (m.latency_ms) { bits.push((m.latency_ms / 1000).toFixed(1).replace('.', ',') + ' dtk'); }
        return bits.join(' \u00b7 ');
    }

    function renderList() {
        var el = $('list');
        var ic = {
            rename: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>',
            share: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M8 7h9v9"/></svg>',
            unshare: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/><path d="m2 2 20 20"/></svg>',
            del: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>'
        };
        function item(c) {
            var title = c.title || 'Percakapan baru';
            return '<div class="item' + (c.id === state.current ? ' active' : '') + '" data-id="' + c.id + '" title="' + esc(title) + '">' +
                '<span class="t">' + esc(title) + '</span>' +
                '<span class="item-actions">' +
                    '<button type="button" data-rename="' + c.id + '" title="Ubah nama" aria-label="Ubah nama">' + ic.rename + '</button>' +
                    '<button type="button" data-share="' + c.id + '" title="Salin tautan berbagi" aria-label="Bagikan">' + ic.share + '</button>' +
                    (c.is_shared ? '<button type="button" data-unshare="' + c.id + '" title="Cabut tautan berbagi" aria-label="Cabut tautan">' + ic.unshare + '</button>' : '') +
                    '<button type="button" class="delete" data-del="' + c.id + '" title="Hapus chat" aria-label="Hapus chat">' + ic.del + '</button>' +
                '</span></div>';
        }
        var html = '<div class="group"><div class="group-title">Proyek</div>';
        state.projects.forEach(function (project) {
            var chats = state.convs.filter(function (c) { return String(c.project_id) === String(project.id); });
            var collapsed = !!state.collapsedProjects[String(project.id)];
            html += '<section class="group project-group' + (collapsed ? ' collapsed' : '') + '">';
            html += '<div class="group-title project"><button type="button" data-project-toggle="' + project.id + '" aria-expanded="' + (!collapsed) + '" title="' + (collapsed ? 'Tampilkan' : 'Sembunyikan') + ' percakapan proyek">' + esc(project.title) + '</button></div>';
            html += '<div class="project-chats"' + (collapsed ? ' hidden' : '') + '>';
            html += chats.length ? chats.map(item).join('') : '<div class="empty-list">Belum ada percakapan</div>';
            html += '</div></section>';
        });
        if (!state.projects.length) html += '<div class="empty-list">Belum ada proyek.</div>';
        html += '</div><div class="group"><div class="group-title">Percakapan</div>';
        var generalChats = state.convs.filter(function (c) { return !c.project_id; });
        html += generalChats.length ? generalChats.map(item).join('') : '<div class="empty-list">Belum ada percakapan umum.</div>';
        html += '</div>';
        el.innerHTML = html;
    }

    function renderThread() {
        var html = '', last = null;
        if (!state.messages.length && !state.sending) {
            html = '<div class="welcome"><h2>Apa yang ingin kamu kerjakan hari ini?</h2>' +
                   '<p>Tulis tugas atau pertanyaanmu. Jika model AI berganti di tengah jalan, percakapan tetap berlanjut dengan konteks yang sama.</p></div>';
        }
        var opencodeThread = state.messages.some(function (m) { return m.provider_name === 'opencode_cli'; });
        state.messages.forEach(function (m) {
            if (m.role === 'user') {
                var userText = contentText(m.content);
                html += '<div class="msg user">' +
                        (opencodeThread ? '' : '<button type="button" class="edit-message" data-edit-message="' + m.id + '">Edit</button>') +
                        '<div class="user-row">' +
                        messageAttachmentsHtml(m.attachments || m._attachments || []) +
                        (userText ? '<div class="bubble">' + esc(userText) + '</div>' : '') +
                        '</div></div>';
                return;
            }
            var key = (m.provider_name || '') + '/' + (m.model_key || '');
            if (last && last !== key) {
                html += '<div class="switch">Model diganti ke <b>' + esc(providerLabel(m.provider_name)) +
                        '</b> &mdash; percakapan dilanjutkan dengan konteks yang sama</div>';
            }
            last = key;
            html += '<div class="msg ai"><div class="bubble md">' + md(m.content) + '</div>' +
                    '<div class="meta">' + esc(metaText(m)) + '</div></div>';
        });
        if (state.sending) {
            html += '<div class="msg ai"><div class="bubble"><div class="typing"><span></span><span></span><span></span></div></div></div>';
        }
        $('thread').innerHTML = html;
        var sc = $('scroll');
        sc.scrollTop = sc.scrollHeight;
    }

    function setHeader() {
        var c = state.convs.filter(function (x) { return x.id === state.current; })[0];
        var projectId = c ? c.project_id : state.projectId;
        var project = state.projects.filter(function (p) { return String(p.id) === String(projectId); })[0];
        $('title').textContent = ((c && c.title) ? c.title : 'Percakapan baru') + (project ? ' \u00b7 ' + project.title : '');
        var lastAi = null;
        state.messages.forEach(function (m) { if (m.role === 'assistant') { lastAi = m; } });
        $('chip').textContent = lastAi ? ('Model terakhir: ' + providerLabel(lastAi.provider_name) + ' \u00b7 ' + (lastAi.model_key || '?')) : '';
    }

    function setBusy(b) {
        var sendBtn = $('send');
        sendBtn.disabled = b || state.uploading > 0;
        sendBtn.querySelector('.send-label').textContent = b ? 'Menunggu...' : (state.editMessageId ? 'Kirim ulang' : 'Kirim');
        sendBtn.title = b ? 'Menunggu jawaban' : (state.editMessageId ? 'Kirim ulang pesan' : 'Kirim');
    }
    function showError(msg) { var e = $('error'); e.textContent = msg; e.hidden = false; }
    function hideError() { $('error').hidden = true; }
    function autosize() {
        var t = $('input');
        t.style.height = 'auto';
        t.style.height = Math.min(t.scrollHeight, 200) + 'px';
    }
    function closeSide() { $('side').classList.remove('open'); $('scrim').classList.remove('show'); }
    function syncProjectActions() {
        var hasProject = state.projects.some(function (p) { return String(p.id) === String(state.projectId); });
        $('project-edit').disabled = !hasProject;
        $('project-delete').disabled = !hasProject;
        loadTasks();   // daftar tugas mengikuti proyek yang sedang dipilih
    }

    /* ---------- Aksi ---------- */
    function loadList() {
        return api('GET', '/api/conversations').then(function (r) {
            state.convs = r.data || [];
            renderList();
            setHeader();
        });
    }

    function loadProjects() {
        return api('GET', '/api/projects').then(function (r) {
            state.projects = r.data || [];
            $('project-picker').innerHTML = '<option value="">Chat umum (tanpa proyek)</option>' + state.projects.map(function (p) {
                return '<option value="' + p.id + '">' + esc(p.title) + '</option>';
            }).join('');
            $('project-picker').value = state.projectId || '';
            syncProjectActions();
            renderList();
            setHeader();
        }).catch(function () { /* proyek gagal dimuat: chat umum tetap dapat digunakan */ });
    }

    function openConv(id) {
        return api('GET', '/api/conversations/' + id).then(function (r) {
            state.current = r.data.id;
            state.messages = r.messages || [];
            state.projectId = r.data.project_id ? String(r.data.project_id) : null;
            $('project-picker').value = state.projectId || '';
            syncProjectActions();
            state.editMessageId = null;
            $('edit-banner').hidden = true;
            clearPendingAttachments();
            setBusy(false);
            $('ctx-personal').checked = !!r.data.include_personal;
            refreshContext();
            renderList(); setHeader(); renderThread();
            closeSide();
        }).catch(function (e) { showError(e.message); });
    }

    function newChat() {
        state.current = null;
        state.messages = [];
        state.editMessageId = null;
        $('edit-banner').hidden = true;
        clearPendingAttachments();
        setBusy(false);
        $('ctx-personal').checked = false;   // privasi: default tidak menyertakan memori personal
        refreshContext();
        hideError(); renderList(); setHeader(); renderThread(); closeSide();
        $('input').focus();
    }

    function editMessage(id) {
        var index = state.messages.findIndex(function (m) { return m.id === id; });
        if (index < 0 || state.messages[index].role !== 'user') return;
        if (($('input').value.trim() || state.pendingAttachments.length) && !window.confirm('Ganti draf yang sedang ada di kotak pesan?')) return;
        if (index < state.messages.length - 1 && !window.confirm('Jawaban dan semua pesan setelah pertanyaan ini akan dihapus lalu dibuat ulang. Lanjutkan?')) return;
        state.editMessageId = id;
        $('input').value = contentText(state.messages[index].content);
        state.pendingAttachments = (state.messages[index].attachments || []).slice();
        renderPending();
        updateAttachBusy();
        $('edit-banner').hidden = false;
        setBusy(false);
        autosize();
        $('input').focus();
    }

    function cancelEdit() {
        state.editMessageId = null;
        $('edit-banner').hidden = true;
        clearPendingAttachments();
        setBusy(false);
    }

    function removeConv(id) {
        if (!window.confirm('Hapus percakapan ini beserta seluruh pesannya?')) { return; }
        api('DELETE', '/api/conversations/' + id).then(function () {
            if (state.current === id) { newChat(); }
            return loadList();
        }).catch(function (e) { showError(e.message); });
    }

    function renameConv(id) {
        var conversation = state.convs.filter(function (c) { return c.id === id; })[0];
        if (!conversation) return;
        var title = window.prompt('Nama chat:', conversation.title || 'Percakapan baru');
        if (!title || !title.trim()) return;
        api('PATCH', '/api/conversations/' + id, { title: title.trim() }).then(function (r) {
            conversation.title = r.data.title;
            renderList(); setHeader();
        }).catch(function (e) { showError(e.message); });
    }

    function shareConv(id) {
        api('POST', '/api/conversations/' + id + '/share', {}).then(function (r) {
            var conversation = state.convs.filter(function (c) { return c.id === id; })[0];
            if (conversation) conversation.is_shared = true;
            renderList();
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(r.url).then(function () { window.alert('Tautan chat disalin:\n' + r.url); })
                    .catch(function () { window.prompt('Salin tautan ini:', r.url); });
            } else {
                window.prompt('Salin tautan ini:', r.url);
            }
        }).catch(function (e) { showError(e.message); });
    }

    function unshareConv(id) {
        if (!window.confirm('Cabut tautan publik chat ini?')) return;
        api('DELETE', '/api/conversations/' + id + '/share').then(function () {
            var conversation = state.convs.filter(function (c) { return c.id === id; })[0];
            if (conversation) conversation.is_shared = false;
            renderList();
        }).catch(function (e) { showError(e.message); });
    }

    function send() {
        var override = state.override;
        state.override = null;
        if (state.sending) { return; }
        if (state.uploading > 0) { showError('Tunggu unggahan lampiran selesai.'); return; }
        var text = $('input').value.trim();
        var pending = state.pendingAttachments.slice();
        if (!text && !pending.length) { return; }
        var editingId = state.editMessageId;
        var editingIndex = editingId ? state.messages.findIndex(function (m) { return m.id === editingId; }) : -1;
        if (editingId && (editingIndex < 0 || !state.current)) { cancelEdit(); return; }
        if (state.fileHash && $('file-content').value !== state.fileOriginal) {
            $('file-status').textContent = 'Terapkan atau batalkan perubahan file sebelum mengirim pesan ke AI.';
            return;
        }

        hideError();
        state.sending = true;
        setBusy(true);
        $('input').value = '';
        autosize();
        if (editingId) {
            state.messages = state.messages.slice(0, editingIndex + 1);
            state.messages[editingIndex].content = text;
            state.messages[editingIndex].attachments = pending;
            state.messages[editingIndex]._editing = true;
        } else {
            state.messages.push({ role: 'user', content: text, _temp: true, _attachments: pending });
        }
        renderThread();

        var ensure = editingId ? Promise.resolve(state.current) : state.current
            ? Promise.resolve(state.current)
            : api('POST', '/api/conversations', { include_personal: $('ctx-personal').checked, project_id: state.projectId || null }).then(function (r) {
                state.current = r.data.id;
                return state.current;
            });

        ensure.then(function (id) {
            var payload = { content: text, task_type: $('task').value };
            if (pending.length) { payload.attachment_ids = pending.map(function (a) { return a.id; }); }
            if (state.filePath) { payload.file_path = state.filePath; }
            var modelValue = $('model').value;
            if (modelValue === 'opencode_cli') {
                payload.opencode_cli = true;
            } else if (modelValue) {
                payload.model_id = parseInt(modelValue, 10);
            }
            payload.use_tools = $('use-tools').checked;
            if (override) { payload.context = override; }
            return editingId
                ? api('PATCH', '/api/conversations/' + id + '/messages/' + editingId, payload)
                : api('POST', '/api/conversations/' + id + '/messages', payload);
        }).then(function (r) {
            watchCard(state.projectId);
            clearPendingAttachments();
            if (editingId) {
                state.messages = state.messages.slice(0, editingIndex).concat(r.messages);
                state.editMessageId = null;
                $('edit-banner').hidden = true;
            } else {
                state.messages = state.messages.filter(function (m) { return !m._temp; }).concat(r.messages);
            }
        }).catch(function (e) {
            if (editingId) {
                state.messages = state.messages.slice(0, editingIndex + 1);
                delete state.messages[editingIndex]._editing;
            } else {
                state.messages = state.messages.filter(function (m) { return !m._temp; });
            }
            $('input').value = text;   // kembalikan teks agar bisa dikirim ulang
            autosize();
            showError(e.message);
        }).then(function () {
            state.sending = false;
            setBusy(false);
            renderThread();
            return loadList();
        });
    }

    var previewTools = 0;
    var previewSaved = 0;

    function readPreview() {
        var messages = [];
        $('preview-text').querySelectorAll('textarea').forEach(function (t) {
            var role = t.getAttribute('data-role'), content = t.value.trim();
            if (!content) { return; }
            // Giliran pertama setelah system harus dari user (mis. Gemini).
            if (role === 'assistant' && !messages.some(function (m) { return m.role === 'user'; })) { return; }
            messages.push({ role: role, content: content });
        });
        return messages;
    }

    // Rumus sama dengan TokenEstimator: ceil(panjang / 4) + 4 per pesan, + 2.
    function countPreview() {
        var system = 0, history = 0;
        readPreview().forEach(function (m) {
            var t = Math.ceil(Array.from(m.content).length / 4) + 4;
            if (m.role === 'system') { system += t; } else { history += t; }
        });
        var total = 2 + previewTools + system + history;
        $('preview-info').textContent = 'Perkiraan ' + total + ' token (system ' + system + ', riwayat ' + history + ', tools ' + previewTools + '). Riwayat dipadatkan: hemat ±' + previewSaved + ' token. Kosongkan kotak untuk membuang pesan itu.';
    }

    function copyText(text, button) {
        var label = button.textContent;
        navigator.clipboard.writeText(text).then(function () {
            button.textContent = 'Tersalin';
            setTimeout(function () { button.textContent = label; }, 1500);
        }).catch(function () { window.alert('Gagal menyalin. Blok teksnya lalu tekan Ctrl+C.'); });
    }

    function joinBoxes(root) {
        return Array.from(root.querySelectorAll('textarea')).map(function (t) {
            return '### ' + t.getAttribute('data-role').toUpperCase() + '\n' + t.value;
        }).join('\n\n');
    }

    // Satu blok buka/tutup berisi satu system prompt atau satu tanya jawab.
    function previewBlock(title, messages, open) {
        return '<details' + (open ? ' open' : '') + ' style="border:1px solid var(--border);border-radius:10px;padding:8px 10px;margin-bottom:10px">' +
            '<summary style="cursor:pointer;font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + esc(title) + '</summary>' +
            '<div style="text-align:right"><button type="button" class="linkbtn" data-copy>Copy</button></div>' +
            messages.map(function (m) {
                return '<div style="font-size:12px;color:var(--muted)">' + esc(m.role.toUpperCase()) + '</div>' +
                    '<textarea data-role="' + esc(m.role) + '" rows="' + (m.role === 'user' ? 3 : 8) + '" style="display:block;width:100%;margin-bottom:8px;padding:8px;border:1px solid var(--border);border-radius:8px;resize:vertical;font-size:13px">' + esc(contentText(m.content)) + '</textarea>';
            }).join('') + '</details>';
    }

    function renderPreview(messages) {
        var system = [], pairs = [];
        messages.forEach(function (m) {
            if (m.role === 'system') { system.push(m); return; }
            if (m.role === 'user' || !pairs.length) { pairs.push([]); }
            pairs[pairs.length - 1].push(m);
        });
        return previewBlock('SYSTEM', system, false) + pairs.map(function (pair, i) {
            var last = i === pairs.length - 1;
            var title = (last ? 'Pertanyaan sekarang: ' : 'Tanya jawab ' + (i + 1) + ': ') + contentText(pair[0].content).replace(/\s+/g, ' ').slice(0, 70);
            return previewBlock(title, pair, last);
        }).join('');
    }

    function sendPreview() {
        var messages = readPreview();
        var last = messages[messages.length - 1];
        if (!last || last.role !== 'user') { window.alert('Pertanyaan terakhir tidak boleh kosong.'); return; }
        $('preview').close();
        $('input').value = last.content;
        state.override = messages;
        send();
    }

    function preview() {
        var text = $('input').value.trim();
        if ((!text && !state.pendingAttachments.length) || state.sending || state.uploading > 0) { return; }
        hideError();
        var body = {
            content: text,
            conversation_id: state.current,
            edit_message_id: state.editMessageId,
            project_id: state.projectId || null,
            include_personal: $('ctx-personal').checked,
            use_tools: $('use-tools').checked
        };
        if (state.pendingAttachments.length) {
            body.attachment_ids = state.pendingAttachments.map(function (a) { return a.id; });
        }
        if (state.filePath) { body.file_path = state.filePath; }
        api('POST', '/api/chat/preview', body).then(function (r) {
            previewSaved = r.data.saved_tokens || 0;
            $('preview-text').innerHTML = renderPreview(r.data.messages);
            previewTools = r.data.tokens ? (r.data.tokens.tools || 0) : (r.data.tools.length ? Math.ceil(JSON.stringify(r.data.tools).length / 4) : 0);
            countPreview();
            $('preview').showModal();
        }).catch(function (e) { showError(e.message); });
    }

    function loadModels() {
        return api('GET', '/api/chat/models').then(function (r) {
            var sel = $('model'), groups = {}, order = [];
            (r.data || []).forEach(function (m) {
                if (!groups[m.provider]) { groups[m.provider] = []; order.push(m.provider); }
                groups[m.provider].push(m);
            });
            sel.innerHTML = '<option value="">Otomatis</option>'
                + '<optgroup label="Agent"><option value="opencode_cli">OpenCode CLI (agent) \u00b7 utama</option></optgroup>'
                + order.map(function (p) {
                    return '<optgroup label="' + esc(p) + '">' + groups[p].map(function (m) {
                        return '<option value="' + m.id + '">' + esc(m.model_key) + (m.is_free ? ' \u00b7 gratis' : ' \u00b7 berbayar') + '</option>';
                    }).join('') + '</optgroup>';
                }).join('');
            sel.value = '';   // saat dibuka selalu Otomatis
            syncTask();
        }).catch(function () { syncTask(); /* daftar model gagal dimuat: tetap Otomatis */ });
    }
    function syncTask() {
        var opencode = $('model').value === 'opencode_cli';
        var useTools = $('use-tools').checked;
        $('task').disabled = !!$('model').value;
        $('create').disabled = opencode;
        $('use-tools').disabled = opencode;
        $('model').title = opencode
            ? 'OpenCode CLI: agen di folder proyek, jawaban diambil setelah selesai'
            : ($('model').value === ''
                ? (useTools
                    ? 'Otomatis + tools: model AI tool-capable dipilih langsung (OpenCode CLI dilewati)'
                    : 'Otomatis: OpenCode CLI diutamakan, fallback ke provider lain')
                : 'Model AI yang menjawab');
    }
    $('use-tools').addEventListener('change', syncTask);

    var CTX_LABELS = { competency: 'Kompetensi', project: 'Proyek', personal: 'Personal', activity: 'Aktivitas' };
    var CTX_ORDER = ['competency', 'project', 'personal', 'activity'];

    function refreshContext() {
        var url = '/api/chat/context?' + (state.current
            ? 'conversation_id=' + state.current
            : 'include_personal=' + ($('ctx-personal').checked ? 1 : 0) + (state.projectId ? '&project_id=' + encodeURIComponent(state.projectId) : ''));
        return api('GET', url).then(function (r) {
            state.ctx = r.data;
            renderCtx();
        }).catch(function () { /* konteks gagal dimuat: abaikan, chat tetap jalan */ });
    }

    function renderCtx() {
        var c = state.ctx;
        var n = c ? c.items.length : 0;
        $('ctx-btn').textContent = 'Konteks: ' + n + ' memori' + (c && c.omitted ? ' (+' + c.omitted + ' tidak muat)' : '');

        var panel = $('ctx-panel');
        if (panel.hidden || !c) { return; }

        var html = '';
        if (c.project) {
            html += '<h5>Proyek</h5><ul><li>' + esc(c.project.title) + ' \u2014 tujuan, ' + c.project.tasks +
                    ' tugas, dan beberapa pesan dari percakapan proyek sebelumnya ikut dikirim.</li></ul>';
            html += '<h5>Tugas yang dikirim ke model (total ' + c.project.tasks + ')</h5>' + (c.project.task_list && c.project.task_list.length
                ? '<ul>' + c.project.task_list.map(function (t) { return '<li>[' + esc(t.status) + '] ' + esc(t.title) + '</li>'; }).join('') + '</ul>'
                : '<div>Belum ada tugas.</div>');
            html += '<h5>Riwayat</h5><ul><li>Beberapa pesan dari percakapan proyek ini yang lain ikut dikirim sebagai konteks lama.</li></ul>';
        }
        CTX_ORDER.forEach(function (k) {
            var rows = c.items.filter(function (i) { return i.category === k; });
            if (!rows.length) { return; }
            html += '<h5>' + CTX_LABELS[k] + '</h5><ul>' + rows.map(function (i) {
                return '<li>' + esc(i.content) + '</li>';
            }).join('') + '</ul>';
        });
        if (!html) { html = '<div>Tidak ada memori yang dikirim. Tambahkan di halaman Memori.</div>'; }
        html += '<div class="foot">Perkiraan ' + c.tokens + ' token dikirim ke model yang menjawab. ' +
                '<a href="/memory">Kelola memori</a></div>';
        panel.innerHTML = html;
    }

    /* ---------- Tugas proyek ---------- */
    var TASK_LABEL = { proposed: 'Diusulkan', approved: 'Disetujui', in_progress: 'Dikerjakan', paused: 'Dijeda', deferred: 'Ditunda', cancelled: 'Dibatalkan', done: 'Selesai' };
    function taskStatus(t) { return t.status; }   // status diubah di halaman /tasks (aksi + timer)

    function renderTasks() {
        var box = $('tasks');
        box.hidden = !state.projectId;
        if (!state.projectId) { return; }
        var done = state.tasks.filter(function (t) { return taskStatus(t) === 'done'; }).length;
        $('tasks-summary').textContent = 'Tugas proyek' + (state.tasks.length ? ' (' + done + '/' + state.tasks.length + ' selesai)' : '');
        $('tasks-list').innerHTML = state.tasks.length ? state.tasks.map(function (t) {
            var st = taskStatus(t);
            return '<div class="task' + (st === 'done' ? ' done' : '') + '" data-tid="' + t.id + '">' +
                   '<span class="tbadge" title="Ubah status di halaman Tugas">' + esc(TASK_LABEL[st] || st) + '</span>' +
                   '<span class="tt" title="' + esc(t.title) + '">' + esc(t.title) + '</span>' +
                   '<button type="button" class="tdel" data-tdel="' + t.id + '" title="Hapus tugas">&times;</button></div>';
        }).join('') : '<div class="tasks-empty">Belum ada tugas. Tulis satu di bawah.</div>';
    }

    function loadTasks(force) {
        var pid = state.projectId;
        if (!pid) { state.tasks = []; state.tasksFor = null; renderTasks(); return Promise.resolve(); }
        if (!force && state.tasksFor === pid) { renderTasks(); return Promise.resolve(); }
        return api('GET', '/api/projects/' + pid + '/tasks').then(function (r) {
            if (state.projectId !== pid) { return; }   // pengguna sudah pindah proyek
            state.tasks = (r.data || []).slice().sort(function (a, b) { return a.id - b.id; });
            state.tasksFor = pid;
            renderTasks();
        }).catch(function () { /* tugas gagal dimuat: chat tetap bisa dipakai */ });
    }

    $('task-new').addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || e.isComposing) { return; }
        e.preventDefault();
        var title = this.value.trim();
        if (!title || !state.projectId) { return; }
        var input = this;
        input.disabled = true;
        api('POST', '/api/projects/' + state.projectId + '/tasks', { title: title }).then(function () {
            input.value = '';
            return loadTasks(true);
        }).catch(function (err) { showError(err.message); }).then(function () { input.disabled = false; input.focus(); });
    });
    $('tasks-list').addEventListener('click', function (e) {
        var del = e.target.closest('[data-tdel]');
        if (!del || !window.confirm('Hapus tugas ini?')) { return; }
        api('DELETE', '/api/tasks/' + del.getAttribute('data-tdel'))
            .then(function () { return loadTasks(true); })
            .catch(function (err) { showError(err.message); });
    });

    /* ---------- Event ---------- */
    $('model').addEventListener('change', function () {
        syncTask();
    });
    $('project-picker').addEventListener('change', function () {
        state.projectId = this.value || null;
        syncProjectActions();
        newChat();
    });
    $('project-new').addEventListener('click', function () {
        var title = window.prompt('Nama proyek:');
        if (!title || !title.trim()) return;
        var goal = window.prompt('Tujuan proyek (opsional):') || '';
        api('POST', '/api/projects', { title: title.trim(), goal: goal.trim(), status: 'active' }).then(function (r) {
            return loadProjects().then(function () {
                state.projectId = String(r.data.id);
                $('project-picker').value = state.projectId;
                syncProjectActions();
                newChat();
            });
        }).catch(function (e) { showError(e.message); });
    });
    $('project-edit').addEventListener('click', function () {
        var project = state.projects.filter(function (p) { return String(p.id) === String(state.projectId); })[0];
        if (!project) return;
        var title = window.prompt('Nama proyek:', project.title);
        if (!title || !title.trim()) return;
        var goal = window.prompt('Tujuan proyek:', project.goal || '') || '';
        api('PATCH', '/api/projects/' + project.id, { title: title.trim(), goal: goal.trim() }).then(function () {
            return loadProjects().then(function () { setHeader(); renderList(); });
        }).catch(function (e) { showError(e.message); });
    });
    $('project-delete').addEventListener('click', function () {
        var project = state.projects.filter(function (p) { return String(p.id) === String(state.projectId); })[0];
        if (!project || !window.confirm('Hapus proyek “' + project.title + '”? Percakapan tetap disimpan sebagai chat umum.')) return;
        api('DELETE', '/api/projects/' + project.id).then(function () {
            state.projectId = null;
            return loadProjects().then(function () { newChat(); return loadList(); });
        }).catch(function (e) { showError(e.message); });
    });

    $('ctx-btn').addEventListener('click', function () {
        var p = $('ctx-panel');
        p.hidden = !p.hidden;
        if (!p.hidden) { refreshContext(); }
    });
    $('ctx-personal').addEventListener('change', function () {
        var v = this.checked;
        var saved = state.current
            ? api('PATCH', '/api/conversations/' + state.current, { include_personal: v })
            : Promise.resolve();
        saved.then(refreshContext).catch(function (e) { showError(e.message); });
    });
    $('new-chat').addEventListener('click', newChat);

    function resetFileEditor() {
        state.fileHash = null;
        state.fileOriginal = null;
        state.filePath = null;
        $('file-content').value = '';
        $('file-content').hidden = true;
        $('file-apply').disabled = true;
        $('file-discard').disabled = true;
        $('file-status').textContent = 'Belum ada file yang dibaca.';
    }
    $('file-read').addEventListener('click', function () {
        var path = $('file-path').value.trim();
        if (!path) { $('file-status').textContent = 'Masukkan path file terlebih dahulu.'; return; }
        $('file-read').disabled = true;
        $('file-status').textContent = 'Membaca file...';
        api('POST', '/api/chat/files/read', { path: path }).then(function (r) {
            state.fileHash = r.data.sha256;
            state.fileOriginal = r.data.content;
            state.filePath = r.data.path;
            $('file-content').value = r.data.content;
            $('file-content').hidden = false;
            $('file-apply').disabled = true;
            $('file-discard').disabled = false;
            $('file-status').textContent = 'File terbaca. Ubah isi jika diperlukan; perubahan harus diterapkan secara manual.';
        }).catch(function (e) {
            resetFileEditor();
            $('file-status').textContent = e.message;
        }).then(function () { $('file-read').disabled = false; });
    });
    $('file-content').addEventListener('input', function () {
        $('file-apply').disabled = !state.fileHash || this.value === state.fileOriginal;
        $('file-status').textContent = this.value === state.fileOriginal
            ? 'Tidak ada perubahan.'
            : 'Ada perubahan yang belum disimpan. Klik Terapkan perubahan untuk menulis file.';
    });
    $('file-discard').addEventListener('click', function () {
        if (!state.fileHash) { return; }
        $('file-content').value = state.fileOriginal;
        $('file-apply').disabled = true;
        $('file-status').textContent = 'Perubahan dibatalkan.';
    });
    $('file-apply').addEventListener('click', function () {
        if (!state.fileHash || $('file-content').value === state.fileOriginal) { return; }
        if (!window.confirm('Terapkan perubahan ke file ' + $('file-path').value + '?')) { return; }
        var button = $('file-apply');
        button.disabled = true;
        $('file-status').textContent = 'Menerapkan perubahan...';
        api('PUT', '/api/chat/files/apply', {
            path: $('file-path').value.trim(),
            content: $('file-content').value,
            expected_sha256: state.fileHash
        }).then(function (r) {
            state.fileHash = r.data.sha256;
            state.fileOriginal = $('file-content').value;
            $('file-status').textContent = 'Perubahan berhasil diterapkan. File ini akan disertakan pada pesan berikutnya.';
        }).catch(function (e) {
            $('file-status').textContent = e.message;
            button.disabled = false;
        });
    });

    document.addEventListener('paste', function (e) {
        var cd = e.clipboardData || window.clipboardData;
        if (!cd) { return; }
        if (e.target && e.target.closest && e.target.closest('#file-tools')) { return; }
        var files = [];
        if (cd.files && cd.files.length) {
            files = Array.prototype.slice.call(cd.files);
        } else if (cd.items) {
            Array.prototype.slice.call(cd.items).forEach(function (item) {
                if (item.kind === 'file') {
                    var f = item.getAsFile();
                    if (f) { files.push(f); }
                }
            });
        }
        if (!files.length) { return; }
        e.preventDefault();
        handlePasteFiles(files);
    });
    $('attach-btn').addEventListener('click', function () { $('attach-input').click(); });
    $('attach-input').addEventListener('change', function () {
        var files = Array.prototype.slice.call(this.files || []);
        this.value = '';
        files.forEach(function (file) { uploadAttachmentFile(file); });
    });
    $('attachments').addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove-attachment]');
        if (!btn) { return; }
        var id = parseInt(btn.getAttribute('data-remove-attachment'), 10);
        var att = state.pendingAttachments.filter(function (a) { return a.id === id; })[0];
        state.pendingAttachments = state.pendingAttachments.filter(function (a) { return a.id !== id; });
        renderPending();
        updateAttachBusy();
        if (att && att.message_id == null) {
            api('DELETE', '/api/chat/attachments/' + id).catch(function () { /* biarkan dibersihkan otomatis */ });
        }
    });

    $('send').addEventListener('click', send);
    var cardFields = { goal: 'Tujuan keseluruhan', done: 'Sudah selesai', doing: 'Sedang dikerjakan', next: 'Berikutnya', decisions: 'Keputusan penting' };
    var cardProject = null;

    function openCard() {
        if (!state.projectId) { window.alert('Pilih proyek dulu. Kartu konteks disimpan per proyek.'); return; }
        hideError();
        cardProject = state.projectId;
        api('GET', '/api/projects/' + cardProject + '/context-card').then(function (r) {
            $('card-info').textContent = r.saved ? 'Kartu konteks tersimpan.' : 'Belum ada kartu — AI akan membuatnya dari chat pertama. Draf di bawah diambil dari tujuan dan tugas proyek.';
            $('card-fields').innerHTML = Object.keys(cardFields).map(function (key) {
                return '<label style="display:block;font-size:13px;font-weight:600">' + cardFields[key] +
                    '<textarea data-card="' + key + '" maxlength="2000" rows="3" style="display:block;width:100%;margin:4px 0 10px;padding:8px;border:1px solid var(--border);border-radius:8px;resize:vertical;font-size:13px;font-weight:400"></textarea></label>';
            }).join('');
            $('card-fields').querySelectorAll('textarea').forEach(function (t) {
                var key = t.getAttribute('data-card');
                t.value = r.data[key] || '';
                // Tandai isian yang diubah otomatis oleh evaluasi terakhir.
                if (r.previous && (r.previous[key] || '') !== t.value) {
                    t.style.borderColor = '#d97706';
                    t.parentNode.insertBefore(document.createTextNode(' (diubah AI)'), t);
                }
            });
            $('card-undo').hidden = !r.previous;
            if (!$('card').open) { $('card').showModal(); watchCard(cardProject); }
        }).catch(function (e) { showError(e.message); });
    }

    function saveCard() {
        var body = {};
        $('card-fields').querySelectorAll('textarea').forEach(function (t) { body[t.getAttribute('data-card')] = t.value; });
        api('PUT', '/api/projects/' + cardProject + '/context-card', body).then(function () {
            $('card').close();
        }).catch(function (e) { window.alert(e.message); });
    }

    var cardTimer = null;

    // Tanya status evaluasi tiap 5 detik sampai selesai (maks. sekitar 15 menit).
    function watchCard(projectId) {
        clearTimeout(cardTimer);
        $('card-status').textContent = '';
        if (!projectId) { $('card-status').textContent = 'Kartu: tidak aktif, chat ini di luar proyek.'; return; }
        var started = Date.now();
        var texts = {
            queued: '⏳ Menunggu giliran evaluasi', running: '⏳ AI masih memproses kartu',
            updated: '✅ Selesai: kartu diperbarui. Klik Kartu untuk melihat.', unchanged: '✅ Selesai: kartu tidak berubah.',
            skipped: '✅ Selesai: evaluasi dilewati.', failed: '❌ Evaluasi kartu gagal. Cek log worker.'
        };
        var tries = 0;
        (function poll() {
            api('GET', '/api/projects/' + projectId + '/context-card/status').then(function (r) {
                var busy = r.status === 'queued' || r.status === 'running';
                var text = texts[r.status] || 'Kartu: belum ada evaluasi.';
                if (busy) { text += ' (' + Math.round((Date.now() - started) / 1000) + ' detik)…'; }
                $('card-status').textContent = text;
                if ($('card').open) { $('card-info').textContent = text; }
                if (busy && ++tries < 180) { cardTimer = setTimeout(poll, 5000); }
                // Isian tidak dimuat ulang otomatis agar editan yang belum disimpan tidak hilang.
                if (r.status === 'updated' && tries > 0 && $('card').open) { $('card-info').textContent = '✅ Kartu diperbarui. Tutup lalu buka lagi untuk melihat.'; }
            }).catch(function () { $('card-status').textContent = 'Kartu: status tidak bisa diambil.'; });
        })();
    }

    function undoCard() {
        api('POST', '/api/projects/' + cardProject + '/context-card/undo', {}).then(function () {
            openCard();
        }).catch(function (e) { window.alert(e.message); });
    }

    $('card-undo').addEventListener('click', undoCard);
    $('card-open').addEventListener('click', openCard);
    $('card-close').addEventListener('click', function () { $('card').close(); });
    $('card-save').addEventListener('click', saveCard);
    $('create').addEventListener('click', preview);
    $('preview-close').addEventListener('click', function () { $('preview').close(); });
    $('preview-send').addEventListener('click', sendPreview);
    $('preview-text').addEventListener('input', countPreview);
    $('preview-text').addEventListener('click', function (e) {
        var button = e.target.closest('[data-copy]');
        if (button) { copyText(joinBoxes(button.closest('details')), button); }
    });
    $('preview-copy').addEventListener('click', function () {
        copyText(joinBoxes($('preview-text')), this);
    });
    $('preview-copy-chat').addEventListener('click', function () {
        var chat = Array.from($('preview-text').querySelectorAll('textarea:not([data-role="system"])')).map(function (t) {
            return '### ' + t.getAttribute('data-role').toUpperCase() + '\n' + t.value;
        }).join('\n\n');
        copyText(chat, this);
    });
    $('cancel-edit').addEventListener('click', cancelEdit);
    $('new-chat').addEventListener('click', newChat);
    $('input').addEventListener('input', autosize);
    $('input').addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); send(); }
    });
    $('list').addEventListener('click', function (e) {
        var rename = e.target.closest('[data-rename]');
        if (rename) { e.stopPropagation(); renameConv(parseInt(rename.getAttribute('data-rename'), 10)); return; }
        var share = e.target.closest('[data-share]');
        if (share) { e.stopPropagation(); shareConv(parseInt(share.getAttribute('data-share'), 10)); return; }
        var unshare = e.target.closest('[data-unshare]');
        if (unshare) { e.stopPropagation(); unshareConv(parseInt(unshare.getAttribute('data-unshare'), 10)); return; }
        var del = e.target.closest('[data-del]');
        if (del) { e.stopPropagation(); removeConv(parseInt(del.getAttribute('data-del'), 10)); return; }
        var projectToggle = e.target.closest('[data-project-toggle]');
        if (projectToggle) {
            var pid = String(projectToggle.getAttribute('data-project-toggle'));
            if (state.collapsedProjects[pid]) { delete state.collapsedProjects[pid]; }
            else { state.collapsedProjects[pid] = true; }
            try {
                localStorage.setItem('pcos_collapsed_projects', JSON.stringify(Object.keys(state.collapsedProjects)));
            } catch (err) { /* abaikan */ }
            renderList();
            return;
        }
        var item = e.target.closest('.item');
        if (item) { openConv(parseInt(item.getAttribute('data-id'), 10)); }
    });
    $('thread').addEventListener('click', function (e) {
        var button = e.target.closest('[data-edit-message]');
        if (button) editMessage(parseInt(button.getAttribute('data-edit-message'), 10));
    });
    $('thread').addEventListener('click', function (e) {
        var btn = e.target.closest('.copy');
        if (!btn) { return; }
        var code = btn.parentNode.querySelector('pre').innerText;
        var done = function () { btn.textContent = 'Tersalin'; setTimeout(function () { btn.textContent = 'Salin'; }, 1500); };
        if (navigator.clipboard) { navigator.clipboard.writeText(code).then(done); }
    });
    $('menu').addEventListener('click', function () { $('side').classList.add('open'); $('scrim').classList.add('show'); });
    $('scrim').addEventListener('click', closeSide);

    /* ---------- Ciutkan / buka sidebar (desktop) ---------- */
    function setSidebarCollapsed(collapsed) {
        document.querySelector('.app').classList.toggle('side-collapsed', collapsed);
        try { localStorage.setItem('pcos_side_collapsed', collapsed ? '1' : '0'); } catch (e) { /* abaikan */ }
    }
    $('side-collapse').addEventListener('click', function () { setSidebarCollapsed(true); });
    $('side-reopen').addEventListener('click', function () { setSidebarCollapsed(false); });
    try {
        if (localStorage.getItem('pcos_side_collapsed') === '1') {
            document.querySelector('.app').classList.add('side-collapsed');
        }
        var savedCollapsed = JSON.parse(localStorage.getItem('pcos_collapsed_projects') || '[]');
        if (Array.isArray(savedCollapsed)) {
            savedCollapsed.forEach(function (id) { state.collapsedProjects[String(id)] = true; });
        }
    } catch (e) { /* abaikan */ }

    /* ---------- Mulai ---------- */
    syncTask();
    updateAttachBusy();
    loadModels();
    renderThread();
    loadProjects().then(function () { return loadList(); }).then(function () {
        if (state.convs.length) { openConv(state.convs[0].id); }
        else { refreshContext(); }
    }).catch(function (e) { showError(e.message); });
})();
</script>
</body>
</html>
