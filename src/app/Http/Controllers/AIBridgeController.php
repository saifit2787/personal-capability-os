// app/Http/Controllers/AIBridgeController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ProjectContextService;

class AIBridgeController extends Controller
{
    protected $projectService;

    public function __construct(ProjectContextService $projectService)
    {
        $this->projectService = $projectService;
    }

    public function readCode(Request $request)
    {
        $path = $request->input('path'); // cth: app/Http/Controllers/HomeController.php
        $content = $this->projectService->getFileContent($path);

        return response()->json([
            'path' => $path,
            'content' => $content
        ]);
    }

    public function writeCode(Request $request)
    {
        $path = $request->input('path');
        $content = $request->input('content');
        
        $this->projectService->putFileContent($path, $content);

        return response()->json([
            'status' => 'success',
            'message' => "File $path berhasil diperbarui."
        ]);
    }
}