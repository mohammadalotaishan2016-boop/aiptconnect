<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\TaskOps\Entities\WorkItem;
use Modules\TaskOps\Services\TaskOpsTimerService;

class WorkItemTimerController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:taskops-work-item-edit', ['only' => ['start', 'stop']]);
    }

    public function start(Request $request, WorkItem $workItem, TaskOpsTimerService $timerService)
    {
        $this->authorize('trackTime', $workItem);

        $timerService->start($workItem, $request->user());

        return back()->with('success', 'Timer started.');
    }

    public function stop(Request $request, WorkItem $workItem, TaskOpsTimerService $timerService)
    {
        $this->authorize('trackTime', $workItem);

        $ok = $timerService->stopRunningOnWorkItem((int) $request->user()->id, $workItem);

        if (! $ok) {
            return back()->withErrors(['timer' => 'No active timer on this task.']);
        }

        return back()->with('success', 'Time recorded.');
    }
}
