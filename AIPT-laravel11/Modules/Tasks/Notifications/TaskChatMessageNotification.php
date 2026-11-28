<?php

namespace Modules\Tasks\Notifications;

use Illuminate\Notifications\Notification;
use Modules\Tasks\Entities\ChatMessage;
use Modules\Tasks\Notifications\Channels\BeamsChannel;

class TaskChatMessageNotification extends Notification
{
    public function __construct(public ChatMessage $message) {}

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
        $thread = $this->message->thread;
        $actor = $this->message->user;
        return [
            'type'        => 'tasks.chat.message',
            'thread_id'   => $thread->id,
            'message_id'  => $this->message->id,
            'scope'       => $thread->scope,
            'scope_id'    => $thread->scope_id,
            'actor_id'    => $actor?->id,
            'actor_name'  => $actor?->name,
            'message'     => sprintf('%s: %s', $actor?->name ?: 'Someone', mb_substr((string) $this->message->body, 0, 160) ?: '[attachment]'),
            'url'         => route('tasks.chat.show', [$thread->id]),
        ];
    }

    public function toBeams($notifiable): array
    {
        $thread = $this->message->thread;
        $actor = $this->message->user;
        return [
            'title' => $actor?->name ?: 'New message',
            'body'  => mb_substr((string) $this->message->body, 0, 200) ?: 'Sent an attachment',
            'url'   => route('tasks.chat.show', [$thread->id]),
        ];
    }
}
