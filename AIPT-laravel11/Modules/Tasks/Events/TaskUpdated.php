<?php

namespace Modules\Tasks\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Tasks\Entities\Task;

class TaskUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $taskId;
    public int $workspaceId;
    public string $statusKey;
    public ?int $primaryAssigneeId;

    public function __construct(Task $task)
    {
        $this->taskId = (int) $task->id;
        $this->workspaceId = (int) $task->workspace_id;
        $this->statusKey = (string) $task->status_key;
        $this->primaryAssigneeId = $task->primary_assignee_id ? (int) $task->primary_assignee_id : null;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('tasks.workspace.' . $this->workspaceId);
    }

    public function broadcastAs(): string
    {
        return 'Tasks.TaskUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'task_id'             => $this->taskId,
            'workspace_id'        => $this->workspaceId,
            'status_key'          => $this->statusKey,
            'primary_assignee_id' => $this->primaryAssigneeId,
        ];
    }
}
