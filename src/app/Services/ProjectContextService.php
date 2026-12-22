<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

class ProjectContextService
{
    private const MAX_FILE_SIZE = 262144; // 256 KB

    private const BLOCKED_DIRECTORIES = [
        '.git',
        'vendor',
        'node_modules',
        'storage',
        'bootstrap/cache',
    ];

    private const BLOCKED_FILES = [
        '.env',
        '.env.*',
        'auth.json',
        'id_rsa',
        'id_ed25519',
    ];

    public function listDirectory(string $relativePath = ''): array
    {
        $path = trim(str_replace('\\', '/', $relativePath), '/');
        if ($path !== '') {
            $this->validateRelativePath($path);
        }
        $directory = realpath(base_path($path));
        $base = realpath(base_path());
        if ($directory === false || !is_dir($directory) || !str_starts_with($directory, rtrim($base, DIRECTORY_SEPARATOR))) {
            throw new InvalidArgumentException('Direktori proyek tidak ditemukan atau tidak valid.');
        }
        $items = [];
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            $relative = trim(($path ? $path . '/' : '') . $entry, '/');
            try {
                if (is_dir(base_path($relative))) {
                    $this->validateRelativePath($relative . '/placeholder');
                    $items[] = ['path' => $relative, 'type' => 'directory'];
                } elseif ($this->getFileContent($relative) !== null) {
                    $items[] = ['path' => $relative, 'type' => 'file'];
                }
            } catch (InvalidArgumentException | RuntimeException) {}
            if (count($items) >= 200) break;
        }
        return $items;
    }

    public function searchFiles(string $query, string $directory = ''): array
    {
        if (trim($query) === '') throw new InvalidArgumentException('Kata pencarian wajib diisi.');
        $results = [];
        foreach ($this->listDirectory($directory) as $item) {
            if ($item['type'] === 'directory') {
                foreach ($this->searchFilesInDirectory($query, $item['path'], 200 - count($results)) as $match) $results[] = $match;
            } else {
                $content = $this->getFileContent($item['path']);
                if ($content !== null && stripos($content, $query) !== false) $results[] = $item['path'];
            }
            if (count($results) >= 200) break;
        }
        return $results;
    }

    private function searchFilesInDirectory(string $query, string $directory, int $remaining): array
    {
        if ($remaining <= 0) return [];
        $results = [];
        foreach ($this->listDirectory($directory) as $item) {
            if ($item['type'] === 'directory') $results = array_merge($results, $this->searchFilesInDirectory($query, $item['path'], $remaining - count($results)));
            else {
                $content = $this->getFileContent($item['path']);
                if ($content !== null && stripos($content, $query) !== false) $results[] = $item['path'];
            }
            if (count($results) >= $remaining) break;
        }
        return $results;
    }

    public function getFileContent(string $relativePath): ?string
    {
        $fullPath = $this->resolveExistingFile($relativePath);

        if ($fullPath === null) {
            return null;
        }

        $size = filesize($fullPath);
        if ($size === false || $size > self::MAX_FILE_SIZE) {
            throw new RuntimeException('File terlalu besar untuk dibaca melalui Chat.');
        }

        return File::get($fullPath);
    }

    public function putFileContent(string $relativePath, string $content): bool
    {
        $fullPath = $this->resolveExistingFile($relativePath);

        if ($fullPath === null) {
            throw new InvalidArgumentException('File tujuan tidak ditemukan. Fitur edit hanya dapat mengubah file yang sudah ada.');
        }

        if (strlen($content) > self::MAX_FILE_SIZE) {
            throw new RuntimeException('Konten melebihi batas 256 KB.');
        }

        if (!is_writable($fullPath)) {
            throw new RuntimeException('File tidak memiliki izin tulis.');
        }

        return file_put_contents($fullPath, $content, LOCK_EX) !== false;
    }

    private function resolveExistingFile(string $relativePath): ?string
    {
        $path = str_replace('\\', '/', trim($relativePath));

        $this->validateRelativePath($path);

        $baseDirectory = realpath(base_path());
        $fullPath = realpath(base_path($path));

        if ($baseDirectory === false || $fullPath === false || !is_file($fullPath)) {
            return null;
        }

        $prefix = rtrim($baseDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($fullPath, $prefix)) {
            throw new InvalidArgumentException('Path berada di luar direktori proyek.');
        }

        return $fullPath;
    }

    private function validateRelativePath(string $path): void
    {

        if (
            $path === ''
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:/', $path)
        ) {
            throw new InvalidArgumentException('Path file tidak valid.');
        }

        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidArgumentException('Path traversal tidak diizinkan.');
            }
        }

        foreach (self::BLOCKED_DIRECTORIES as $blockedDirectory) {
            if ($path === $blockedDirectory || str_starts_with($path, $blockedDirectory . '/')) {
                throw new InvalidArgumentException('Direktori ini tidak boleh diakses melalui Chat.');
            }
        }

        $fileName = basename($path);
        foreach (self::BLOCKED_FILES as $pattern) {
            if (fnmatch($pattern, $fileName, FNM_CASEFOLD)) {
                throw new InvalidArgumentException('File sensitif tidak boleh diakses melalui Chat.');
            }
        }

    }
}
