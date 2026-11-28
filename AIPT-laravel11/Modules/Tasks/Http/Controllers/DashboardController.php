<?php

namespace Modules\Tasks\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Services\AnalyticsService;

class DashboardController extends Controller
{
    public function __construct(private AnalyticsService $analytics)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-dashboard-view', ['only' => ['index']]);

        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $userId = (int) auth()->id();

        $workspaceId = (int) $request->input('workspace_id', 0);
        $workspace = $workspaceId
            ? Workspace::accessibleBy($userId)->find($workspaceId)
            : null;

        $stats = $this->analytics->workspaceSnapshot($workspace, $userId);
        $workspaces = Workspace::accessibleBy($userId)->orderBy('name')->get();

        return view('tasks::dashboard.index', compact('stats', 'workspaces', 'workspace'));
    }
}
