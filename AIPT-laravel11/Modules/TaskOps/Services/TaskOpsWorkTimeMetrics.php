<?php

namespace Modules\TaskOps\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\TaskOps\Entities\WorkItem;

/**
 * Single place for TaskOps timer joins and sums (assignee vs timer user).
 * Used by reports and HR profile stats so numbers stay aligned.
 */
final class TaskOpsWorkTimeMetrics
{
    /**
     * Join completed timer segments onto a work-items query.
     */
    public static function addCompletedTimeEntriesJoin(Builder $query): void
    {
        $query->join('task_ops_work_item_time_entries as te', function ($j) {
            $j->on('te.work_item_id', '=', 'task_ops_work_items.id')
                ->whereNotNull('te.ended_at');
        });
    }

    /**
     * Sum duration on tasks where $userId is assignee (matches Reports → time by assignee).
     */
    public static function sumSecondsOnAssignedTasksAsAssignee(int $userId, ?Carbon $from, ?Carbon $to): int
    {
        $q = WorkItem::query()
            ->where('task_ops_work_items.assignee_id', $userId);

        self::addCompletedTimeEntriesJoin($q);

        if ($from) {
            $q->where('te.ended_at', '>=', $from);
        }
        if ($to) {
            $q->where('te.ended_at', '<=', $to);
        }

        return (int) $q->sum('te.duration_seconds');
    }

    /**
     * Sum duration logged by $userId as the user who ran the timer (may differ from assignee).
     */
    public static function sumSecondsLoggedByTimerUser(int $userId, ?Carbon $from, ?Carbon $to): int
    {
        $q = DB::table('task_ops_work_item_time_entries as te')
            ->where('te.user_id', $userId)
            ->whereNotNull('te.ended_at');

        if ($from) {
            $q->where('te.ended_at', '>=', $from);
        }
        if ($to) {
            $q->where('te.ended_at', '<=', $to);
        }

        return (int) $q->sum('te.duration_seconds');
    }

    /**
     * @return array<int, array{label: string, seconds: int}>
     */
    public static function lastMonthsAssigneeSeconds(int $userId, int $months = 6): array
    {
        $months = max(1, min(24, $months));
        $out = [];
        $now = Carbon::now();

        for ($i = $months - 1; $i >= 0; $i--) {
            $start = $now->copy()->subMonths($i)->startOfMonth();
            $end = $now->copy()->subMonths($i)->endOfMonth();
            $out[] = [
                'label' => $start->format('M Y'),
                'seconds' => self::sumSecondsOnAssignedTasksAsAssignee($userId, $start, $end),
            ];
        }

        return $out;
    }
}
