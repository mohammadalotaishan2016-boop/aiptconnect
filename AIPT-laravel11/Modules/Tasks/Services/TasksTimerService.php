<?php

namespace Modules\Tasks\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\TaskTimeEntry;

class TasksTimerService
{
    public function __construct(private HistoryRecorder $history) {}

    /**
     * Stop any running timers for this user (all tasks), then start on the given task.
     */
    public function start(Task $task, User $user): TaskTimeEntry
    {
        return DB::transaction(function () use ($task, $user) {
            $this->stopAllRunningForUser($user->id);

            return TaskTimeEntry::create([
                'task_id'    => $task->id,
                'user_id'    => $user->id,
                'started_at' => now(),
                'note'       => null,
            ]);
        });
    }

    /**
     * Stop the running timer on this task for this user, if any.
     */
    public function stopRunningOnTask(int $userId, Task $task): bool
    {
        $entry = TaskTimeEntry::query()
            ->where('task_id', $task->id)
            ->where('user_id', $userId)
            ->whereNull('ended_at')
            ->first();

        if (! $entry) {
            return false;
        }

        $this->finalizeEntry($entry, $task);

        return true;
    }

    public function activeEntryForUserOnTask(int $userId, Task $task): ?TaskTimeEntry
    {
        return TaskTimeEntry::query()
            ->where('task_id', $task->id)
            ->where('user_id', $userId)
            ->whereNull('ended_at')
            ->first();
    }

    protected function stopAllRunningForUser(int $userId): void
    {
        TaskTimeEntry::query()
            ->where('user_id', $userId)
            ->whereNull('ended_at')
            ->with('task')
            ->get()
            ->each(function (TaskTimeEntry $e): void {
                $task = $e->task;
                if ($task) {
                    $this->finalizeEntry($e, $task);
                } else {
                    $this->finalizeEntryWithoutTaskSpend($e);
                }
            });
    }

    protected function finalizeEntryWithoutTaskSpend(TaskTimeEntry $entry): void
    {
        if ($entry->ended_at !== null) {
            return;
        }
        $entry->ended_at = now();
        $entry->duration_seconds = max(0, (int) $entry->started_at->diffInSeconds($entry->ended_at, true));
        $entry->save();
    }

    protected function finalizeEntry(TaskTimeEntry $entry, Task $task): void
    {
        if ($entry->ended_at !== null) {
            return;
        }

        $entry->ended_at = now();
        $entry->duration_seconds = max(0, (int) $entry->started_at->diffInSeconds($entry->ended_at, true));
        $entry->save();

        if ($entry->duration_seconds > 0) {
            $minutes = max(1, (int) ceil($entry->duration_seconds / 60.0));
            $task->increment('spent_minutes', $minutes);
            $this->history->record($task, 'time_logged', ['new_value' => (string) $minutes]);
        }
    }
}
