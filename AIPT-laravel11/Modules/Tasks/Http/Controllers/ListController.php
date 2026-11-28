<?php

namespace Modules\Tasks\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\Workspace;

class ListController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-access', ['only' => ['index']]);

        $this->middleware('auth');
    }

    public function index(Request $request, Workspace $workspace)
    {
        $this->ensureMember($workspace);

        $perPage = (int) $request->input('per_page', config('tasks.performance.list_default_per_page', 50));
        $perPage = max(10, min(200, $perPage));

        $sort = $request->input('sort', '-created_at');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');
        $sortable = ['created_at', 'due_at', 'priority', 'status_key', 'reference', 'updated_at'];
        if (! in_array($column, $sortable)) {
            $column = 'created_at';
        }

        $statuses = $workspace->statusColumns;

        $q = Task::query()
            ->where('workspace_id', $workspace->id)
            ->whereNull('archived_at')
            ->with(['primaryAssignee:id,name', 'tags:id,name,color']);

        if ($s = $request->input('search')) {
            $needle = '%' . trim($s) . '%';
            $q->where(fn ($qq) => $qq->where('title', 'like', $needle)->orWhere('reference', 'like', $needle));
        }
        if ($p = $request->input('priority')) {
            $q->where('priority', $p);
        }
        if ($st = $request->input('status_key')) {
            $q->where('status_key', $st);
        }
        if ($a = $request->input('assignee')) {
            $q->where(function ($qq) use ($a) {
                $qq->where('primary_assignee_id', $a)
                   ->orWhereHas('assignees', fn ($q) => $q->where('users.id', $a));
            });
        }
        if ($request->boolean('overdue')) {
            $q->whereNull('completed_at')->whereNotNull('due_at')->where('due_at', '<', now());
        }

        $tasks = $q->orderBy($column, $direction)->paginate($perPage)->withQueryString();

        return view('tasks::views.list', compact('workspace', 'statuses', 'tasks'));
    }
}
