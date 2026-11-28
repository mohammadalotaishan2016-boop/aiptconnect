<?php

namespace Modules\TaskOps\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\TaskOps\Entities\RecurringTaskSeries;
use Modules\TaskOps\Notifications\RecurringTaskSpawnFailedNotification;
use Modules\TaskOps\Events\WorkItemUpdated;
use Modules\TaskOps\Notifications\WorkItemAssignedNotification;
use Modules\TaskOps\Services\RecurringNextRunCalculator;
use Modules\TaskOps\Services\TaskOpsOutboundNotifier;
use Modules\TaskOps\Services\TaskOpsService;

class RunRecurringTaskSeries extends Command
{
    protected $signature = 'taskops:run-recurring';

    protected $description = 'Create TaskOps work items for due recurring task templates';

    public function handle(TaskOpsService $taskOps, TaskOpsOutboundNotifier $outbound): int
    {
        $now = now();

        $ids = RecurringTaskSeries::query()
            ->where('is_active', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', $now)
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $taskOps, $outbound, $now) {
                $series = RecurringTaskSeries::query()->whereKey($id)->lockForUpdate()->first();
                if (! $series || ! $series->is_active || ! $series->next_run_at || $series->next_run_at->greaterThan($now)) {
                    return;
                }

                $item = $taskOps->spawnWorkItemFromRecurringSeries($series);

                $series->last_run_at = $now;
                $series->next_run_at = RecurringNextRunCalculator::nextAfter($now, $series);
                $series->save();

                if (! $item) {
                    Log::warning('TaskOps recurring run produced no work item', [
                        'recurring_series_id' => $series->id,
                        'task_template_id' => $series->task_template_id,
                    ]);
                    if ($series->configured_by) {
                        $notifiable = User::query()->find($series->configured_by);
                        if ($notifiable) {
                            $notifiable->notify(new RecurringTaskSpawnFailedNotification($series));
                        }
                    }

                    return;
                }

                $this->notifyAssignmentAware($item, $series);
                $outbound->notifyAssigneeIfConfigured($item);
                try {
                    event(new WorkItemUpdated($item));
                } catch (\Throwable $e) {
                    // Broadcasting is optional; do not fail scheduled recurring runs when websocket server is down.
                    Log::warning('TaskOps WorkItemUpdated broadcast failed (recurring)', [
                        'work_item_id' => $item->id,
                        'recurring_series_id' => $series->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            });
        }

        return self::SUCCESS;
    }

    protected function notifyAssignmentAware(\Modules\TaskOps\Entities\WorkItem $item, RecurringTaskSeries $series): void
    {
        if (! $item->assignee_id) {
            return;
        }

        $assignee = User::query()->find($item->assignee_id);
        if (! $assignee) {
            return;
        }

        $actorId = $series->configured_by;
        if (! $actorId || (int) $assignee->id !== (int) $actorId) {
            $assignee->notify(new WorkItemAssignedNotification($item));
        }

        if ($assignee->manger_id) {
            $manager = User::query()->find($assignee->manger_id);
            if ($manager && (! $actorId || (int) $manager->id !== (int) $actorId)) {
                $manager->notify(new WorkItemAssignedNotification(
                    $item,
                    $assignee->name.' was assigned '.$item->reference.' — '.$item->title
                ));
            }
        }
    }
}
