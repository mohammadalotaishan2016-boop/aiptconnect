<?php

namespace Modules\TaskOps\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\TaskOps\Entities\ChatMessage;

class ChatMessageCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ChatMessage $message)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('taskops.thread.' . $this->message->thread_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'TaskOps.ChatMessageCreated';
    }

    public function broadcastWith(): array
    {
        $m = $this->message->loadMissing(['user', 'attachments']);

        return [
            'message' => [
                'id' => $m->id,
                'thread_id' => $m->thread_id,
                'user_id' => $m->user_id,
                'user_name' => $m->user?->name,
                'body' => $m->body,
                'created_at' => optional($m->created_at)->toISOString(),
                'attachments' => $m->attachments->map(fn ($a) => [
                    'id' => $a->id,
                    'original_name' => $a->original_name,
                    'mime_type' => $a->mime_type,
                    'size_bytes' => $a->size_bytes,
                    'is_voice' => (bool) $a->is_voice,
                ])->values()->all(),
            ],
        ];
    }
}

