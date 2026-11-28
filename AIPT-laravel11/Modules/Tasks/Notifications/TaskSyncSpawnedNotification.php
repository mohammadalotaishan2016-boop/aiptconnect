<?php

namespace Modules\Tasks\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\TaskLink;
use Modules\Tasks\Notifications\Channels\BeamsChannel;

class TaskSyncSpawnedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task, public TaskLink $link) {}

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
            'type'         => 'tasks.task.spawned',
            'task_id'      => $this->task->id,
            'reference'    => $this->task->reference,
            'workspace_id' => $this->task->workspace_id,
            'target_module'=> $this->link->target_module,
            'target_label' => $this->link->target_label,
            'actor_id'     => $actor?->id,
            'actor_name'   => $actor?->name,
            'message'      => sprintf('%s spawned a %s record from %s',
                $actor?->name ?: 'Someone',
                $this->link->target_module,
                $this->task->reference),
            'url'          => route('tasks.show', [$this->task->workspace_id, $this->task->id]) . '#tab-sync',
        ];
    }

    public function toBeams($notifiable): array
    {
        return [
            'title' => 'Spawned ' . $this->link->target_module . ' record',
            'body'  => $this->link->target_label ?: ('Task ' . $this->task->reference),
            'url'   => route('tasks.show', [$this->task->workspace_id, $this->task->id]) . '#tab-sync',
        ];
    }
}
