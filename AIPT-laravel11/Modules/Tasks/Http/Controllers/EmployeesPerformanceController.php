<?php

namespace Modules\Tasks\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Tasks\Entities\Workspace;

class EmployeesPerformanceController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-dashboard-view', ['only' => ['index']]);

        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $userId = (int) auth()->id();
        $workspaces = Workspace::accessibleBy($userId)->orderBy('name')->get(['id', 'name']);

        $workspaceId = (int) $request->input('workspace_id', 0);
        $workspace = $workspaceId ? Workspace::accessibleBy($userId)->find($workspaceId) : null;

        $days = (int) $request->input('days', 30);
        $days = max(7, min(365, $days));
        $since = now()->subDays((int) $days);

        $departments = $this->departmentOptions();
        $deptId = (int) $request->input('department_id', 0);

        // Tasks base scope
        $tasks = DB::table('tasks_tasks as t')
            ->whereNull('t.archived_at');

        if ($workspace) {
            $tasks->where('t.workspace_id', $workspace->id);
        }
        if ($deptId > 0) {
            $tasks->whereExists(function ($q) use ($deptId) {
                $q->select(DB::raw(1))
                    ->from('tasks_task_departments as td')
                    ->whereColumn('td.task_id', 't.id')
                    ->where('td.department_id', $deptId);
            });
        }

        // Build employee workload map: primary assignee + co-assignees
        $primary = (clone $tasks)
            ->whereNotNull('t.primary_assignee_id')
            ->selectRaw('t.primary_assignee_id as user_id,
                SUM(CASE WHEN t.completed_at IS NULL THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN t.completed_at IS NULL AND t.due_at IS NOT NULL AND t.due_at < NOW() THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN t.completed_at IS NOT NULL AND t.completed_at >= ? THEN 1 ELSE 0 END) as completed_in_period,
                AVG(CASE WHEN t.completed_at IS NOT NULL AND t.completed_at >= ? THEN TIMESTAMPDIFF(HOUR, t.created_at, t.completed_at) ELSE NULL END) as avg_cycle_hours,
                AVG(CASE WHEN t.completed_at IS NOT NULL AND t.completed_at >= ? AND t.due_at IS NOT NULL THEN (CASE WHEN t.completed_at <= t.due_at THEN 1 ELSE 0 END) ELSE NULL END) as ontime_rate', [$since, $since, $since])
            ->groupBy('t.primary_assignee_id')
            ->get();

        $co = (clone $tasks)
            ->join('tasks_task_assignees as ta', 'ta.task_id', '=', 't.id')
            ->selectRaw('ta.user_id as user_id,
                SUM(CASE WHEN t.completed_at IS NULL THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN t.completed_at IS NULL AND t.due_at IS NOT NULL AND t.due_at < NOW() THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN t.completed_at IS NOT NULL AND t.completed_at >= ? THEN 1 ELSE 0 END) as completed_in_period,
                AVG(CASE WHEN t.completed_at IS NOT NULL AND t.completed_at >= ? THEN TIMESTAMPDIFF(HOUR, t.created_at, t.completed_at) ELSE NULL END) as avg_cycle_hours,
                AVG(CASE WHEN t.completed_at IS NOT NULL AND t.completed_at >= ? AND t.due_at IS NOT NULL THEN (CASE WHEN t.completed_at <= t.due_at THEN 1 ELSE 0 END) ELSE NULL END) as ontime_rate', [$since, $since, $since])
            ->groupBy('ta.user_id')
            ->get();

        $map = [];
        $merge = function ($rows) use (&$map) {
            foreach ($rows as $r) {
                $uid = (int) $r->user_id;
                if (!isset($map[$uid])) {
                    $map[$uid] = [
                        'user_id' => $uid,
                        'open' => 0,
                        'overdue' => 0,
                        'completed' => 0,
                        'avg_cycle_hours' => null,
                        'ontime_rate' => null,
                        'sources' => 0,
                    ];
                }
                $map[$uid]['open'] += (int) $r->open_count;
                $map[$uid]['overdue'] += (int) $r->overdue_count;
                $map[$uid]['completed'] += (int) $r->completed_in_period;

                // For averages, combine crudely by averaging across sources (primary/co). Good enough for dashboard.
                $map[$uid]['sources']++;
                $map[$uid]['avg_cycle_hours'] = $this->avgMerge($map[$uid]['avg_cycle_hours'], $r->avg_cycle_hours, $map[$uid]['sources']);
                $map[$uid]['ontime_rate'] = $this->avgMerge($map[$uid]['ontime_rate'], $r->ontime_rate, $map[$uid]['sources']);
            }
        };
        $merge($primary);
        $merge($co);

        $rows = collect(array_values($map));

        // Activity: comments and chat messages (period).
        $commentCounts = DB::table('tasks_task_comments as c')
            ->join('tasks_tasks as t', 't.id', '=', 'c.task_id')
            ->whereNull('c.deleted_at')
            ->where('c.created_at', '>=', $since)
            ->when($workspace, fn ($q) => $q->where('t.workspace_id', $workspace->id))
            ->when($deptId > 0, function ($q) use ($deptId) {
                $q->whereExists(fn ($qq) => $qq->select(DB::raw(1))
                    ->from('tasks_task_departments as td')
                    ->whereColumn('td.task_id', 't.id')
                    ->where('td.department_id', $deptId));
            })
            ->selectRaw('c.user_id, COUNT(*) as comments')
            ->groupBy('c.user_id')
            ->pluck('comments', 'user_id');

        $chatCounts = DB::table('tasks_chat_messages as m')
            ->whereNull('m.deleted_at')
            ->where('m.created_at', '>=', $since)
            ->selectRaw('m.user_id, COUNT(*) as messages')
            ->groupBy('m.user_id')
            ->pluck('messages', 'user_id');

        $timeSeconds = DB::table('tasks_task_time_entries as te')
            ->join('tasks_tasks as t', 't.id', '=', 'te.task_id')
            ->whereNotNull('te.ended_at')
            ->where('te.ended_at', '>=', $since)
            ->when($workspace, fn ($q) => $q->where('t.workspace_id', $workspace->id))
            ->when($deptId > 0, function ($q) use ($deptId) {
                $q->whereExists(fn ($qq) => $qq->select(DB::raw(1))
                    ->from('tasks_task_departments as td')
                    ->whereColumn('td.task_id', 't.id')
                    ->where('td.department_id', $deptId));
            })
            ->selectRaw('te.user_id, SUM(te.duration_seconds) as sec')
            ->groupBy('te.user_id')
            ->pluck('sec', 'user_id');

        $rows = $rows->map(function ($r) use ($commentCounts, $chatCounts, $timeSeconds) {
            $uid = (int) $r['user_id'];
            $r['comments'] = (int) ($commentCounts[$uid] ?? 0);
            $r['chat_messages'] = (int) ($chatCounts[$uid] ?? 0);
            $r['time_hours'] = round(((int) ($timeSeconds[$uid] ?? 0)) / 3600, 2);
            $r['ontime_pct'] = $r['ontime_rate'] !== null ? round(100 * (float) $r['ontime_rate'], 1) : null;
            $r['avg_cycle_hours'] = $r['avg_cycle_hours'] !== null ? round((float) $r['avg_cycle_hours'], 1) : null;
            return $r;
        });

        // Score (simple, explainable):
        // + completed*3 + comments*0.3 + chat*0.1 - overdue*2 - open*0.2
        $rows = $rows->map(function ($r) {
            $r['score'] = round(
                ($r['completed'] * 3.0)
                + ($r['comments'] * 0.3)
                + ($r['chat_messages'] * 0.1)
                - ($r['overdue'] * 2.0)
                - ($r['open'] * 0.2),
                2
            );
            return $r;
        })->sortByDesc('score')->values()->take(100);

        $users = User::whereIn('id', $rows->pluck('user_id')->all())->get(['id', 'name', 'email'])->keyBy('id');

        return view('tasks::performance.employees', compact(
            'workspace',
            'workspaceId',
            'workspaces',
            'departments',
            'deptId',
            'days',
            'since',
            'rows',
            'users',
        ));
    }

    protected function avgMerge($current, $incoming, int $sources)
    {
        if ($incoming === null) return $current;
        if ($current === null) return (float) $incoming;
        // Simple moving average across sources
        return (($current * ($sources - 1)) + (float) $incoming) / $sources;
    }

    protected function departmentOptions(): \Illuminate\Support\Collection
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

