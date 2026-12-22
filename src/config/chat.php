<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konteks percakapan
    |--------------------------------------------------------------------------
    | Riwayat percakapan disimpan di database dan DIKIRIM ULANG ke model yang
    | sedang menjawab di setiap pesan. Karena itu, pergantian model (fallback)
    | tidak memutus konteks. Batas di bawah ini menjaga ukuran konteks tetap
    | muat di model berjendela kecil: pesan paling lama dibuang lebih dulu.
    */
    'max_context_tokens' => (int) env('CHAT_MAX_CONTEXT_TOKENS', 6000),

    // Jatah token untuk blok memori pengguna di system prompt (bagian dari max_context_tokens).
    'max_memory_tokens' => (int) env('CHAT_MAX_MEMORY_TOKENS', 800),

    'system_prompt' => env(
        'CHAT_SYSTEM_PROMPT',
        'Kamu adalah asisten pribadi di Personal Capability OS. '
        . 'Jawab dalam Bahasa Indonesia kecuali diminta lain, ringkas dan langsung ke inti. '
        . 'Saat mengerjakan sesuatu, jelaskan singkat alasan di balik langkah pentingnya '
        . 'agar pengguna benar-benar paham, bukan hanya menerima hasil. '
        . 'Gunakan Markdown dan blok kode bila perlu.'
    ),
];
