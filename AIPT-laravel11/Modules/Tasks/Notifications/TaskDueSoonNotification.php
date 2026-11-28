<?php

namespace Modules\Tasks\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Notifications\Channels\BeamsChannel;

class TaskDueSoonNotification extends Notification implements ShouldQueue
{
    use Queueable;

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
        return [
            'type'         => 'tasks.task.due_soon',
            'task_id'      => $this->task->id,
            'reference'    => $this->task->reference,
            'title'        => $this->task->title,
            'due_at'       => optional($this->task->due_at)->toIso8601String(),
            'workspace_id' => $this->task->workspace_id,
            'message'      => 'Task ' . $this->task->reference . ' is due ' . optional($this->task->due_at)->diffForHumans(),
            'url'          => route('tasks.show', [$this->task->workspace_id, $this->task->id]),
        ];
    }

    public function toBeams($notifiable): array
    {
        return [
            'title' => 'Due soon: ' . $this->task->reference,
            'body'  => $this->task->title . ' — ' . optional($this->task->due_at)->diffForHumans(),
            'url'   => route('tasks.show', [$this->task->workspace_id, $this->task->id]),
        ];
    }
}
