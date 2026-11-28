<?php

namespace Modules\Tasks\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Tasks\Entities\Workspace;

class DepartmentApproversPerformanceController extends Controller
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

        $departments = $this->departmentOptions();
        $deptId = (int) $request->input('department_id', 0);

        $days = (int) $request->input('days', 30);
        $days = max(7, min(365, $days));
        $since = now()->subDays((int) $days);

        // Base approvals query (scoped by optional workspace/department).
        $appr = DB::table('tasks_task_department_flow_approvals as a')
            ->join('tasks_tasks as t', 't.id', '=', 'a.task_id')
            ->leftJoin('tasks_workspace_department_flow_steps as s_from', 's_from.id', '=', 'a.from_step_id')
            ->leftJoin('tasks_workspace_department_flow_steps as s_to', 's_to.id', '=', 'a.to_step_id')
            ->where('a.approved_at', '>=', $since);

        if ($workspace) {
            $appr->where('t.workspace_id', $workspace->id);
        }

        if ($deptId > 0) {
            // Filter approvals that happened on this department step.
            $appr->where('s_from.department_id', $deptId);
        }

        $totals = (clone $appr)->selectRaw('COUNT(*) as approvals, COUNT(DISTINCT a.task_id) as tasks_touched')->first();

        $approvals = (int) ($totals->approvals ?? 0);
        $tasksTouched = (int) ($totals->tasks_touched ?? 0);

        $byApprover = (clone $appr)
            ->selectRaw('a.approved_by as user_id, COUNT(*) as approvals')
            ->groupBy('a.approved_by')
            ->orderByDesc('approvals')
            ->limit(20)
            ->get();

        $employees = (clone $appr)
            ->selectRaw('a.approved_by as user_id, COUNT(*) as approvals')
            ->groupBy('a.approved_by')
            ->orderByDesc('approvals')
            ->limit(200)
            ->get();

        $employeeIds = $employees->pluck('user_id')->map(fn ($v) => (int) $v)->all();

        $approverUsers = User::whereIn('id', $employeeIds)
            ->get(['id', 'name', 'email'])
            ->keyBy('id');

        $byDay = (clone $appr)
            ->selectRaw('DATE(a.approved_at) as d, COUNT(*) as approvals')
            ->groupBy('d')
            ->orderBy('d')
            ->get()
            ->map(fn ($r) => ['d' => (string) $r->d, 'approvals' => (int) $r->approvals]);

        // Pending tasks in selected department step (uses task's current step).
        $pendingQ = DB::table('tasks_tasks as t')
            ->join('tasks_workspace_department_flow_steps as s', 's.id', '=', 't.department_flow_step_id')
            ->whereNull('t.archived_at');
        if ($workspace) {
            $pendingQ->where('t.workspace_id', $workspace->id);
        }
        if ($deptId > 0) {
            $pendingQ->where('s.department_id', $deptId);
        }
        $pending = (int) $pendingQ->count();

        // Assigned tickets (employees workload). Uses primary_assignee_id and also co-assignees pivot.
        $assignedBase = DB::table('tasks_tasks as t')
            ->whereNull('t.archived_at');
        if ($workspace) {
            $assignedBase->where('t.workspace_id', $workspace->id);
        }
        if ($deptId > 0) {
            // Tickets tagged with this department (not flow-step based).
            $assignedBase->whereExists(function ($q) use ($deptId) {
                $q->select(DB::raw(1))
                    ->from('tasks_task_departments as td')
                    ->whereColumn('td.task_id', 't.id')
                    ->where('td.department_id', $deptId);
            });
        }

        // Build (user_id => counts) from primary assignee and co-assignees.
        $assignedPrimary = (clone $assignedBase)
            ->whereNotNull('t.primary_assignee_id')
            ->selectRaw('t.primary_assignee_id as user_id,
                SUM(CASE WHEN t.completed_at IS NULL THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN t.completed_at IS NULL AND t.due_at IS NOT NULL AND t.due_at < NOW() THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN t.completed_at IS NOT NULL AND t.completed_at >= ? THEN 1 ELSE 0 END) as completed_in_period', [$since])
            ->groupBy('t.primary_assignee_id')
            ->get();

        $assignedCo = (clone $assignedBase)
            ->join('tasks_task_assignees as ta', 'ta.task_id', '=', 't.id')
            ->selectRaw('ta.user_id as user_id,
                SUM(CASE WHEN t.completed_at IS NULL THEN 1 ELSE 0 END) as open_count,
                SUM(CASE WHEN t.completed_at IS NULL AND t.due_at IS NOT NULL AND t.due_at < NOW() THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN t.completed_at IS NOT NULL AND t.completed_at >= ? THEN 1 ELSE 0 END) as completed_in_period', [$since])
            ->groupBy('ta.user_id')
            ->get();

        $workloadMap = [];
        foreach ($assignedPrimary as $r) {
            $uid = (int) $r->user_id;
            $workloadMap[$uid] = [
                'user_id' => $uid,
                'open' => (int) $r->open_count,
                'overdue' => (int) $r->overdue_count,
                'completed' => (int) $r->completed_in_period,
            ];
        }
        foreach ($assignedCo as $r) {
            $uid = (int) $r->user_id;
            if (! isset($workloadMap[$uid])) {
                $workloadMap[$uid] = ['user_id' => $uid, 'open' => 0, 'overdue' => 0, 'completed' => 0];
            }
            $workloadMap[$uid]['open'] += (int) $r->open_count;
            $workloadMap[$uid]['overdue'] += (int) $r->overdue_count;
            $workloadMap[$uid]['completed'] += (int) $r->completed_in_period;
        }
        $assignedWorkload = collect(array_values($workloadMap))
            ->sortByDesc(fn ($x) => ($x['open'] * 1000000) + ($x['overdue'] * 1000) + $x['completed'])
            ->values()
            ->take(50);

        $workloadUsers = User::whereIn('id', $assignedWorkload->pluck('user_id')->all())
            ->get(['id', 'name', 'email'])
            ->keyBy('id');

        // Approvals by weekday and hour (for workload patterns).
        $byWeekday = (clone $appr)
            ->selectRaw('DAYOFWEEK(a.approved_at) as w, COUNT(*) as approvals')
            ->groupBy('w')
            ->orderBy('w')
            ->get()
            ->map(fn ($r) => ['w' => (int) $r->w, 'approvals' => (int) $r->approvals]);

        $byHour = (clone $appr)
            ->selectRaw('HOUR(a.approved_at) as h, COUNT(*) as approvals')
            ->groupBy('h')
            ->orderBy('h')
            ->get()
            ->map(fn ($r) => ['h' => (int) $r->h, 'approvals' => (int) $r->approvals]);

        // Step cycle time (only meaningful when a specific department is selected).
        $cycle = [
            'samples' => 0,
            'avg_hours' => null,
            'p50_hours' => null,
            'p90_hours' => null,
            'sla_48h_breaches' => 0,
        ];

        if ($deptId > 0) {
            $transitions = (clone $appr)
                ->selectRaw('a.task_id, a.from_step_id, a.approved_at as out_at')
                ->whereNotNull('a.from_step_id')
                ->orderByDesc('a.approved_at')
                ->limit(1200)
                ->get();

            $durHours = [];
            foreach ($transitions as $tr) {
                $fromStepId = (int) $tr->from_step_id;
                if ($fromStepId <= 0) continue;

                // Find the last "entered this step" approval for the same task.
                $inAt = DB::table('tasks_task_department_flow_approvals')
                    ->where('task_id', (int) $tr->task_id)
                    ->where('to_step_id', $fromStepId)
                    ->where('approved_at', '<', $tr->out_at)
                    ->max('approved_at');

                if (! $inAt) {
                    continue;
                }

                $hours = max(0.0, (int) now()->parse($tr->out_at)->diffInMinutes(now()->parse($inAt), true) / 60.0);
                $durHours[] = $hours;
            }

            sort($durHours);
            $n = count($durHours);
            $cycle['samples'] = $n;
            if ($n > 0) {
                $cycle['avg_hours'] = array_sum($durHours) / $n;
                $cycle['p50_hours'] = $durHours[(int) floor(0.50 * ($n - 1))];
                $cycle['p90_hours'] = $durHours[(int) floor(0.90 * ($n - 1))];
                $cycle['sla_48h_breaches'] = count(array_filter($durHours, fn ($h) => $h > 48));
            }
        }

        // Pending aging buckets for this step (requires specific department filter to be meaningful).
        $agingBuckets = [
            'lt_1d' => 0,
            'd1_3' => 0,
            'd3_7' => 0,
            'gt_7' => 0,
            'oldest_hours' => null,
        ];
        if ($deptId > 0) {
            // For tasks currently in that department step, estimate "entered_at" as last approval into the step, else task.created_at.
            $rows = (clone $pendingQ)
                ->selectRaw('t.id, t.created_at, (SELECT MAX(a2.approved_at) FROM tasks_task_department_flow_approvals a2 WHERE a2.task_id=t.id AND a2.to_step_id=t.department_flow_step_id) as entered_at')
                ->orderBy('t.id')
                ->limit(2000)
                ->get();

            $oldest = null;
            foreach ($rows as $r) {
                $entered = $r->entered_at ?: $r->created_at;
                if (! $entered) continue;
                $hours = max(0.0, (int) now()->diffInMinutes(now()->parse($entered), true) / 60.0);
                $oldest = $oldest === null ? $hours : max($oldest, $hours);
                $daysAge = $hours / 24.0;
                if ($daysAge < 1) $agingBuckets['lt_1d']++;
                elseif ($daysAge < 3) $agingBuckets['d1_3']++;
                elseif ($daysAge < 7) $agingBuckets['d3_7']++;
                else $agingBuckets['gt_7']++;
            }
            $agingBuckets['oldest_hours'] = $oldest;
        }

        // Employee-level analytics (decision time = how long task waited in step until THIS approver approved it).
        $employeeId = (int) $request->input('employee_id', 0);
        $employee = $employeeId ? ($approverUsers[$employeeId] ?? User::find($employeeId)) : null;

        $employeeKpis = null;
        $employeeByDay = collect();
        $employeeByWeekday = collect();
        $employeeByHour = collect();

        if ($employeeId > 0) {
            $empAppr = (clone $appr)->where('a.approved_by', $employeeId);

            $empTotals = (clone $empAppr)->selectRaw('COUNT(*) as approvals, COUNT(DISTINCT a.task_id) as tasks_touched')->first();
            $empApprovals = (int) ($empTotals->approvals ?? 0);
            $empTasksTouched = (int) ($empTotals->tasks_touched ?? 0);

            $employeeByDay = (clone $empAppr)
                ->selectRaw('DATE(a.approved_at) as d, COUNT(*) as approvals')
                ->groupBy('d')
                ->orderBy('d')
                ->get()
                ->map(fn ($r) => ['d' => (string) $r->d, 'approvals' => (int) $r->approvals]);

            $employeeByWeekday = (clone $empAppr)
                ->selectRaw('DAYOFWEEK(a.approved_at) as w, COUNT(*) as approvals')
                ->groupBy('w')
                ->orderBy('w')
                ->get()
                ->map(fn ($r) => ['w' => (int) $r->w, 'approvals' => (int) $r->approvals]);

            $employeeByHour = (clone $empAppr)
                ->selectRaw('HOUR(a.approved_at) as h, COUNT(*) as approvals')
                ->groupBy('h')
                ->orderBy('h')
                ->get()
                ->map(fn ($r) => ['h' => (int) $r->h, 'approvals' => (int) $r->approvals]);

            $decision = [
                'samples' => 0,
                'avg_hours' => null,
                'p50_hours' => null,
                'p90_hours' => null,
                'sla_48h_breaches' => 0,
            ];

            if ($deptId > 0) {
                $rows = (clone $empAppr)
                    ->selectRaw('a.task_id, a.from_step_id, a.approved_at as out_at')
                    ->whereNotNull('a.from_step_id')
                    ->orderByDesc('a.approved_at')
                    ->limit(1200)
                    ->get();

                $durHours = [];
                foreach ($rows as $r) {
                    $fromStepId = (int) $r->from_step_id;
                    if ($fromStepId <= 0) continue;
                    $inAt = DB::table('tasks_task_department_flow_approvals')
                        ->where('task_id', (int) $r->task_id)
                        ->where('to_step_id', $fromStepId)
                        ->where('approved_at', '<', $r->out_at)
                        ->max('approved_at');
                    if (! $inAt) continue;
                    $hours = max(0.0, (int) now()->parse($r->out_at)->diffInMinutes(now()->parse($inAt), true) / 60.0);
                    $durHours[] = $hours;
                }

                sort($durHours);
                $n = count($durHours);
                $decision['samples'] = $n;
                if ($n > 0) {
                    $decision['avg_hours'] = array_sum($durHours) / $n;
                    $decision['p50_hours'] = $durHours[(int) floor(0.50 * ($n - 1))];
                    $decision['p90_hours'] = $durHours[(int) floor(0.90 * ($n - 1))];
                    $decision['sla_48h_breaches'] = count(array_filter($durHours, fn ($h) => $h > 48));
                }
            }

            $employeeKpis = [
                'approvals' => $empApprovals,
                'tasks_touched' => $empTasksTouched,
                'share_pct' => $approvals > 0 ? (100.0 * $empApprovals / max(1, $approvals)) : 0.0,
                'decision' => $decision,
            ];
        }

        // Prediction tips (simple heuristics).
        $avgPerDay = $days > 0 ? ($approvals / $days) : 0;
        $etaDays = $avgPerDay > 0 ? (int) ceil($pending / $avgPerDay) : null;
        $tips = [];
        if ($pending > 0 && (! $etaDays || $etaDays > 14)) {
            $tips[] = 'Backlog is growing. Consider adding more approvers for this step or splitting work into smaller tasks.';
        }
        if ($avgPerDay > 0 && $pending > 0) {
            $tips[] = 'Estimated time to clear current backlog: ~' . ($etaDays ?? 'N/A') . ' day(s) at the recent approval rate.';
        }
        if ($byApprover->count() > 0) {
            $top = $byApprover->first();
            $topName = $approverUsers[(int) $top->user_id]->name ?? ('User #' . (int) $top->user_id);
            if (((int) $top->approvals) / max(1, $approvals) > 0.6) {
                $tips[] = "Single-point dependency: {$topName} is doing most approvals. Add a backup approver to reduce bottlenecks.";
            }
        }
        if ($approvals === 0) {
            $tips[] = 'No approvals in the selected period. Ensure approvers are configured and employees know where to approve in the task sidebar.';
        }
        if ($deptId > 0 && ($cycle['p90_hours'] ?? null) && $cycle['p90_hours'] > 48) {
            $tips[] = 'Step SLA risk: p90 cycle time is above 48h. Consider adding approvers or reducing batch size.';
        }

        return view('tasks::performance.department-approvers', compact(
            'workspace',
            'workspaceId',
            'workspaces',
            'departments',
            'deptId',
            'days',
            'since',
            'approvals',
            'tasksTouched',
            'pending',
            'assignedWorkload',
            'workloadUsers',
            'employees',
            'employeeId',
            'employee',
            'employeeKpis',
            'employeeByDay',
            'employeeByWeekday',
            'employeeByHour',
            'byApprover',
            'approverUsers',
            'byDay',
            'byWeekday',
            'byHour',
            'cycle',
            'agingBuckets',
            'tips',
        ));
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

