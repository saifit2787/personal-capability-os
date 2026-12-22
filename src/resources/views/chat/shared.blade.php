<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $conversation->title ?: 'Percakapan dibagikan' }} — Personal Capability OS</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #0b0f1a; color: #e6e9f2; font: 15px/1.6 system-ui, sans-serif; }
        main { width: min(800px, 100%); margin: 0 auto; padding: 32px 20px 60px; }
        header { border-bottom: 1px solid #252e42; padding-bottom: 18px; margin-bottom: 24px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .notice, .meta { color: #94a3b8; font-size: 13px; }
        article { margin: 0 0 24px; }
        .role { color: #94a3b8; font-size: 12px; margin-bottom: 6px; }
        .content { white-space: pre-wrap; overflow-wrap: anywhere; background: #111827; border-radius: 12px; padding: 14px 16px; }
        .user .content { background: #3730a3; }
        .meta { margin-top: 6px; }
    </style>
</head>
<body>
<main>
    <header>
        <h1>{{ $conversation->title ?: 'Percakapan dibagikan' }}</h1>
        <div class="notice">Tautan baca-saja{{ $conversation->project ? ' · Proyek: ' . $conversation->project->title : '' }}</div>
    </header>
    @foreach ($conversation->messages as $message)
        <article class="{{ $message->role === 'user' ? 'user' : 'assistant' }}">
            <div class="role">{{ $message->role === 'user' ? 'Pengguna' : 'AI' }}</div>
            <div class="content">{{ $message->content }}</div>
            @if ($message->role === 'assistant' && ($message->provider_name || $message->model_key))
                <div class="meta">{{ $message->provider_name }}{{ $message->model_key ? ' · ' . $message->model_key : '' }}</div>
            @endif
        </article>
    @endforeach
</main>
</body>
</html>
