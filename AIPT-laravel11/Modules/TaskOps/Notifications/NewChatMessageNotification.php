<?php

namespace Modules\TaskOps\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewChatMessageNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $threadId,
        public string $senderName,
        public ?string $preview
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'message' => "New message from {$this->senderName}".($this->preview ? (": {$this->preview}") : '.'),
            'task_url' => route('taskops.chat.show', $this->threadId),
            'meta' => [
                'thread_id' => $this->threadId,
            ],
        ];
    }
}

