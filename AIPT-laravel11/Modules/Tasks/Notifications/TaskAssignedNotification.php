<?php

namespace Modules\Tasks\Notifications;

use Illuminate\Notifications\Notification;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Notifications\Channels\BeamsChannel;

class TaskAssignedNotification extends Notification
{
    public function __construct(public Task $task) {}

    public function via($notifiable): array
    {
        $channels = ['database'];
        if (config('tasks.beams.enabled', true)) {
            $channels[] = BeamsChannel::class;
        }
        return $channels;
    }

    public function toArray($notifiable): array
    {
        $actor = auth()->user();
        return [
            'type'         => 'tasks.task.assigned',
            'task_id'      => $this->task->id,
            'reference'    => $this->task->reference,
            'title'        => $this->task->title,
            'workspace_id' => $this->task->workspace_id,
            'actor_id'     => $actor?->id,
            'actor_name'   => $actor?->name,
            'message'      => sprintf('%s assigned task %s to you',
                $actor?->name ?: 'Someone',
                $this->task->reference,
            ),
            'url'          => route('tasks.show', [$this->task->workspace_id, $this->task->id]),
        ];
    }

    public function toBeams($notifiable): array
    {
        return [
            'title' => 'Task assigned: ' . $this->task->reference,
            'body'  => mb_substr($this->task->title, 0, 200),
            'url'   => route('tasks.show', [$this->task->workspace_id, $this->task->id]),
        ];
    }
}
