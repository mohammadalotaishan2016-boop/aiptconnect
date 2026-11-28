<?php

namespace Modules\TaskOps\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\TaskOps\Entities\WorkItem;

/**
 * HR-facing stats for an employee's linked app user — aligned with TaskOps reports
 * via {@see TaskOpsWorkTimeMetrics}.
 */
class TaskOpsHrEmployeeStats
{
    protected int $cacheTtlSeconds = 180;

    /**
     * @return array{
     *   time_logged_seconds_total: int,
     *   time_logged_seconds_this_month: int,
     *   time_logged_seconds_this_year: int,
     *   time_logged_as_timer_user_seconds_total: int,
     *   time_logged_as_timer_user_seconds_this_month: int,
     *   assignee_time_by_month: array<int, array{label: string, seconds: int}>,
     *   taskops_review_avg: float|null,
     *   taskops_review_count: int,
     *   tasks_assigned_open: int,
     *   tasks_assigned_done: int,
     * }|null
     */
    public function forUser(?int $userId): ?array
    {
        if (! $userId) {
            return null;
        }

        return Cache::remember(
            'taskops.hr_employee_stats.'.$userId,
            $this->cacheTtlSeconds,
            fn () => $this->computeForUser($userId)
        );
    }

    public function forgetCacheForUser(int $userId): void
    {
        Cache::forget('taskops.hr_employee_stats.'.$userId);
    }

    /**
     * @return array<string, mixed>
     */
    protected function computeForUser(int $userId): array
    {
        $now = Carbon::now();

        return [
            'time_logged_seconds_total' => TaskOpsWorkTimeMetrics::sumSecondsOnAssignedTasksAsAssignee($userId, null, null),
            'time_logged_seconds_this_month' => TaskOpsWorkTimeMetrics::sumSecondsOnAssignedTasksAsAssignee(
                $userId,
                $now->copy()->startOfMonth(),
                $now->copy()->endOfDay()
            ),
            'time_logged_seconds_this_year' => TaskOpsWorkTimeMetrics::sumSecondsOnAssignedTasksAsAssignee(
                $userId,
                $now->copy()->startOfYear(),
                $now->copy()->endOfDay()
            ),
            'time_logged_as_timer_user_seconds_total' => TaskOpsWorkTimeMetrics::sumSecondsLoggedByTimerUser($userId, null, null),
            'time_logged_as_timer_user_seconds_this_month' => TaskOpsWorkTimeMetrics::sumSecondsLoggedByTimerUser(
                $userId,
                $now->copy()->startOfMonth(),
                $now->copy()->endOfDay()
            ),
            'assignee_time_by_month' => TaskOpsWorkTimeMetrics::lastMonthsAssigneeSeconds($userId, 6),
            'taskops_review_avg' => $this->averageManagerReviewScore($userId),
            'taskops_review_count' => $this->managerReviewCount($userId),
            'tasks_assigned_open' => $this->countTasksAssigned($userId, 'open'),
            'tasks_assigned_done' => $this->countTasksAssigned($userId, 'done'),
        ];
    }

    protected function averageManagerReviewScore(int $userId): ?float
    {
        $row = DB::table('task_ops_work_item_reviews as r')
            ->join('task_ops_work_items as wi', 'wi.id', '=', 'r.work_item_id')
            ->where('wi.assignee_id', $userId)
            ->whereNull('wi.deleted_at')
            ->whereNotNull('r.score')
            ->selectRaw('AVG(r.score) as a')
            ->first();

        if (! $row || $row->a === null) {
            return null;
        }

        return round((float) $row->a, 2);
    }

    protected function managerReviewCount(int $userId): int
    {
        return (int) DB::table('task_ops_work_item_reviews as r')
            ->join('task_ops_work_items as wi', 'wi.id', '=', 'r.work_item_id')
            ->where('wi.assignee_id', $userId)
            ->whereNull('wi.deleted_at')
            ->count();
    }

    protected function countTasksAssigned(int $userId, string $mode): int
    {
        $q = WorkItem::query()->where('assignee_id', $userId);

        if ($mode === 'open') {
            $q->whereNotIn('status', ['done', 'cancelled']);
        } elseif ($mode === 'done') {
            $q->where('status', 'done');
        }

        return (int) $q->count();
    }
}
