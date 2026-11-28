<?php

namespace Modules\Tasks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Services\TaskService;

class BoardController extends Controller
{
    public function __construct(private TaskService $service)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-access', ['only' => ['index']]);
        $this->middleware('permission:tasks-task-edit', ['only' => ['move']]);

        $this->middleware('auth');
    }

    /** Kanban index. */
    public function index(Request $request, Workspace $workspace)
    {
        abort_if((int) $workspace->id < 1, 404);
        $this->ensureMember($workspace);

        $filters = $this->extractFilters($request);
        $columns = $workspace->statusColumns()->orderBy('position')->get();
        if ($columns->isEmpty()) {
            foreach ((array) config('tasks.default_statuses', []) as $col) {
                $key = (string) ($col['key'] ?? '');
                if ($key === '') {
                    continue;
                }
                \Modules\Tasks\Entities\StatusColumn::firstOrCreate(
                    ['workspace_id' => (int) $workspace->id, 'key' => $key],
                    [
                        'label'    => (string) ($col['label'] ?? $key),
                        'color'    => (string) ($col['color'] ?? '#6c757d'),
                        'category' => (string) ($col['category'] ?? 'backlog'),
                        'position' => (int) ($col['position'] ?? 0),
                    ]
                );
            }
            $columns = $workspace->statusColumns()->orderBy('position')->get();
        }
        $limit = (int) config('tasks.performance.kanban_card_limit_per_column', 200);

        $tasksByStatus = collect();
        $statusKeys = $columns->pluck('key')->all();

        // One single query: pull tasks for all columns, with eager assignees + tags.
        $tasks = $this->buildTaskQuery($workspace, $filters)
            ->whereIn('status_key', $statusKeys)
            ->with(['primaryAssignee:id,name', 'assignees:id,name', 'tags:id,name,color'])
            ->orderBy('position')
            ->limit($limit * count($statusKeys))
            ->get();

        // Group, but cap each column.
        $grouped = $tasks->groupBy('status_key')->map(fn ($coll) => $coll->take($limit));

        foreach ($columns as $col) {
            $tasksByStatus[$col->key] = $grouped->get($col->key, collect());
        }

        $members = \App\Models\User::whereIn('id',
            $workspace->members()->pluck('user_id')->push($workspace->owner_id)->unique()
        )->orderBy('name')->get(['id', 'name']);

        $tags = $workspace->tags()->orderBy('name')->get();
        $departments = $this->departments();
        $swimlane = $request->string('swimlane', '')->toString(); // user|department|priority|none

        return view('tasks::views.board', compact('workspace', 'columns', 'tasksByStatus', 'members', 'tags', 'departments', 'filters', 'swimlane'));
    }

    /**
     * Persist drag-drop result. Body: { task_id, status_key, position }
     */
    public function move(Request $request, Workspace $workspace)
    {
        $this->ensureMember($workspace);

        $data = $request->validate([
            'task_id'    => ['required', 'integer', 'exists:tasks_tasks,id'],
            'status_key' => ['required', 'string', 'max:64'],
            'position'   => ['nullable', 'integer', 'min:0'],
        ]);

        $task = Task::where('workspace_id', $workspace->id)->findOrFail($data['task_id']);
        $task = $this->service->move($task, $data['status_key'], $data['position'] ?? null);

        return response()->json([
            'ok' => true,
            'task' => [
                'id' => $task->id,
                'status_key' => $task->status_key,
                'position' => $task->position,
                'completed_at' => $task->completed_at,
            ],
        ]);
    }

    protected function buildTaskQuery(Workspace $workspace, array $filters)
    {
        $q = Task::query()
            ->where('workspace_id', $workspace->id)
            ->whereNull('archived_at');

        if (! empty($filters['assignee'])) {
            $assignee = (int) $filters['assignee'];
            $q->where(function ($qq) use ($assignee) {
                $qq->where('primary_assignee_id', $assignee)
                   ->orWhereHas('assignees', fn ($a) => $a->where('users.id', $assignee));
            });
        }
        if (! empty($filters['priority'])) {
            $q->where('priority', $filters['priority']);
        }
        if (! empty($filters['department'])) {
            $deptId = (int) $filters['department'];
            $q->whereExists(fn ($qq) => $qq->select(DB::raw(1))
                ->from('tasks_task_departments')
                ->whereColumn('tasks_task_departments.task_id', 'tasks_tasks.id')
                ->where('tasks_task_departments.department_id', $deptId));
        }
        if (! empty($filters['tag'])) {
            $tagId = (int) $filters['tag'];
            $q->whereExists(fn ($qq) => $qq->select(DB::raw(1))
                ->from('tasks_task_tag')
                ->whereColumn('tasks_task_tag.task_id', 'tasks_tasks.id')
                ->where('tasks_task_tag.tag_id', $tagId));
        }
        if (! empty($filters['search'])) {
            $needle = '%' . trim($filters['search']) . '%';
            $q->where(function ($qq) use ($needle) {
                $qq->where('title', 'like', $needle)
                   ->orWhere('reference', 'like', $needle);
            });
        }
        if (! empty($filters['mine']) && auth()->check()) {
            $userId = (int) auth()->id();
            $q->where(function ($qq) use ($userId) {
                $qq->where('primary_assignee_id', $userId)
                   ->orWhere('created_by', $userId)
                   ->orWhereHas('assignees', fn ($a) => $a->where('users.id', $userId));
            });
        }

        return $q;
    }

    protected function extractFilters(Request $request): array
    {
        return [
            'assignee'   => $request->input('assignee'),
            'priority'   => $request->input('priority'),
            'department' => $request->input('department'),
            'tag'        => $request->input('tag'),
            'search'     => $request->input('search'),
            'mine'       => $request->boolean('mine'),
        ];
    }

    protected function departments(): \Illuminate\Support\Collection
    {
        if (! \Schema::hasTable('departments')) {
            return collect();
        }
        $nameCol = null;
        foreach (['department_name', 'name', 'title', 'label'] as $c) {
            if (\Schema::hasColumn('departments', $c)) { $nameCol = $c; break; }
        }
        try {
            $q = DB::table('departments');
            if ($nameCol) {
                return $q->select('id', "{$nameCol} as name")->orderBy($nameCol)->get();
            }
            return $q->select('id')->orderBy('id')->get()->map(fn ($r) => (object) ['id' => $r->id, 'name' => 'Department #' . $r->id]);
        } catch (\Throwable $e) {
            return collect();
        }
    }
}
