<?php

namespace Modules\Tasks\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Tasks\Entities\ChatMessage;

class ChatMessageCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $messageId;
    public int $threadId;
    public int $userId;
    public ?string $body;
    public int $attachments;
    public ?string $createdAtIso;

    public function __construct(ChatMessage $message)
    {
        $this->messageId = (int) $message->id;
        $this->threadId = (int) $message->thread_id;
        $this->userId = (int) $message->user_id;
        $this->body = $message->body;
        $this->attachments = (int) $message->attachments()->count();
        $this->createdAtIso = $message->created_at?->toIso8601String();
    }

    public function broadcastOn()
    {
        return new PrivateChannel('tasks.thread.' . $this->threadId);
    }

    public function broadcastAs(): string
    {
        return 'Tasks.ChatMessageCreated';
    }

    public function broadcastWith(): array
    {
        return [
            'message_id'  => $this->messageId,
            'thread_id'   => $this->threadId,
            'user_id'     => $this->userId,
            'body'        => $this->body,
            'attachments' => $this->attachments,
            'created_at'  => $this->createdAtIso,
        ];
    }
}
