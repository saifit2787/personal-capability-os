<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Capability OS — AI Dashboard</title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            padding: 24px;
            line-height: 1.5;
        }
        .container { max-width: 1080px; margin: 0 auto; }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            border-bottom: 1px solid #334155;
            padding-bottom: 12px;
        }
        header h1 { font-size: 1.35rem; font-weight: 600; }
        .badge {
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-normal { background: #166534; color: #bbf7d0; }
        .badge-warning { background: #854d0e; color: #fef08a; }
        .badge-restricted { background: #9a3412; color: #fed7aa; }
        .badge-critical { background: #991b1b; color: #fecaca; }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 10px;
            padding: 16px;
        }
        .card h2 {
            font-size: 0.85rem;
            color: #94a3b8;
            margin-bottom: 6px;
            font-weight: 500;
        }
        .card .value { font-size: 1.5rem; font-weight: 700; color: #f8fafc; }
        .progress-wrap {
            background: #0f172a;
            border-radius: 999px;
            height: 8px;
            margin-top: 10px;
            overflow: hidden;
        }
        .progress-bar {
            height: 100%;
            background: #38bdf8;
            width: 0%;
            transition: width 0.3s ease;
        }

        .section {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .section h3 {
            font-size: 1rem;
            margin-bottom: 14px;
            color: #f1f5f9;
        }

        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td {
            text-align: left;
            padding: 10px 8px;
            border-bottom: 1px solid #334155;
        }
        th { color: #94a3b8; font-weight: 600; }

        .form-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 12px;
        }
        @media (max-width: 720px) {
            .form-row { grid-template-columns: 1fr; }
        }
        label { display: block; font-size: 0.85rem; color: #94a3b8; margin-bottom: 4px; }
        select, textarea {
            width: 100%;
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid #475569;
            border-radius: 6px;
            padding: 10px;
            font-family: inherit;
            font-size: 0.95rem;
        }
        textarea { resize: vertical; min-height: 90px; }
        button {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover { background: #1d4ed8; }
        button:disabled { background: #475569; cursor: not-allowed; }
        .btn-refresh {
            background: #334155;
            margin-top: 0;
            padding: 6px 12px;
            font-size: 0.85rem;
        }

        #result-box {
            margin-top: 16px;
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 6px;
            padding: 14px;
            display: none;
        }
        .meta {
            font-size: 0.8rem;
            color: #38bdf8;
            margin-bottom: 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        .content { white-space: pre-wrap; color: #e2e8f0; }
        .error { color: #f87171; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Personal Capability OS — AI Gateway Dashboard</h1>
            <div style="display:flex; align-items:center; gap:10px;">
                <span id="budget-mode-badge" class="badge badge-normal">LOADING...</span>
                <button type="button" id="btn-refresh" class="btn-refresh">Refresh Data</button>
                <a href="/chat" class="btn-refresh" style="text-decoration:none;display:inline-block;margin-top:0;">Chat</a>
                <a href="/memory" class="btn-refresh" style="text-decoration:none;display:inline-block;margin-top:0;">Memori</a>
                <a href="/tasks" class="btn-refresh" style="text-decoration:none;display:inline-block;margin-top:0;">Tugas</a>
                <a href="/ai-settings" class="btn-refresh" style="text-decoration:none;display:inline-block;margin-top:0;">Pengaturan AI</a>
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn-refresh">Keluar</button>
                </form>
            </div>
        </header>

        <!-- Kartu Status BudgetAllocator & Ringkasan Global -->
        <div class="grid">
            <div class="card">
                <h2>Token Terpakai Hari Ini</h2>
                <div class="value" id="budget-used">-</div>
                <div style="font-size:0.8rem; color:#94a3b8;" id="budget-detail">Batas: -</div>
                <div class="progress-wrap">
                    <div class="progress-bar" id="budget-bar"></div>
                </div>
            </div>
            <div class="card">
                <h2>Total Request (All Time)</h2>
                <div class="value" id="stat-requests">-</div>
                <div style="font-size:0.8rem; color:#94a3b8;" id="stat-fallback">Fallback: -</div>
            </div>
            <div class="card">
                <h2>Success Rate</h2>
                <div class="value" id="stat-success">-</div>
                <div style="font-size:0.8rem; color:#94a3b8;" id="stat-failed">Failed: -</div>
            </div>
            <div class="card">
                <h2>Rata-rata Latency</h2>
                <div class="value" id="stat-latency">-</div>
                <div style="font-size:0.8rem; color:#94a3b8;" id="stat-tokens">Actual / Est: -</div>
            </div>
        </div>

        <!-- Tabel Rincian per Provider -->
        <div class="section">
            <h3>Ringkasan per Provider (ai_usage_logs v1.0)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Provider</th>
                        <th>Total Req</th>
                        <th>Success Rate</th>
                        <th>Fallback</th>
                        <th>Actual Tokens</th>
                        <th>Est. Tokens</th>
                        <th>Avg Latency</th>
                    </tr>
                </thead>
                <tbody id="providers-tbody">
                    <tr><td colspan="7" style="color:#94a3b8;">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>

        <!-- Form Uji Kirim Prompt ke ModelRouter v1.0 (Sync / Async) -->
        <div class="section">
            <h3>Uji Kirim Prompt (ModelRouter v1.0)</h3>
            <form id="generate-form">
                <div class="form-row">
                    <div>
                        <label for="exec_mode">Mode Eksekusi</label>
                        <select id="exec_mode" name="exec_mode">
                            <option value="sync">Sync (/api/ai/generate)</option>
                            <option value="async">Async Queue (/api/ai/generate-async)</option>
                        </select>
                    </div>
                    <div>
                        <label for="task_type">Task Type</label>
                        <select id="task_type" name="task_type">
                            <option value="summary">summary (lightweight)</option>
                            <option value="general">general (standard)</option>
                            <option value="classification">classification (lightweight)</option>
                            <option value="tagging">tagging (lightweight)</option>
                            <option value="coding">coding (coding/reasoning)</option>
                            <option value="architecture">architecture (reasoning)</option>
                            <option value="analysis">analysis (reasoning)</option>
                        </select>
                    </div>
                    <div>
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority">
                            <option value="normal">normal</option>
                            <option value="low">low</option>
                            <option value="high">high</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="prompt">Prompt</label>
                    <textarea id="prompt" name="prompt" placeholder="Tulis prompt di sini..." required>Jawab 1 kalimat: apa fungsi utama Personal Capability OS?</textarea>
                </div>
                <button type="submit" id="btn-submit">Kirim ke ModelRouter</button>
            </form>

            <div id="result-box">
                <div class="meta" id="result-meta"></div>
                <div class="content" id="result-content"></div>
            </div>
        </div>
    </div>

    <script>
        let pollTimer = null;

        function stopPolling() {
            if (pollTimer !== null) {
                clearInterval(pollTimer);
                pollTimer = null;
            }
        }

        function setSubmitState(disabled, label) {
            $('#btn-submit').prop('disabled', disabled).text(label);
        }

        function renderSuccessResult(res, modeLabel) {
            const tokens = res.usage && res.usage.actual_tokens !== null
                ? res.usage.actual_tokens + ' (' + res.usage.source_type + ')'
                : 'estimated';

            $('#result-meta').html(
                '<span><strong>Mode:</strong> ' + modeLabel + '</span>' +
                '<span><strong>Provider:</strong> ' + res.provider + '</span>' +
                '<span><strong>Model:</strong> ' + res.model + '</span>' +
                '<span><strong>Tokens:</strong> ' + tokens + '</span>' +
                '<span><strong>Latency:</strong> ' + res.latency_ms + ' ms</span>'
            );
            $('#result-content').removeClass('error').text(res.content);
            loadDashboardData();
        }

        function startPolling(jobId) {
            let attempts = 0;
            const maxAttempts = 60; // ~90 detik dengan interval 1.5 detik

            pollTimer = setInterval(function () {
                attempts++;

                if (attempts > maxAttempts) {
                    stopPolling();
                    $('#result-meta').text('Status: Timeout (polling dihentikan)');
                    $('#result-content').addClass('error').text('Job ' + jobId + ' belum selesai dalam batas waktu.');
                    setSubmitState(false, 'Kirim ke ModelRouter');
                    return;
                }

                $.getJSON('/api/ai/jobs/' + encodeURIComponent(jobId))
                    .done(function (job) {
                        if (job.status === 'queued' || job.status === 'processing') {
                            $('#result-meta').html(
                                '<span><strong>Mode:</strong> Async Queue</span>' +
                                '<span><strong>Job ID:</strong> ' + jobId + '</span>' +
                                '<span><strong>Status:</strong> ' + job.status + ' (cek #' + attempts + ')</span>'
                            );
                            return;
                        }

                        stopPolling();

                        if (job.status === 'completed') {
                            renderSuccessResult(job, 'Async Queue');
                        } else {
                            $('#result-meta').text('Status: Gagal (' + job.status + ')');
                            $('#result-content').addClass('error').text(job.message || 'Eksekusi job gagal.');
                        }

                        setSubmitState(false, 'Kirim ke ModelRouter');
                    })
                    .fail(function (xhr) {
                        stopPolling();
                        const msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Gagal mengecek status job ' + jobId;
                        $('#result-meta').text('Status: Error Polling (' + xhr.status + ')');
                        $('#result-content').addClass('error').text(msg);
                        setSubmitState(false, 'Kirim ke ModelRouter');
                    });
            }, 1500);
        }

        function loadDashboardData() {
            // 1. Ambil status BudgetAllocator
            $.getJSON('/api/ai/budget')
                .done(function (res) {
                    const b = res.budget;
                    const mode = b.mode || 'normal';

                    $('#budget-mode-badge')
                        .text('MODE: ' + mode)
                        .attr('class', 'badge badge-' + mode);

                    $('#budget-used').text(Number(b.used_today).toLocaleString('id-ID'));
                    $('#budget-detail').text(
                        'Batas: ' + Number(b.daily_budget).toLocaleString('id-ID') +
                        ' (' + b.usage_percent + '%)'
                    );
                    $('#budget-bar').css('width', Math.min(100, b.usage_percent) + '%');
                })
                .fail(function () {
                    $('#budget-mode-badge').text('ERROR').attr('class', 'badge badge-critical');
                });

            // 2. Ambil ringkasan token & latency dari ai_usage_logs v1.0
            $.getJSON('/api/ai/summary')
                .done(function (res) {
                    const o = res.overall;
                    $('#stat-requests').text(o.total_requests);
                    $('#stat-fallback').text('Fallback: ' + o.fallback_requests);
                    $('#stat-success').text(o.success_rate + '%');
                    $('#stat-failed').text('Failed: ' + o.failed_requests);
                    $('#stat-latency').text(o.avg_latency_ms + ' ms');

                    const actual = Number(o.actual_tokens ?? 0).toLocaleString('id-ID');
                    const est = Number(o.estimated_tokens ?? 0).toLocaleString('id-ID');
                    $('#stat-tokens').text('Actual: ' + actual + ' | Est: ' + est);

                    const tbody = $('#providers-tbody').empty();
                    if (!res.providers || res.providers.length === 0) {
                        tbody.append('<tr><td colspan="7" style="color:#94a3b8;">Belum ada data log.</td></tr>');
                        return;
                    }

                    res.providers.forEach(function (p) {
                        const actualTokens = p.tokens.actual !== undefined ? p.tokens.actual : p.tokens.total;
                        const estTokens = p.tokens.estimated !== undefined ? p.tokens.estimated : 0;

                        tbody.append(
                            '<tr>' +
                                '<td><strong>' + p.provider + '</strong></td>' +
                                '<td>' + p.total_requests + '</td>' +
                                '<td>' + p.success_rate + '%</td>' +
                                '<td>' + p.fallback_requests + '</td>' +
                                '<td>' + Number(actualTokens).toLocaleString('id-ID') + '</td>' +
                                '<td>' + Number(estTokens).toLocaleString('id-ID') + '</td>' +
                                '<td>' + p.avg_latency_ms + ' ms</td>' +
                            '</tr>'
                        );
                    });
                });
        }

        $(function () {
            // Sesi habis -> kembali ke halaman login
            $(document).ajaxError(function (e, xhr) {
                if (xhr.status === 401) { window.location.href = '/login'; }
            });

            loadDashboardData();

            $('#btn-refresh').on('click', loadDashboardData);

            $('#generate-form').on('submit', function (e) {
                e.preventDefault();
                stopPolling();

                const mode = $('#exec_mode').val();
                const payload = {
                    prompt: $('#prompt').val(),
                    task_type: $('#task_type').val(),
                    priority: $('#priority').val()
                };

                $('#result-box').show();
                $('#result-content').removeClass('error').text('');

                if (mode === 'async') {
                    setSubmitState(true, 'Mengirim ke Queue...');
                    $('#result-meta').text('Mendaftarkan job ke Redis worker...');

                    $.ajax({
                        url: '/api/ai/generate-async',
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify(payload)
                    })
                    .done(function (res) {
                        setSubmitState(true, 'Menunggu Worker...');
                        $('#result-meta').html(
                            '<span><strong>Mode:</strong> Async Queue</span>' +
                            '<span><strong>Job ID:</strong> ' + res.job_id + '</span>' +
                            '<span><strong>Status:</strong> queued</span>'
                        );
                        startPolling(res.job_id);
                    })
                    .fail(function (xhr) {
                        const msg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Gagal mengirim job ke /api/ai/generate-async';
                        $('#result-meta').text('Status: Gagal (' + xhr.status + ')');
                        $('#result-content').addClass('error').text(msg);
                        setSubmitState(false, 'Kirim ke ModelRouter');
                    });

                    return;
                }

                // Mode Sync
                setSubmitState(true, 'Memproses...');
                $('#result-meta').text('Menghubungi ModelRouter...');

                $.ajax({
                    url: '/api/ai/generate',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify(payload)
                })
                .done(function (res) {
                    renderSuccessResult(res, 'Sync');
                })
                .fail(function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Terjadi kesalahan saat memanggil /api/ai/generate';
                    $('#result-meta').text('Status: Gagal (' + xhr.status + ')');
                    $('#result-content').addClass('error').text(msg);
                })
                .always(function () {
                    setSubmitState(false, 'Kirim ke ModelRouter');
                });
            });
        });
    </script>
</body>
</html>