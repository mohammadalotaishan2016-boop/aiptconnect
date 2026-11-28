<?php

namespace Modules\Tasks\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Tasks\Entities\Task;

class TaskAssigned implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $taskId;
    public int $assigneeId;
    public int $workspaceId;
    public string $reference;
    public string $title;

    public function __construct(Task $task, int $assigneeId)
    {
        $this->taskId = (int) $task->id;
        $this->assigneeId = $assigneeId;
        $this->workspaceId = (int) $task->workspace_id;
        $this->reference = (string) $task->reference;
        $this->title = (string) $task->title;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('tasks.user.' . $this->assigneeId);
    }

    public function broadcastAs(): string
    {
        return 'Tasks.TaskAssigned';
    }

    public function broadcastWith(): array
    {
        return [
            'task_id'      => $this->taskId,
            'assignee_id'  => $this->assigneeId,
            'workspace_id' => $this->workspaceId,
            'reference'    => $this->reference,
            'title'        => $this->title,
        ];
    }
}
