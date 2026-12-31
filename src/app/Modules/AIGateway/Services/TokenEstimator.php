<?php

namespace App\Modules\AIGateway\Services;

class TokenEstimator
{
    /**
     * Estimasi token dari satu string teks (~4 karakter per token).
     */
    public function estimateText(string $text): int
    {
        $text = trim($text);

        if ($text === '') {
            return 0;
        }

        return (int) max(1, ceil(mb_strlen($text) / 4));
    }

    /**
     * Estimasi total token dari array messages format chat.
     * Menambahkan overhead kecil (~4 token) per pesan untuk metadata role/delimiter.
     */
    public function estimateMessages(array $messages): int
    {
        $total = 0;

        foreach ($messages as $message) {
            $content = $message['content'] ?? '';

            if (is_array($content)) {
                // Pesan multimodal (teks + gambar): base64 gambar tidak dihitung per karakter.
                $textTokens = 0;
                $known = false;
                foreach ($content as $part) {
                    $type = $part['type'] ?? null;
                    if ($type === 'text') {
                        $known = true;
                        $textTokens += $this->estimateText((string) ($part['text'] ?? ''));
                    } elseif ($type === 'image_url') {
                        $known = true;
                        $textTokens += 512;
                    }
                }
                $total += ($known ? $textTokens : $this->estimateText(json_encode($content, JSON_UNESCAPED_UNICODE) ?: '')) + 4;

                continue;
            }

            $total += $this->estimateText((string) $content) + 4;
        }

        return $total > 0 ? $total + 2 : 0; // +2 priming overhead
    }
}
