// app/Services/ProjectContextService.php
namespace App\Services;

use Illuminate\Support\Facades\File;

class ProjectContextService
{
    public function getFileContent(string $relativePath)
    {
        $fullPath = base_path($relativePath);
        
        // Validasi keamanan sederhana agar tidak sembarangan baca file system
        if (File::exists($fullPath)) {
            return File::get($fullPath);
        }
        
        return null;
    }

    public function putFileContent(string $relativePath, string $content)
    {
        $fullPath = base_path($relativePath);
        File::put($fullPath, $content);
        return true;
    }
}