<?php

namespace Modules\Tasks\Http\Controllers;

use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Services\TasksTimerService;

class TaskTimerController extends Controller
{
    public function __construct(private TasksTimerService $timerService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-time-log', ['only' => ['start', 'stop']]);

        $this->middleware('auth');
    }

    public function start(Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $this->timerService->start($task, request()->user());

        return back()->with('success', 'Timer started.');
    }

    public function stop(Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $ok = $this->timerService->stopRunningOnTask((int) request()->user()->id, $task);

        if (! $ok) {
            return back()->withErrors(['timer' => 'No active timer on this task.']);
        }

        return back()->with('success', 'Time recorded.');
    }
}
