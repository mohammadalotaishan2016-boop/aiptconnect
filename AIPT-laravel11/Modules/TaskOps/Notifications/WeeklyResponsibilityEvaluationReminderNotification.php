<?php

namespace Modules\TaskOps\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WeeklyResponsibilityEvaluationReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $missingCount,
        public string $weekStartDate
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'message' => "Weekly evaluation reminder: {$this->missingCount} team member(s) need evaluation for week {$this->weekStartDate}.",
            'task_url' => route('taskops.team.index'),
            'meta' => [
                'missing_count' => $this->missingCount,
                'week_start_date' => $this->weekStartDate,
            ],
        ];
    }
}

