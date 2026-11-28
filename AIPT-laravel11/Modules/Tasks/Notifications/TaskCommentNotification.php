<?php

namespace Modules\Tasks\Notifications;

use Illuminate\Notifications\Notification;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\TaskComment;
use Modules\Tasks\Notifications\Channels\BeamsChannel;

class TaskCommentNotification extends Notification
{
    public function __construct(public Task $task, public TaskComment $comment) {}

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
        $actor = $this->comment->user;
        $mentionedIds = collect($this->comment->mentioned_user_ids ?? [])->map(fn ($v) => (int) $v);
        $isMentioned = $mentionedIds->contains((int) $notifiable->id);
        $message = $isMentioned
            ? sprintf('%s mentioned you on %s', $actor?->name ?: 'Someone', $this->task->reference)
            : sprintf('%s commented on %s', $actor?->name ?: 'Someone', $this->task->reference);

        return [
            'type'         => $isMentioned ? 'tasks.task.mentioned' : 'tasks.task.commented',
            'task_id'      => $this->task->id,
            'comment_id'   => $this->comment->id,
            'reference'    => $this->task->reference,
            'workspace_id' => $this->task->workspace_id,
            'actor_id'     => $actor?->id,
            'actor_name'   => $actor?->name,
            'message'      => $message,
            'preview'      => mb_substr((string) $this->comment->body, 0, 160),
            'url'          => route('tasks.show', [$this->task->workspace_id, $this->task->id]) . '#comment-' . $this->comment->id,
        ];
    }

    public function toBeams($notifiable): array
    {
        return [
            'title' => 'New comment on ' . $this->task->reference,
            'body'  => mb_substr((string) $this->comment->body, 0, 200) ?: 'New comment',
            'url'   => route('tasks.show', [$this->task->workspace_id, $this->task->id]) . '#comment-' . $this->comment->id,
        ];
    }
}
