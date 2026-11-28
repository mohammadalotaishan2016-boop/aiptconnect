<?php

namespace Modules\TaskOps\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\TaskOps\Entities\RecurringTaskSeries;

class RecurringTaskSpawnFailedNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected RecurringTaskSeries $series,
        protected string $reason = 'inactive template or assignee rules'
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => 'Recurring TaskOps template did not create a work item: '.$this->reason.'. Check template and default assignee.',
            'recurring_series_id' => $this->series->id,
            'task_template_id' => $this->series->task_template_id,
        ];
    }
}
