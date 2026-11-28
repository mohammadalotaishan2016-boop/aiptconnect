<?php

namespace Modules\TaskOps\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\TaskOps\Entities\WorkItem;

class WorkItemStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public WorkItem $workItem,
        public string $oldStatus,
        public string $newStatus,
        public ?string $messageOverride = null,
    ) {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $default = 'Status: '.$this->oldStatus.' → '.$this->newStatus;

        return [
            'module' => 'taskops',
            'work_item_id' => $this->workItem->id,
            'reference' => $this->workItem->reference,
            'title' => $this->workItem->title,
            'message' => $this->messageOverride ?? $default,
            'task_url' => route('taskops.work-items.show', $this->workItem),
        ];
    }
}
