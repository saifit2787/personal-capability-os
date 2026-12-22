<?php

namespace App\Modules\AIGateway\Services;

use App\Services\ProjectContextService;
use InvalidArgumentException;
use RuntimeException;

class ProjectFileTools
{
    public function __construct(private ProjectContextService $files) {}

    public function definitions(): array
    {
        $path = ['type' => 'string', 'description' => 'Path relatif terhadap root proyek'];

        return array_map(fn ($name, $description, $parameters) => [
            'type' => 'function',
            'function' => ['name' => $name, 'description' => $description, 'parameters' => $parameters],
        ],
            ['read_project_file', 'search_project_files', 'list_project_directory', 'apply_project_edit'],
            ['Baca isi file proyek yang aman.', 'Cari teks dalam file proyek.', 'Daftar file pada direktori proyek.', 'Buat usulan konten pengganti file. Perubahan tidak diterapkan otomatis; minta persetujuan pengguna.'],
            [
                ['type' => 'object', 'properties' => ['path' => $path], 'required' => ['path']],
                ['type' => 'object', 'properties' => ['query' => ['type' => 'string'], 'directory' => $path], 'required' => ['query']],
                ['type' => 'object', 'properties' => ['path' => $path]],
                ['type' => 'object', 'properties' => ['path' => $path, 'content' => ['type' => 'string'], 'expected_sha256' => ['type' => 'string']], 'required' => ['path', 'content', 'expected_sha256']],
            ]
        );
    }

    public function execute(string $name, array $arguments): array
    {
        try {
            $path = (string) ($arguments['path'] ?? '');
            return match ($name) {
                'read_project_file' => $this->read($path),
                'search_project_files' => $this->files->searchFiles((string) ($arguments['query'] ?? ''), (string) ($arguments['directory'] ?? '')),
                'list_project_directory' => $this->files->listDirectory($path),
                // Apply file remains behind the existing explicit approval endpoint.
                'apply_project_edit' => ['status' => 'approval_required', 'path' => $path, 'content' => $arguments['content'] ?? '', 'expected_sha256' => $arguments['expected_sha256'] ?? null],
                default => ['error' => 'Tool tidak dikenal.'],
            };
        } catch (InvalidArgumentException | RuntimeException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function read(string $path): array
    {
        $content = $this->files->getFileContent($path);
        return $content === null ? ['error' => 'File tidak ditemukan.'] : ['path' => $path, 'content' => $content, 'sha256' => hash('sha256', $content)];
    }
}
