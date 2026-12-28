<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OpenCode CLI (server HTTP dedicated)
    |--------------------------------------------------------------------------
    | Aplikasi berjalan di dalam Docker, sedangkan `opencode serve` berjalan di
    | host Windows. Kontainer memanggil server lewat host.docker.internal dengan
    | Basic Auth (username opencode + OPENCODE_SERVER_PASSWORD milik server).
    */
    'base_url' => env('OPENCODE_CLI_URL', 'http://host.docker.internal:4096'),
    'username' => env('OPENCODE_CLI_USERNAME', 'opencode'),
    'password' => env('OPENCODE_CLI_PASSWORD', ''),

    // Folder kerja (harus path host Windows, bukan path di dalam kontainer).
    'directory' => env('OPENCODE_CLI_DIRECTORY', 'D:\\projects\\personal-capability-os'),

    // Daftar root yang diizinkan, dipisah titik koma. Default: seluruh drive D:.
    'allowed_roots' => array_values(array_filter(array_map(
        'trim',
        explode(';', (string) env('OPENCODE_CLI_ALLOWED_ROOTS', 'D:\\'))
    ))),

    // Agen opencode: build (bisa tools) atau plan (baca saja).
    'agent' => env('OPENCODE_CLI_AGENT', 'build'),

    // Opsional: "provider/model". Kosong = default gratis opencode/deepseek-v4.1-flash-free
    // (jangan biarkan jatuh ke model default opencode yang bisa berbayar/gagal).
    'model' => env('OPENCODE_CLI_MODEL') ?: 'opencode/deepseek-v4.1-flash-free',

    // Batas waktu satu permintaan (detik), samakan dengan batas Nginx/FPM.
    'timeout' => (int) env('OPENCODE_CLI_TIMEOUT', 1200),
];
