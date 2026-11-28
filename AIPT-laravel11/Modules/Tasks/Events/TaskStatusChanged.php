<?php

namespace Modules\Tasks\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Tasks\Entities\Task;

class TaskStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $taskId;
    public int $workspaceId;
    public string $reference;
    public string $previousStatus;
    public string $newStatus;

    public function __construct(Task $task, string $previous, string $new)
    {
        $this->taskId = (int) $task->id;
        $this->workspaceId = (int) $task->workspace_id;
        $this->reference = (string) $task->reference;
        $this->previousStatus = $previous;
        $this->newStatus = $new;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('tasks.workspace.' . $this->workspaceId);
    }

    public function broadcastAs(): string
    {
        return 'Tasks.TaskStatusChanged';
    }

    public function broadcastWith(): array
    {
        return [
            'task_id'        => $this->taskId,
            'workspace_id'   => $this->workspaceId,
            'reference'      => $this->reference,
            'previous_status'=> $this->previousStatus,
            'new_status'     => $this->newStatus,
        ];
    }
}
