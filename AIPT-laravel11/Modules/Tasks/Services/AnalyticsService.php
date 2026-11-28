<?php

namespace Modules\Tasks\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Tasks\Entities\Workspace;

class AnalyticsService
{
    public function workspaceSnapshot(?Workspace $workspace = null, int $userId = 0): array
    {
        $ttl = (int) config('tasks.performance.analytics_cache_ttl_seconds', 120);
        $key = 'tasks:analytics:' . ($workspace?->id ?? 'all') . ':u' . $userId;
        return Cache::remember($key, $ttl, fn () => $this->compute($workspace));
    }

    protected function compute(?Workspace $workspace): array
    {
        $q = DB::table('tasks_tasks')->whereNull('deleted_at')->whereNull('archived_at');
        if ($workspace) {
            $q->where('workspace_id', $workspace->id);
        }

        $byStatus = (clone $q)->select('status_key', DB::raw('COUNT(*) as c'))
            ->groupBy('status_key')->pluck('c', 'status_key')->all();

        $byPriority = (clone $q)->select('priority', DB::raw('COUNT(*) as c'))
            ->groupBy('priority')->pluck('c', 'priority')->all();

        $overdue = (clone $q)->whereNull('completed_at')
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();

        $dueSoon = (clone $q)->whereNull('completed_at')
            ->whereBetween('due_at', [now(), now()->addDays(3)])
            ->count();

        $completedThisWeek = (clone $q)->whereNotNull('completed_at')
            ->where('completed_at', '>=', now()->startOfWeek())
            ->count();

        $createdLast14 = DB::table('tasks_tasks')
            ->select(DB::raw("DATE(created_at) as d"), DB::raw('COUNT(*) as c'))
            ->whereNull('deleted_at')
            ->where('created_at', '>=', now()->subDays(14)->startOfDay())
            ->when($workspace, fn ($qq) => $qq->where('workspace_id', $workspace->id))
            ->groupBy('d')->orderBy('d')
            ->pluck('c', 'd')->all();

        $completedLast14 = DB::table('tasks_tasks')
            ->select(DB::raw("DATE(completed_at) as d"), DB::raw('COUNT(*) as c'))
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', now()->subDays(14)->startOfDay())
            ->when($workspace, fn ($qq) => $qq->where('workspace_id', $workspace->id))
            ->groupBy('d')->orderBy('d')
            ->pluck('c', 'd')->all();

        $byUser = DB::table('tasks_tasks as t')
            ->join('users as u', 'u.id', '=', 't.primary_assignee_id')
            ->select('u.id', 'u.name', DB::raw('COUNT(*) as c'),
                DB::raw("SUM(CASE WHEN t.completed_at IS NULL AND t.due_at < NOW() THEN 1 ELSE 0 END) as overdue"))
            ->whereNull('t.deleted_at')->whereNull('t.archived_at')
            ->when($workspace, fn ($qq) => $qq->where('t.workspace_id', $workspace->id))
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('c')
            ->limit(10)
            ->get();

        $deptNameCol = $this->detectDepartmentNameColumn();
        $deptSelect = $deptNameCol
            ? "COALESCE(d.{$deptNameCol}, CONCAT('Dept #', td.department_id)) as name"
            : "CONCAT('Dept #', td.department_id) as name";

        $byDeptQuery = DB::table('tasks_task_departments as td')
            ->join('tasks_tasks as t', 't.id', '=', 'td.task_id')
            ->select('td.department_id as id', DB::raw($deptSelect), DB::raw('COUNT(DISTINCT t.id) as c'))
            ->whereNull('t.deleted_at')
            ->when($workspace, fn ($qq) => $qq->where('t.workspace_id', $workspace->id));

        if ($deptNameCol) {
            $byDeptQuery->leftJoin('departments as d', 'd.id', '=', 'td.department_id')
                ->groupBy('td.department_id', "d.{$deptNameCol}");
        } else {
            $byDeptQuery->groupBy('td.department_id');
        }

        $byDept = $byDeptQuery->orderByDesc('c')->limit(10)->get();

        $totalActive = (clone $q)->whereNull('completed_at')->count();
        $totalCompleted = DB::table('tasks_tasks')->whereNotNull('completed_at')
            ->when($workspace, fn ($qq) => $qq->where('workspace_id', $workspace->id))
            ->count();

        return [
            'by_status'           => $byStatus,
            'by_priority'         => $byPriority,
            'overdue'             => $overdue,
            'due_soon'            => $dueSoon,
            'completed_this_week' => $completedThisWeek,
            'created_last_14d'    => $createdLast14,
            'completed_last_14d'  => $completedLast14,
            'by_user'             => $byUser,
            'by_department'       => $byDept,
            'total_active'        => $totalActive,
            'total_completed'     => $totalCompleted,
            'computed_at'         => now()->toIso8601String(),
        ];
    }

    /**
     * Departments tables vary across installs (`name`, `department_name`, `title`).
     * Detect once which column holds the human label.
     */
    protected function detectDepartmentNameColumn(): ?string
    {
        if (! \Schema::hasTable('departments')) {
            return null;
        }
        foreach (['department_name', 'name', 'title', 'label'] as $candidate) {
            if (\Schema::hasColumn('departments', $candidate)) {
                return $candidate;
            }
        }
        return null;
    }
}
