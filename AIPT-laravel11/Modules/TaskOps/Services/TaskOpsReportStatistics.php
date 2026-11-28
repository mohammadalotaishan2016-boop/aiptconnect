<?php

namespace Modules\TaskOps\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\TaskOps\Services\TaskOpsWorkTimeMetrics;
use Modules\TaskOps\Entities\TaskTemplate;
use Modules\TaskOps\Entities\WorkItemComment;
use Modules\TaskOps\Entities\WorkItemReview;

/**
 * Aggregates TaskOps report metrics from a filtered WorkItem query (same filters as the report table).
 */
class TaskOpsReportStatistics
{
    /**
     * @return array{kpis: array<string, float|int|string|null>, charts: array<string, mixed>}
     */
    public function build(Builder $base): array
    {
        $domainLabels = config('taskops.work_domains', []);
        $statusOrder = config('taskops.statuses', []);
        $priorityOrder = config('taskops.priorities', []);

        $kpis = $this->buildKpis(clone $base);

        $byStatus = (clone $base)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status')
            ->all();

        $statusLabels = [];
        $statusValues = [];
        foreach ($statusOrder as $s) {
            $statusLabels[] = str_replace('_', ' ', $s);
            $statusValues[] = (int) ($byStatus[$s] ?? 0);
        }
        foreach ($byStatus as $s => $c) {
            if (! in_array($s, $statusOrder, true)) {
                $statusLabels[] = str_replace('_', ' ', $s);
                $statusValues[] = (int) $c;
            }
        }

        $byPriority = (clone $base)
            ->selectRaw('priority, COUNT(*) as c')
            ->groupBy('priority')
            ->pluck('c', 'priority')
            ->all();

        $priorityLabels = [];
        $priorityValues = [];
        foreach ($priorityOrder as $p) {
            $priorityLabels[] = $p;
            $priorityValues[] = (int) ($byPriority[$p] ?? 0);
        }
        foreach ($byPriority as $p => $c) {
            if (! in_array($p, $priorityOrder, true)) {
                $priorityLabels[] = $p;
                $priorityValues[] = (int) $c;
            }
        }

        $domainRows = (clone $base)
            ->join('task_ops_work_item_domains as wid', 'wid.work_item_id', '=', 'task_ops_work_items.id')
            ->selectRaw('wid.domain, COUNT(DISTINCT task_ops_work_items.id) as c')
            ->groupBy('wid.domain')
            ->orderByDesc('c')
            ->get();

        $domainLabelsChart = [];
        $domainValues = [];
        foreach ($domainRows as $row) {
            $key = $row->domain;
            $domainLabelsChart[] = $domainLabels[$key] ?? $key;
            $domainValues[] = (int) $row->c;
        }

        $assigneeRows = (clone $base)
            ->selectRaw('assignee_id, COUNT(*) as c')
            ->whereNotNull('assignee_id')
            ->groupBy('assignee_id')
            ->orderByDesc('c')
            ->limit(14)
            ->get();

        $assigneeIds = $assigneeRows->pluck('assignee_id')->filter()->all();
        $userNames = $assigneeIds !== []
            ? User::query()->whereIn('id', $assigneeIds)->pluck('name', 'id')
            : collect();

        $assigneeLabels = [];
        $assigneeCounts = [];
        foreach ($assigneeRows as $row) {
            $assigneeLabels[] = $userNames[$row->assignee_id] ?? ('#'.$row->assignee_id);
            $assigneeCounts[] = (int) $row->c;
        }

        $timeByAssigneeQuery = (clone $base);
        TaskOpsWorkTimeMetrics::addCompletedTimeEntriesJoin($timeByAssigneeQuery);
        $timeByAssignee = $timeByAssigneeQuery
            ->whereNotNull('task_ops_work_items.assignee_id')
            ->selectRaw('task_ops_work_items.assignee_id, SUM(te.duration_seconds) as total_s')
            ->groupBy('task_ops_work_items.assignee_id')
            ->orderByDesc('total_s')
            ->limit(12)
            ->get();

        $timeAssigneeIds = $timeByAssignee->pluck('assignee_id')->filter()->all();
        $timeUserNames = $timeAssigneeIds !== []
            ? User::query()->whereIn('id', $timeAssigneeIds)->pluck('name', 'id')
            : collect();

        $timeByAssigneeLabels = [];
        $timeByAssigneeSeconds = [];
        foreach ($timeByAssignee as $row) {
            $timeByAssigneeLabels[] = $timeUserNames[$row->assignee_id] ?? ('#'.$row->assignee_id);
            $timeByAssigneeSeconds[] = (int) $row->total_s;
        }

        $subjectRows = (clone $base)
            ->selectRaw("COALESCE(subject_type, 'none') as st, COUNT(*) as c")
            ->groupBy(DB::raw("COALESCE(subject_type, 'none')"))
            ->orderByDesc('c')
            ->get();

        $subjectLabels = [];
        $subjectValues = [];
        foreach ($subjectRows as $row) {
            $subjectLabels[] = $row->st === 'none' ? 'No linked subject' : str_replace('_', ' ', (string) $row->st);
            $subjectValues[] = (int) $row->c;
        }

        $templateRows = (clone $base)
            ->selectRaw('task_template_id, COUNT(*) as c')
            ->whereNotNull('task_template_id')
            ->groupBy('task_template_id')
            ->orderByDesc('c')
            ->limit(12)
            ->get();

        $tplIds = $templateRows->pluck('task_template_id')->filter()->all();
        $tplNames = $tplIds !== []
            ? TaskTemplate::query()->whereIn('id', $tplIds)->pluck('name', 'id')
            : collect();

        $templateLabels = [];
        $templateValues = [];
        foreach ($templateRows as $row) {
            $templateLabels[] = $tplNames[$row->task_template_id] ?? ('Template #'.$row->task_template_id);
            $templateValues[] = (int) $row->c;
        }

        $recurringYes = (clone $base)->whereNotNull('recurring_series_id')->count();
        $recurringNo = (clone $base)->whereNull('recurring_series_id')->count();

        $createdTrend = $this->dailyTrend(clone $base, 'created_at');
        $completedTrend = $this->dailyTrend(
            (clone $base)->where('status', 'done')->whereNotNull('completed_at'),
            'completed_at'
        );

        $charts = [
            'status' => $this->chartPair($statusLabels, $statusValues),
            'priority' => $this->chartPair($priorityLabels, $priorityValues),
            'domains' => $this->chartPair($domainLabelsChart, $domainValues, true),
            'assignees' => $this->chartPair($assigneeLabels, $assigneeCounts, true),
            'timeByAssignee' => $this->chartPair($timeByAssigneeLabels, $timeByAssigneeSeconds, true),
            'subjects' => $this->chartPair($subjectLabels, $subjectValues, true),
            'templates' => $this->chartPair($templateLabels, $templateValues, true),
            'recurring' => [
                'labels' => ['Standard', 'Recurring instance'],
                'values' => [$recurringNo, $recurringYes],
            ],
            'assignment' => [
                'labels' => ['Assigned', 'Unassigned'],
                'values' => [
                    (clone $base)->whereNotNull('assignee_id')->count(),
                    (clone $base)->whereNull('assignee_id')->count(),
                ],
            ],
            'createdTrend' => $this->trendOrPlaceholder($createdTrend),
            'completedTrend' => $this->trendOrPlaceholder($completedTrend),
        ];

        return [
            'kpis' => $kpis,
            'charts' => $charts,
        ];
    }

    /**
     * @param  array<int, string>  $labels
     * @param  array<int, int|float>  $values
     * @return array{labels: array<int, string>, values: array<int, int|float>}
     */
    protected function chartPair(array $labels, array $values, bool $placeholderIfEmpty = false): array
    {
        if ($placeholderIfEmpty && ($labels === [] || array_sum(array_map(fn ($v) => (int) $v, $values)) === 0)) {
            return [
                'labels' => ['No data for current filters'],
                'values' => [0],
            ];
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @param  array{labels: array<int, string>, values: array<int, int>}  $trend
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    protected function trendOrPlaceholder(array $trend): array
    {
        if ($trend['labels'] === []) {
            return [
                'labels' => ['—'],
                'values' => [0],
            ];
        }

        return $trend;
    }

    /**
     * @return array<string, float|int|string|null>
     */
    protected function buildKpis(Builder $base): array
    {
        $total = (clone $base)->count();
        $open = (clone $base)->whereNotIn('status', ['done', 'cancelled'])->count();
        $done = (clone $base)->where('status', 'done')->count();
        $cancelled = (clone $base)->where('status', 'cancelled')->count();
        $overdue = (clone $base)->overdue()->count();
        $unassigned = (clone $base)->whereNull('assignee_id')->count();
        $withSubject = (clone $base)->whereNotNull('subject_type')->count();

        $wiSub = (clone $base)->select('task_ops_work_items.id');

        $totalSeconds = (int) DB::table('task_ops_work_item_time_entries as te')
            ->whereIn('te.work_item_id', $wiSub)
            ->whereNotNull('te.ended_at')
            ->sum('te.duration_seconds');

        $commentTotal = (int) WorkItemComment::query()
            ->whereIn('work_item_id', $wiSub)
            ->count();

        $avgReview = WorkItemReview::query()
            ->whereIn('work_item_id', $wiSub)
            ->avg('score');
        $itemsWithReviews = (clone $base)->whereHas('reviews')->count();

        $avgCycleHours = $this->averageCycleTimeHours(clone $base);

        return [
            'total' => $total,
            'open' => $open,
            'done' => $done,
            'cancelled' => $cancelled,
            'overdue' => $overdue,
            'unassigned' => $unassigned,
            'with_subject' => $withSubject,
            'total_time_seconds' => (int) $totalSeconds,
            'comment_total' => (int) $commentTotal,
            'avg_review_score' => $avgReview !== null ? round((float) $avgReview, 2) : null,
            'items_with_reviews' => (int) $itemsWithReviews,
            'avg_cycle_time_hours' => $avgCycleHours,
            'done_rate_pct' => $total > 0 ? round(100 * $done / $total, 1) : null,
        ];
    }

    protected function averageCycleTimeHours(Builder $base): ?float
    {
        $driver = DB::connection()->getDriverName();
        $q = (clone $base)
            ->where('status', 'done')
            ->whereNotNull('completed_at');

        if ($driver === 'mysql') {
            $hours = $q->selectRaw(
                'AVG(TIMESTAMPDIFF(SECOND, task_ops_work_items.created_at, task_ops_work_items.completed_at)) / 3600 as h'
            )->value('h');
        } elseif ($driver === 'sqlite') {
            $hours = $q->selectRaw(
                'AVG((julianday(task_ops_work_items.completed_at) - julianday(task_ops_work_items.created_at)) * 24) as h'
            )->value('h');
        } else {
            $hours = $q->selectRaw(
                'AVG(EXTRACT(EPOCH FROM (task_ops_work_items.completed_at - task_ops_work_items.created_at))) / 3600.0 as h'
            )->value('h');
        }

        return $hours !== null ? round((float) $hours, 2) : null;
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    protected function dailyTrend(Builder $base, string $column): array
    {
        $driver = DB::connection()->getDriverName();
        $dateExpr = $driver === 'sqlite'
            ? "date({$column})"
            : "DATE({$column})";

        $rows = (clone $base)
            ->whereNotNull($column)
            ->selectRaw("{$dateExpr} as d, COUNT(*) as c")
            ->groupBy(DB::raw($dateExpr))
            ->orderBy('d')
            ->get();

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $labels[] = (string) $row->d;
            $values[] = (int) $row->c;
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }
}
