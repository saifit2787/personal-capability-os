<?php

namespace App\Modules\AIGateway\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tool browser desktop lewat bridge HTTP lokal di host Windows.
 * Hanya mengirim aksi terbatas (buka, snapshot, klik, isi) dengan token Bearer.
 */
class BrowserTools
{
    public function definitions(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'browser_open',
                    'description' => 'Buka URL http/https di browser desktop Chrome lalu kembalikan snapshot halaman (elemen e1, e2, ...).',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'url' => ['type' => 'string', 'description' => 'URL lengkap http atau https'],
                        ],
                        'required' => ['url'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'browser_snapshot',
                    'description' => 'Ambil ulang daftar elemen interaktif dan teks halaman browser saat ini.',
                    'parameters' => ['type' => 'object', 'properties' => (object) []],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'browser_click',
                    'description' => 'Klik tombol/link di browser desktop. Utamakan ref dari snapshot (mis. e3), atau selector CSS/text.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'ref' => ['type' => 'string', 'description' => 'Ref elemen dari snapshot, mis. e3'],
                            'selector' => ['type' => 'string', 'description' => 'Selector CSS bila ref tidak tersedia'],
                            'text' => ['type' => 'string', 'description' => 'Teks tombol/link bila ref dan selector tidak tersedia'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'browser_fill',
                    'description' => 'Isi input/textarea/select di browser desktop memakai ref dari snapshot atau selector CSS.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'ref' => ['type' => 'string', 'description' => 'Ref elemen dari snapshot, mis. e2'],
                            'selector' => ['type' => 'string', 'description' => 'Selector CSS bila ref tidak tersedia'],
                            'value' => ['type' => 'string', 'description' => 'Nilai yang diisi'],
                        ],
                        'required' => ['value'],
                    ],
                ],
            ],
        ];
    }

    public function handles(string $name): bool
    {
        return in_array($name, ['browser_open', 'browser_snapshot', 'browser_click', 'browser_fill'], true);
    }

    public function execute(string $name, array $arguments): array
    {
        if (! config('browser_tools.enabled', true)) {
            return ['error' => 'Tool browser dinonaktifkan.'];
        }

        $token = trim((string) config('browser_tools.token'));
        if ($token === '') {
            return ['error' => 'Token bridge browser belum diatur (BROWSER_TOOLS_TOKEN).'];
        }

        $payload = match ($name) {
            'browser_open' => ['url' => trim((string) ($arguments['url'] ?? ''))],
            'browser_snapshot' => [],
            'browser_click' => array_filter([
                'ref' => isset($arguments['ref']) ? trim((string) $arguments['ref']) : null,
                'selector' => isset($arguments['selector']) ? trim((string) $arguments['selector']) : null,
                'text' => isset($arguments['text']) ? trim((string) $arguments['text']) : null,
            ], fn ($value) => filled($value)),
            'browser_fill' => array_filter([
                'ref' => isset($arguments['ref']) ? trim((string) $arguments['ref']) : null,
                'selector' => isset($arguments['selector']) ? trim((string) $arguments['selector']) : null,
                'value' => isset($arguments['value']) ? (string) $arguments['value'] : null,
            ], fn ($value) => $value !== null),
            default => ['error' => 'Tool browser tidak dikenal.'],
        };

        if (isset($payload['error'])) {
            return $payload;
        }

        if ($name === 'browser_open') {
            $url = (string) ($payload['url'] ?? '');
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if ($url === '' || ! in_array($scheme, ['http', 'https'], true)) {
                return ['error' => 'URL tidak valid. Gunakan http atau https.'];
            }
        }

        if (in_array($name, ['browser_click', 'browser_fill'], true) && blank($payload['ref'] ?? null) && blank($payload['selector'] ?? null)) {
            if ($name === 'browser_click' && blank($payload['text'] ?? null)) {
                return ['error' => 'Sertakan ref, selector, atau text.'];
            }
            if ($name === 'browser_fill') {
                return ['error' => 'Sertakan ref atau selector.'];
            }
        }

        if ($name === 'browser_snapshot') {
            $payload = (object) [];
        }

        $endpoint = match ($name) {
            'browser_open' => '/open',
            'browser_snapshot' => '/snapshot',
            'browser_click' => '/click',
            'browser_fill' => '/fill',
            default => null,
        };

        if ($endpoint === null) {
            return ['error' => 'Tool browser tidak dikenal.'];
        }

        try {
            $response = Http::timeout((int) config('browser_tools.timeout', 30))
                ->withToken($token)
                ->acceptJson()
                ->post(rtrim((string) config('browser_tools.url'), '/').$endpoint, $payload);
        } catch (Throwable $e) {
            return ['error' => 'Bridge browser tidak dapat dihubungi: '.$e->getMessage()];
        }

        if (! $response->successful()) {
            $message = $response->json('error');
            if (! is_string($message) || $message === '') {
                $message = 'Bridge browser mengembalikan HTTP '.$response->status().'.';
            }

            return ['error' => $message];
        }

        $data = $response->json();
        if (! is_array($data)) {
            return ['error' => 'Respons bridge browser tidak valid.'];
        }

        $maxChars = max(1000, (int) config('browser_tools.max_snapshot_chars', 4000));
        if (isset($data['text']) && is_string($data['text']) && mb_strlen($data['text']) > $maxChars) {
            $data['text'] = mb_substr($data['text'], 0, $maxChars).' …[dipotong]';
        }
        if (isset($data['elements']) && is_string($data['elements']) && mb_strlen($data['elements']) > $maxChars) {
            $data['elements'] = mb_substr($data['elements'], 0, $maxChars).' …[dipotong]';
        }

        return $data;
    }
}
