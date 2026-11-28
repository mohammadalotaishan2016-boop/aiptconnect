<?php

namespace Modules\TaskOps\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\TaskOps\Entities\WorkItem;

/**
 * Hub narrative, 7-day heat strip, idle/stuck queue, and reassignment noise.
 */
class TaskOpsHubAnalytics
{
    /**
     * @return array<int, string> Markdown-safe plain text lines (use e() in Blade).
     */
    public function storyLines(Builder $base): array
    {
        $since = now()->subDays(7)->startOfDay();
        $day = now()->subDay();

        $createdWeek = (clone $base)->where('created_at', '>=', $since)->count();
        $doneWeek = (clone $base)
            ->where('status', 'done')
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', $since)
            ->count();
        $created24h = (clone $base)->where('created_at', '>=', $day)->count();
        $overdueNow = (clone $base)->overdue()->count();
        $inReview = (clone $base)->where('status', 'review')->count();

        $lines = [];
        $lines[] = "Last 7 days: {$createdWeek} new items, {$doneWeek} completed.";
        if ($created24h > 0) {
            $lines[] = "Last 24 hours: {$created24h} new items entered the queue.";
        }
        $lines[] = "Right now: {$overdueNow} overdue, {$inReview} in review.";

        return $lines;
    }

    /**
     * @return array<int, array{label: string, created: int, done: int}>
     */
    public function heatWeek(Builder $base): array
    {
        $out = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i)->startOfDay();
            $dEnd = (clone $d)->endOfDay();

            $created = (clone $base)->whereBetween('created_at', [$d, $dEnd])->count();
            $done = (clone $base)
                ->where('status', 'done')
                ->whereNotNull('completed_at')
                ->whereBetween('completed_at', [$d, $dEnd])
                ->count();

            $out[] = [
                'label' => $d->format('D j'),
                'created' => $created,
                'done' => $done,
            ];
        }

        return $out;
    }

    /**
     * Open items with no record update in N days (proxy for “stuck / idle”).
     *
     * @return Collection<int, WorkItem>
     */
    public function stuckItems(Builder $base): Collection
    {
        $days = (int) config('taskops.stuck_idle_days', 7);

        return (clone $base)
            ->open()
            ->where('updated_at', '<', now()->subDays((int) $days))
            ->with(['assignee', 'workDomains'])
            ->orderBy('updated_at')
            ->limit(12)
            ->get();
    }

    /**
     * Open items with many assignee changes (possible scope churn).
     *
     * @return Collection<int, WorkItem>
     */
    public function highChurnItems(Builder $base): Collection
    {
        $threshold = (int) config('taskops.reassign_alert_threshold', 3);

        $ids = DB::table('task_ops_work_item_activities')
            ->select('work_item_id')
            ->where('action', 'assigned')
            ->groupBy('work_item_id')
            ->havingRaw('COUNT(*) >= ?', [$threshold])
            ->pluck('work_item_id');

        if ($ids->isEmpty()) {
            return collect();
        }

        return (clone $base)
            ->open()
            ->whereIn('id', $ids->all())
            ->with(['assignee', 'workDomains'])
            ->orderByDesc('updated_at')
            ->limit(12)
            ->get();
    }
}
