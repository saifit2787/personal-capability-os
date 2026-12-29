<?php

namespace App\Modules\AIGateway\Services;

use App\Modules\AIGateway\Models\AIModel;
use App\Modules\AIGateway\Models\AIProviderKey;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class ConnectionTester
{
    private const MAX_ERROR_LENGTH = 500;

    /**
     * Uji koneksi satu API key ke provider-nya dengan request minimal.
     *
     * @return array{
     *     result: string,
     *     test_status: string,
     *     message: string,
     *     http_status: int|null,
     *     latency_ms: int,
     *     model_key: string|null,
     *     key: AIProviderKey
     * }
     */
    public function test(AIProviderKey $key, ?AIModel $model = null): array
    {
        $provider = $key->provider;
        $modelKey = $model?->model_key;

        if (! $provider) {
            return $this->finish($key, 'config_error', 'Provider untuk API key ini tidak ditemukan.', null, 0, $modelKey);
        }

        if (! $model) {
            return $this->finish($key, 'config_error', 'Model aktif belum tersedia untuk provider ini.', null, 0, $modelKey);
        }

        try {
            $apiKey = trim((string) $key->api_key);
        } catch (DecryptException) {
            return $this->finish($key, 'config_error', 'API key tidak dapat didekripsi. Periksa APP_KEY.', null, 0, $modelKey);
        }

        if ($apiKey === '') {
            return $this->finish($key, 'config_error', 'API key kosong.', null, 0, $modelKey);
        }

        $driver = (string) ($provider->driver ?: config("ai.providers.{$provider->name}.driver", ''));
        $baseUrl = rtrim(trim((string) ($provider->base_url ?: config("ai.providers.{$provider->name}.base_url", ''))), '/');
        $timeout = max(1, (int) ($provider->timeout ?: config("ai.providers.{$provider->name}.timeout", 30)));

        if ($baseUrl === '') {
            return $this->finish($key, 'config_error', 'Base URL provider belum diatur.', null, 0, $modelKey, $apiKey);
        }

        if (! in_array($driver, ['openai_compatible', 'gemini'], true)) {
            return $this->finish($key, 'config_error', "Driver [{$driver}] belum didukung untuk tes koneksi.", null, 0, $modelKey, $apiKey);
        }

        if ($driver === 'gemini') {
            $url = "{$baseUrl}/models/".rawurlencode((string) $modelKey).':generateContent';
            $headers = ['x-goog-api-key' => $apiKey];
            $payload = [
                'contents' => [['role' => 'user', 'parts' => [['text' => 'ping']]]],
                'generationConfig' => ['maxOutputTokens' => 1],
            ];
        } else {
            $url = "{$baseUrl}/chat/completions";
            $headers = ['Authorization' => 'Bearer '.$apiKey];
            $payload = [
                'model' => $modelKey,
                'messages' => [['role' => 'user', 'content' => 'ping']],
                'max_tokens' => 1,
            ];
        }

        $startedAt = hrtime(true);

        try {
            $response = Http::withHeaders($headers)
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                ->acceptJson()
                ->post($url, $payload);

            $latencyMs = $this->elapsedMs($startedAt);
        } catch (ConnectionException $e) {
            $latencyMs = $this->elapsedMs($startedAt);
            $detail = $this->redact($e->getMessage(), $apiKey);

            if (preg_match('/cURL error 28|operation timed out|timed out|timeout/i', $detail) === 1) {
                return $this->finish(
                    $key,
                    'timeout',
                    "Permintaan melewati batas waktu ({$timeout} detik).",
                    null,
                    $latencyMs,
                    $modelKey,
                    $apiKey,
                );
            }

            return $this->finish(
                $key,
                'connection_error',
                'Gagal terhubung ke provider: '.$detail,
                null,
                $latencyMs,
                $modelKey,
                $apiKey,
            );
        } catch (Throwable $e) {
            $latencyMs = $this->elapsedMs($startedAt);

            return $this->finish(
                $key,
                'http_error',
                'Terjadi kesalahan saat menghubungi provider: '.$this->redact($e->getMessage(), $apiKey),
                null,
                $latencyMs,
                $modelKey,
                $apiKey,
            );
        }

        $httpStatus = $response->status();

        if ($response->successful()) {
            $json = $response->json();

            if (is_array($json) && ! array_key_exists('error', $json)) {
                return $this->finish(
                    $key,
                    'ok',
                    "Koneksi berhasil (HTTP {$httpStatus}).",
                    $httpStatus,
                    $latencyMs,
                    $modelKey,
                    $apiKey,
                );
            }

            $detail = $this->formatErrorDetail($response);

            return $this->finish(
                $key,
                'invalid_response',
                "Respons provider tidak valid (HTTP {$httpStatus}).".($detail !== '' ? ' '.$detail : ''),
                $httpStatus,
                $latencyMs,
                $modelKey,
                $apiKey,
            );
        }

        [$status, $label] = match (true) {
            $httpStatus === 401, $httpStatus === 403 => ['invalid_key', 'API key ditolak atau izin kurang'],
            $httpStatus === 404 => ['not_found', 'Endpoint atau model tidak ditemukan'],
            $httpStatus === 429 => ['rate_limited', 'Rate limit atau kuota terlampaui'],
            $httpStatus === 400, $httpStatus === 422 => ['bad_request', 'Permintaan ditolak provider'],
            $httpStatus >= 500 => ['server_error', 'Provider mengalami gangguan server'],
            default => ['http_error', 'Provider mengembalikan error HTTP'],
        };

        $detail = $this->formatErrorDetail($response);
        $message = "{$label} (HTTP {$httpStatus}).";

        if ($detail !== '') {
            $message .= ' '.$detail;
        }

        if ($httpStatus === 429) {
            $retryAfter = trim((string) $response->header('Retry-After'));
            if ($retryAfter !== '') {
                $message .= ' Retry-After: '.$retryAfter.'.';
            }
        }

        return $this->finish($key, $status, $message, $httpStatus, $latencyMs, $modelKey, $apiKey);
    }

    protected function elapsedMs(int $startedAt): int
    {
        return (int) round((hrtime(true) - $startedAt) / 1_000_000);
    }

    protected function formatErrorDetail(Response $response): string
    {
        $json = $response->json();

        if (is_array($json)) {
            $error = $json['error'] ?? null;

            if (is_array($error)) {
                foreach (['message', 'detail'] as $field) {
                    if (isset($error[$field]) && is_scalar($error[$field]) && trim((string) $error[$field]) !== '') {
                        return trim((string) $error[$field]);
                    }
                }

                $encoded = json_encode($error, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if (is_string($encoded) && $encoded !== '') {
                    return $encoded;
                }
            }

            if (is_string($error) && trim($error) !== '') {
                return trim($error);
            }

            foreach (['message', 'detail'] as $field) {
                if (isset($json[$field]) && is_string($json[$field]) && trim($json[$field]) !== '') {
                    return trim($json[$field]);
                }
            }
        }

        $body = trim((string) $response->body());

        return $body === '' ? '' : mb_substr($body, 0, 1000);
    }

    protected function finish(
        AIProviderKey $key,
        string $status,
        string $message,
        ?int $httpStatus,
        int $latencyMs,
        ?string $modelKey,
        ?string $apiKey = null,
    ): array {
        $message = trim($this->redact($message, $apiKey));

        if (mb_strlen($message) > self::MAX_ERROR_LENGTH) {
            $message = mb_substr($message, 0, self::MAX_ERROR_LENGTH - 1).'…';
        }

        $ok = $status === 'ok';

        $key->forceFill([
            'last_test_status' => $status,
            'last_test_at' => now(),
            'last_error' => $ok ? null : $message,
        ] + ($ok ? ['cooldown_until' => null] : []))->save();

        return [
            'result' => $ok ? 'ok' : 'failed',
            'test_status' => $status,
            'message' => $message,
            'http_status' => $httpStatus,
            'latency_ms' => $latencyMs,
            'model_key' => $modelKey,
            'key' => $key->fresh() ?? $key,
        ];
    }

    /**
     * Samarkan API key asli, URL-encoded, header Authorization, dan query ?key=
     * sebelum pesan error disimpan atau dikirim ke browser.
     */
    protected function redact(string $message, ?string $apiKey = null): string
    {
        $clean = $message;

        if (filled($apiKey)) {
            $secret = (string) $apiKey;
            $masked = AIProviderKey::maskString($secret);

            foreach (array_unique([$secret, rawurlencode($secret), urlencode($secret)]) as $variant) {
                if ($variant !== '') {
                    $clean = str_replace($variant, $masked, $clean);
                }
            }
        }

        $patterns = [
            '/([?&]key=)[^&\s"\']+/i' => '$1[REDACTED]',
            '/(Bearer\s+)[A-Za-z0-9._\-]+/i' => '$1[REDACTED]',
            '/(x-goog-api-key\s*[:=]\s*)[^\s"\']+/i' => '$1[REDACTED]',
            '/\b(?:sk-[A-Za-z0-9_\-]{8,}|oc_sk_[A-Za-z0-9_\-]+|AIza[A-Za-z0-9_\-]{10,}|gsk_[A-Za-z0-9_\-]{8,}|cfut_[A-Za-z0-9_\-]+)/' => '[REDACTED]',
        ];

        foreach ($patterns as $pattern => $replacement) {
            $clean = preg_replace($pattern, $replacement, $clean) ?? $clean;
        }

        return $clean;
    }
}
