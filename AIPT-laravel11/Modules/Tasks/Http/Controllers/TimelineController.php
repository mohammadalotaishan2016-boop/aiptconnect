<?php

namespace Modules\Tasks\Http\Controllers;

use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\Workspace;

class TimelineController extends Controller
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
        return view('tasks::views.timeline', compact('workspace'));
    }

    public function feed(Workspace $workspace)
    {
        $this->ensureMember($workspace);

        $tasks = Task::query()
            ->where('workspace_id', $workspace->id)
            ->whereNull('archived_at')
            ->with('primaryAssignee:id,name')
            ->orderBy('start_date')
            ->orderBy('due_at')
            ->limit(800)
            ->get();

        $statuses = $workspace->statusColumns->keyBy('key');

        // vis-timeline data items: id, content, start, end, group, className
        $items = $tasks->map(function (Task $t) use ($statuses) {
            $start = $t->start_date?->toDateString() ?: ($t->due_at?->copy()->subDay()->toDateString());
            $end   = $t->due_at?->toIso8601String() ?: ($t->start_date?->copy()->addDay()->toIso8601String());
            if (! $start || ! $end) {
                return null;
            }
            $col = $statuses->get($t->status_key);
            return [
                'id'        => $t->id,
                'content'   => $t->reference . ': ' . e(\Illuminate\Support\Str::limit($t->title, 50)),
                'start'     => $start,
                'end'       => $end,
                'group'     => $t->primary_assignee_id ?: 0,
                'className' => 'priority-' . $t->priority,
                'style'     => 'background:' . ($t->color ?: ($col?->color ?: '#0d6efd')) . '22; border-color:' . ($col?->color ?: '#0d6efd'),
            ];
        })->filter()->values();

        $groups = $tasks->pluck('primaryAssignee')->filter()->unique('id')
            ->map(fn ($u) => ['id' => $u->id, 'content' => e($u->name)])->values();
        // ensure “unassigned” group exists if any task has no primary assignee
        if ($tasks->whereNull('primary_assignee_id')->count() > 0) {
            $groups->prepend(['id' => 0, 'content' => 'Unassigned']);
        }

        return response()->json([
            'items' => $items,
            'groups' => $groups,
        ]);
    }
}
