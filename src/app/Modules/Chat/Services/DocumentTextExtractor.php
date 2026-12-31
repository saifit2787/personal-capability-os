<?php

namespace App\Modules\Chat\Services;

/**
 * Ekstraksi teks best-effort dari file lampiran tanpa dependensi eksternal.
 * Format yang didukung: teks biasa/kode, DOCX, XLSX, dan PDF sederhana.
 */
class DocumentTextExtractor
{
    private const TEXT_EXTENSIONS = [
        'txt', 'md', 'markdown', 'csv', 'tsv', 'json', 'xml', 'yaml', 'yml', 'html', 'htm',
        'css', 'js', 'mjs', 'cjs', 'ts', 'tsx', 'jsx', 'php', 'py', 'rb', 'java', 'kt',
        'sql', 'log', 'ini', 'conf', 'env', 'toml', 'sh', 'bash', 'bat', 'ps1', 'c', 'h',
        'cpp', 'hpp', 'cs', 'go', 'rs', 'vue', 'blade',
    ];

    public function extract(string $absolutePath, string $extension): ?string
    {
        $extension = strtolower($extension);

        if (in_array($extension, self::TEXT_EXTENSIONS, true)) {
            return $this->readText($absolutePath);
        }

        return match ($extension) {
            'docx' => $this->extractDocx($absolutePath),
            'xlsx' => $this->extractXlsx($absolutePath),
            'pdf' => $this->extractPdf($absolutePath),
            default => null,
        };
    }

    private function readText(string $path): ?string
    {
        $content = @file_get_contents($path);
        if ($content === false) {
            return null;
        }

        // Buang UTF-8 BOM jika ada.
        return preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
    }

    private function extractDocx(string $path): ?string
    {
        $entries = $this->readZipEntries($path, ['word/document.xml']);
        $xml = $entries['word/document.xml'] ?? null;
        if ($xml === null) {
            return null;
        }

        $xml = str_replace(
            ['</w:p>', '<w:br/>', '<w:br />', '<w:tab/>', '<w:tab />'],
            ["\n", "\n", "\n", "\t", "\t"],
            $xml
        );
        $text = strip_tags($xml);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    private function extractXlsx(string $path): ?string
    {
        $entries = $this->readZipEntries($path, ['xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml']);
        $shared = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            preg_match_all('/<si[^>]*>(.*?)<\/si>/s', $entries['xl/sharedStrings.xml'], $items);
            foreach ($items[1] as $item) {
                preg_match_all('/<t[^>]*>(.*?)<\/t>/s', $item, $texts);
                $shared[] = html_entity_decode(implode('', $texts[1]), ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }

        $sheet = $entries['xl/worksheets/sheet1.xml'] ?? null;
        if ($sheet === null) {
            return $shared ? implode("\n", $shared) : null;
        }

        $rows = [];
        preg_match_all('/<row[^>]*>(.*?)<\/row>/s', $sheet, $rowMatches);
        foreach ($rowMatches[1] as $rowXml) {
            preg_match_all('/<c[^>]*?(?:\s+t="([^"]*)")?[^>]*>(.*?)<\/c>/s', $rowXml, $cellMatches, PREG_SET_ORDER);
            $cells = [];
            foreach ($cellMatches as $cell) {
                $type = $cell[1] ?? '';
                $inner = $cell[2] ?? '';
                if (preg_match('/<v[^>]*>(.*?)<\/v>/s', $inner, $v)) {
                    $value = html_entity_decode($v[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
                    if ($type === 's') {
                        $value = $shared[(int) $value] ?? $value;
                    }
                    $cells[] = $value;
                } elseif (preg_match('/<t[^>]*>(.*?)<\/t>/s', $inner, $t)) {
                    $cells[] = html_entity_decode($t[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
            }
            if ($cells !== []) {
                $rows[] = implode("\t", $cells);
            }
        }

        if ($rows !== []) {
            return implode("\n", $rows);
        }

        return $shared ? implode("\n", $shared) : null;
    }

    private function extractPdf(string $path): ?string
    {
        $data = @file_get_contents($path);
        if ($data === false) {
            return null;
        }

        $texts = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $data, $streams, PREG_SET_ORDER)) {
            foreach ($streams as $stream) {
                $chunk = $stream[1];
                $decoded = @gzuncompress($chunk);
                if ($decoded === false) {
                    $decoded = @gzinflate($chunk);
                }
                if ($decoded === false) {
                    $decoded = $chunk;
                }
                if (! preg_match('/BT(.*?)ET/s', $decoded, $block)) {
                    continue;
                }
                $part = $this->pdfTextFromBlock($block[1]);
                if (trim($part) !== '') {
                    $texts[] = $part;
                }
            }
        }

        $text = trim(implode("\n", $texts));

        // PDF dengan font CID/terkompresi khusus bisa menghasilkan teks acak; anggap gagal bila terlalu pendek.
        return mb_strlen($text) >= 10 ? $text : null;
    }

    private function pdfTextFromBlock(string $block): string
    {
        $out = '';
        // Ambil string di dalam tanda kurung yang diikuti operator Tj/TJ atau berada dalam array TJ.
        if (preg_match_all('/\((?:\\.|[^\\\\)])*\)\s*Tj|\[(.*?)\]\s*TJ/s', $block, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $segment = $match[0];
                if (preg_match_all('/\((?:\\.|[^\\\\)])*\)/s', $segment, $strings)) {
                    foreach ($strings[0] as $literal) {
                        $out .= $this->decodePdfLiteral(substr($literal, 1, -1));
                    }
                }
                $out .= "\n";
            }
        }

        return $out;
    }

    private function decodePdfLiteral(string $value): string
    {
        $value = preg_replace_callback('/\\\\([nrtbf()\\\\]|[0-7]{1,3})/', function ($m) {
            return match ($m[1]) {
                'n' => "\n",
                'r' => "\r",
                't' => "\t",
                'b' => "\x08",
                'f' => "\x0C",
                '(', ')', '\\' => $m[1],
                default => chr(octdec($m[1]) & 0xFF),
            };
        }, $value) ?? $value;

        // UTF-16BE yang diawali BOM (FE FF).
        if (str_starts_with($value, "\xFE\xFF")) {
            $value = mb_convert_encoding(substr($value, 2), 'UTF-8', 'UTF-16BE');
        }

        return $value;
    }

    /**
     * Baca entri ZIP tertentu secara manual (tanpa ekstensi zip).
     *
     * @param  array<int, string>  $wanted
     * @return array<string, string>
     */
    private function readZipEntries(string $path, array $wanted): array
    {
        $data = @file_get_contents($path);
        if ($data === false) {
            return [];
        }

        $eocdPos = strrpos($data, "PK\x05\x06");
        if ($eocdPos === false) {
            return [];
        }

        $eocd = unpack('vdisk/vcdDisk/vdiskEntries/ventries/Vsize/Voffset', substr($data, $eocdPos + 4, 18));
        $offset = (int) ($eocd['offset'] ?? 0);
        $entries = [];
        $count = (int) ($eocd['entries'] ?? 0);

        for ($i = 0; $i < $count; $i++) {
            if (substr($data, $offset, 4) !== "PK\x01\x02") {
                break;
            }
            $header = unpack(
                'vver/vmade/vflag/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnameLen/vextraLen/vcommentLen/vdisk/vinternal/Vexternal/VlocalOffset',
                substr($data, $offset + 4, 42)
            );
            $name = substr($data, $offset + 46, $header['nameLen']);
            $offset += 46 + $header['nameLen'] + $header['extraLen'] + $header['commentLen'];

            if (! in_array($name, $wanted, true)) {
                continue;
            }

            $local = (int) $header['localOffset'];
            if (substr($data, $local, 4) !== "PK\x03\x04") {
                continue;
            }
            $localHeader = unpack('vver/vflag/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnameLen/vextraLen', substr($data, $local + 4, 26));
            $start = $local + 30 + $localHeader['nameLen'] + $localHeader['extraLen'];
            $compressed = substr($data, $start, (int) $header['csize']);
            $content = $header['method'] === 0 ? $compressed : @gzinflate($compressed);
            if ($content !== false) {
                $entries[$name] = $content;
            }
        }

        return $entries;
    }
}
