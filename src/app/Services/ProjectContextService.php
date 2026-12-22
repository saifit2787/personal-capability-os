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
}
