<?php

namespace Modules\TaskOps\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\TaskOps\Entities\WorkItem;

class WorkItemUpdated implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(public WorkItem $workItem)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('task-ops')];
    }

    public function broadcastAs(): string
    {
        return 'work-item.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->workItem->id,
            'reference' => $this->workItem->reference,
            'status' => $this->workItem->status,
            'assignee_id' => $this->workItem->assignee_id,
        ];
    }
}
