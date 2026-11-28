<?php

namespace Modules\Tasks\Http\Controllers;

use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\Workspace;

class GanttController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-access', ['only' => ['index', 'feed']]);

        $this->middleware('auth');
    }

    public function index(Workspace $workspace)
    {
        $this->ensureMember($workspace);
        return view('tasks::views.gantt', compact('workspace'));
    }

    public function feed(Workspace $workspace)
    {
        $this->ensureMember($workspace);

        $tasks = Task::query()
            ->where('workspace_id', $workspace->id)
            ->whereNull('archived_at')
            ->where(function ($q) {
                $q->whereNotNull('start_date')->orWhereNotNull('due_at');
            })
            ->with('primaryAssignee:id,name', 'dependencies')
            ->limit(500)
            ->orderBy('start_date')
            ->get();

        $deps = $tasks->flatMap(fn ($t) => $t->dependencies)
            ->groupBy('task_id');

        $rows = $tasks->map(function (Task $t) use ($deps) {
            $start = $t->start_date?->toDateString() ?: ($t->due_at?->copy()->subDays(1)->toDateString());
            $end   = $t->due_at?->toDateString() ?: $t->start_date?->toDateString();
            if (! $start || ! $end) {
                return null;
            }
            // Frappe Gantt requires end >= start
            if ($end < $start) {
                $end = $start;
            }
            $progress = $t->progress;
            return [
                'id'           => (string) $t->id,
                'name'         => $t->reference . ': ' . $t->title,
                'start'        => $start,
                'end'          => $end,
                'progress'     => $progress,
                'dependencies' => optional($deps->get($t->id))?->pluck('depends_on_task_id')->implode(',') ?: '',
                'custom_class' => 'priority-' . $t->priority,
            ];
        })->filter()->values();

        return response()->json($rows);
    }
}
