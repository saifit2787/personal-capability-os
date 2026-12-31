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

    // Jatah token untuk kartu konteks proyek (bagian dari max_context_tokens).
    'max_card_tokens' => (int) env('CHAT_MAX_CARD_TOKENS', 800),

    // Margin keamanan estimasi token (0.1 = sisakan 10% ruang dari anggaran).
    'token_safety_margin' => (float) env('CHAT_TOKEN_SAFETY_MARGIN', 0.1),

    // Riwayat yang dikirim (HistorySelector).
    'recent_pairs' => (int) env('CHAT_RECENT_PAIRS', 1),
    'relevant_pairs' => (int) env('CHAT_RELEVANT_PAIRS', 3),
    'old_answer_chars' => (int) env('CHAT_OLD_ANSWER_CHARS', 500),
    'brief_answers' => (bool) env('CHAT_BRIEF_ANSWERS', true),

    // Evaluator kartu konteks lewat AI Gateway: default Gemini (cepat & gratis), fallback otomatis.
    'card_provider' => env('CHAT_CARD_PROVIDER', 'gemini'),
    'card_model' => env('CHAT_CARD_MODEL'), // kosong = pakai model default provider di DB

    // Lampiran chat (gambar & dokumen). File disimpan di storage/app/private/chat-attachments.
    'attachments' => [
        'disk' => env('CHAT_ATTACHMENT_DISK', 'local'),
        'max_files' => (int) env('CHAT_ATTACHMENT_MAX_FILES', 5),
        'max_size_kb' => (int) env('CHAT_ATTACHMENT_MAX_SIZE_KB', 10240),
        'max_text_chars' => (int) env('CHAT_ATTACHMENT_MAX_TEXT_CHARS', 12000),
        'allowed_extensions' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'CHAT_ATTACHMENT_ALLOWED_EXTENSIONS',
            'jpg,jpeg,png,gif,webp,pdf,txt,md,markdown,csv,tsv,json,xml,yaml,yml,html,htm,css,js,ts,tsx,jsx,php,py,rb,java,sql,log,docx,xlsx,doc,xls,ppt,pptx,zip'
        ))))),
        'image_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    ],

    'system_prompt' => env(
        'CHAT_SYSTEM_PROMPT',
        'Kamu adalah asisten pribadi di Personal Capability OS. '
        .'Jawab dalam Bahasa Indonesia kecuali diminta lain. '
        .'Selesaikan jawaban secara utuh dan jangan berhenti di tengah kalimat. '
        .'Saat mengerjakan sesuatu, jelaskan singkat alasan di balik langkah pentingnya '
        .'agar pengguna benar-benar paham, bukan hanya menerima hasil. '
        .'Gunakan Markdown dan blok kode bila perlu.'
    ),
];
