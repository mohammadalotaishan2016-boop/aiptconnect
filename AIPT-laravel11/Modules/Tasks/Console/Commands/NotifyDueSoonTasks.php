<?php

namespace Modules\Tasks\Console\Commands;

use Illuminate\Console\Command;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Notifications\TaskDueSoonNotification;

class NotifyDueSoonTasks extends Command
{
    protected $signature = 'tasks:notify-due-soon {--hours=24 : Look-ahead window in hours}';

    protected $description = 'Notify assignees + watchers of tasks due within the look-ahead window.';

    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        $now = now();
        $window = $now->copy()->addHours((int) $hours);

        $tasks = Task::query()
            ->whereNull('completed_at')
            ->whereNull('archived_at')
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [$now, $window])
            ->with(['assignees:id', 'watchers:id'])
            ->get();

        $count = 0;
        foreach ($tasks as $task) {
            $userIds = collect()
                ->merge($task->assignees->pluck('id'))
                ->merge($task->watchers->pluck('id'))
                ->push($task->primary_assignee_id)
                ->push($task->created_by)
                ->filter()
                ->unique();

            foreach ($userIds as $uid) {
                $u = \App\Models\User::find($uid);
                if (! $u) {
                    continue;
                }
                try {
                    $u->notify(new TaskDueSoonNotification($task));
                    $count++;
                } catch (\Throwable $e) {
                    $this->warn("Failed to notify user {$uid} for task {$task->id}: " . $e->getMessage());
                }
            }
        }

        $this->info("Tasks: notified {$count} recipient(s) for {$tasks->count()} task(s) due within {$hours}h.");
        return self::SUCCESS;
    }
}
