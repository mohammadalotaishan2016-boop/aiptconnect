<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\TaskOps\Http\Requests\TaskOpsAssistantChatRequest;
use Modules\TaskOps\Services\TaskOpsAssistantService;

class TaskOpsAssistantController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:taskops-assistant-use', ['only' => ['index', 'chat']]);
    }

    public function index(Request $request, TaskOpsAssistantService $assistant)
    {
        return view('taskops::assistant.index', [
            'assistantEnabled' => $assistant->isEnabled(),
            'assistantConfigured' => $assistant->isConfigured(),
            'model' => config('taskops.assistant.model'),
        ]);
    }

    public function chat(TaskOpsAssistantChatRequest $request, TaskOpsAssistantService $assistant): JsonResponse
    {
        $message = trim((string) $request->input('message'));
        $history = $request->input('history', []);
        if (! is_array($history)) {
            $history = [];
        }

        $result = $assistant->chat($message, $history);

        if (! $result['ok']) {
            return response()->json([
                'ok' => false,
                'error' => $result['error'] ?? 'Unknown error.',
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'reply' => $result['reply'],
        ]);
    }
}
