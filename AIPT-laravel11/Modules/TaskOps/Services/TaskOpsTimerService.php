<?php

namespace Modules\TaskOps\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\TaskOps\Entities\WorkItem;
use Modules\TaskOps\Entities\WorkItemTimeEntry;

class TaskOpsTimerService
{
    /**
     * Stop any running timers for this user (all tasks), then start on the given work item.
     */
    public function start(WorkItem $workItem, User $user): WorkItemTimeEntry
    {
        return DB::transaction(function () use ($workItem, $user) {
            $this->stopAllRunningForUser($user->id);

            return WorkItemTimeEntry::create([
                'work_item_id' => $workItem->id,
                'user_id' => $user->id,
                'started_at' => now(),
            ]);
        });
    }

    /**
     * Stop the running timer on this work item for this user, if any.
     */
    public function stopRunningOnWorkItem(int $userId, WorkItem $workItem): bool
    {
        $entry = WorkItemTimeEntry::query()
            ->where('work_item_id', $workItem->id)
            ->where('user_id', $userId)
            ->whereNull('ended_at')
            ->first();

        if (! $entry) {
            return false;
        }

        $this->finalizeEntry($entry);

        return true;
    }

    public function activeEntryForUserOnWorkItem(int $userId, WorkItem $workItem): ?WorkItemTimeEntry
    {
        return WorkItemTimeEntry::query()
            ->where('work_item_id', $workItem->id)
            ->where('user_id', $userId)
            ->whereNull('ended_at')
            ->first();
    }

    protected function stopAllRunningForUser(int $userId): void
    {
        WorkItemTimeEntry::query()
            ->where('user_id', $userId)
            ->whereNull('ended_at')
            ->get()
            ->each(fn (WorkItemTimeEntry $e) => $this->finalizeEntry($e));
    }

    protected function finalizeEntry(WorkItemTimeEntry $entry): void
    {
        if ($entry->ended_at !== null) {
            return;
        }

        $entry->ended_at = now();
        $entry->duration_seconds = max(0, (int) $entry->started_at->diffInSeconds($entry->ended_at, true));
        $entry->save();

        $stats = app(TaskOpsHrEmployeeStats::class);
        if ($entry->user_id) {
            $stats->forgetCacheForUser((int) $entry->user_id);
        }
        $workItem = WorkItem::query()->find($entry->work_item_id);
        if ($workItem?->assignee_id) {
            $stats->forgetCacheForUser((int) $workItem->assignee_id);
        }
    }
}
