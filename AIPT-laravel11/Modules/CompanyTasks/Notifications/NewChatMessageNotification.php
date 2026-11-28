<?php

namespace Modules\CompanyTasks\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use Modules\CompanyTasks\Entities\ChatMessage;

class NewChatMessageNotification extends Notification
{
    use Queueable;

    public function __construct(private ChatMessage $message)
    {
    }

    public function via($notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray($notifiable): array
    {
        $thread = $this->message->thread;
        $ticketId = $thread?->ticket_id;

        return [
            'type' => 'companytasks.chat_message',
            'thread_id' => $this->message->thread_id,
            'message_id' => $this->message->id,
            'ticket_id' => $ticketId,
            'from_user_id' => $this->message->user_id,
            'body_preview' => $this->message->type === 'voice' ? 'Voice message' : mb_substr((string) $this->message->body, 0, 120),
            'url' => $thread ? route('companytasks.chat.show', $thread) : null,
        ];
    }

    public function toBroadcast($notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}

