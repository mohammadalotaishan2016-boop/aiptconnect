<?php

namespace Modules\TaskOps\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\TaskOps\Entities\WorkItem;

class WorkItemAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public WorkItem $workItem,
        public ?string $messageOverride = null,
    ) {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $ref = $this->workItem->reference;

        return [
            'module' => 'taskops',
            'work_item_id' => $this->workItem->id,
            'reference' => $ref,
            'title' => $this->workItem->title,
            'message' => $this->messageOverride ?? ('You were assigned: '.$ref),
            'task_url' => route('taskops.work-items.show', $this->workItem),
        ];
    }
}
