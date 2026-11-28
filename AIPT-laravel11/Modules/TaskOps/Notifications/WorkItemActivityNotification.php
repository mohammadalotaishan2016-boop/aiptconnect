<?php

namespace Modules\TaskOps\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\TaskOps\Entities\WorkItem;

/**
 * Generic in-app alert for comments, reviews, checklist updates, etc.
 */
class WorkItemActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        public WorkItem $workItem,
        public string $message,
    ) {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'module' => 'taskops',
            'work_item_id' => $this->workItem->id,
            'reference' => $this->workItem->reference,
            'title' => $this->workItem->title,
            'message' => $this->message,
            'task_url' => route('taskops.work-items.show', $this->workItem),
        ];
    }
}
