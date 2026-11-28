<?php

namespace Modules\Tasks\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Notifications\Channels\BeamsChannel;

class TaskStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task, public string $previousStatus) {}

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
            'type'         => 'tasks.task.status_changed',
            'task_id'      => $this->task->id,
            'reference'    => $this->task->reference,
            'title'        => $this->task->title,
            'workspace_id' => $this->task->workspace_id,
            'previous'     => $this->previousStatus,
            'current'      => $this->task->status_key,
            'actor_id'     => $actor?->id,
            'actor_name'   => $actor?->name,
            'message'      => sprintf('%s moved %s from %s to %s',
                $actor?->name ?: 'Someone',
                $this->task->reference,
                $this->previousStatus,
                $this->task->status_key,
            ),
            'url'          => route('tasks.show', [$this->task->workspace_id, $this->task->id]),
        ];
    }

    public function toBeams($notifiable): array
    {
        return [
            'title' => $this->task->reference . ' → ' . $this->task->status_key,
            'body'  => mb_substr($this->task->title, 0, 200),
            'url'   => route('tasks.show', [$this->task->workspace_id, $this->task->id]),
        ];
    }
}
