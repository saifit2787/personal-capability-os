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
                $content = json_encode($content, JSON_UNESCAPED_UNICODE) ?: '';
            }

            $total += $this->estimateText((string) $content) + 4;
        }

        return $total > 0 ? $total + 2 : 0; // +2 priming overhead
    }
}