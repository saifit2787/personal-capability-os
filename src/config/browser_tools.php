<?php

return [

    // Tool browser desktop dikirim ke model hanya jika checkbox tools aktif dan bridge hidup.
    'enabled' => (bool) env('BROWSER_TOOLS_ENABLED', true),

    // Bridge HTTP lokal di host Windows (browser-bridge/server.js).
    'url' => rtrim((string) env('BROWSER_TOOLS_URL', 'http://host.docker.internal:4097'), '/'),
    'token' => (string) env('BROWSER_TOOLS_TOKEN', ''),
    'timeout' => (int) env('BROWSER_TOOLS_TIMEOUT', 30),
    'max_snapshot_chars' => (int) env('BROWSER_TOOLS_MAX_SNAPSHOT_CHARS', 4000),
];
