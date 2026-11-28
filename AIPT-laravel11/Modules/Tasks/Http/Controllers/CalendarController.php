<?php

namespace Modules\Tasks\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\Workspace;

class CalendarController extends Controller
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
        $statuses = $workspace->statusColumns;
        return view('tasks::views.calendar', compact('workspace', 'statuses'));
    }

    public function feed(Request $request, Workspace $workspace)
    {
        $this->ensureMember($workspace);

        $start = $request->input('start') ? \Carbon\Carbon::parse($request->input('start')) : now()->startOfMonth();
        $end   = $request->input('end')   ? \Carbon\Carbon::parse($request->input('end'))   : now()->endOfMonth();

        $tasks = Task::query()
            ->where('workspace_id', $workspace->id)
            ->whereNull('archived_at')
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('due_at', [$start, $end])
                  ->orWhereBetween('start_date', [$start->toDateString(), $end->toDateString()]);
            })
            ->with('primaryAssignee:id,name')
            ->limit(1000)
            ->get();

        $statuses = $workspace->statusColumns->keyBy('key');

        $events = $tasks->map(function (Task $t) use ($statuses) {
            $col = $statuses->get($t->status_key);
            $color = $t->color ?: ($col?->color ?: '#0d6efd');
            $start = $t->start_date ? $t->start_date->toDateString() : ($t->due_at?->toIso8601String());
            $end   = $t->due_at ? $t->due_at->toIso8601String() : null;
            return [
                'id'      => $t->id,
                'title'   => $t->reference . ' · ' . $t->title,
                'start'   => $start,
                'end'     => $end,
                'allDay'  => ! (bool) $t->due_at?->format('H:i:s') || $t->due_at?->format('H:i:s') === '00:00:00',
                'color'   => $color,
                'url'     => route('tasks.show', [$t->workspace_id, $t->id]),
                'extendedProps' => [
                    'status'   => $t->status_key,
                    'priority' => $t->priority,
                    'assignee' => $t->primaryAssignee?->name,
                    'overdue'  => $t->is_overdue,
                ],
            ];
        });

        return response()->json($events);
    }
}
