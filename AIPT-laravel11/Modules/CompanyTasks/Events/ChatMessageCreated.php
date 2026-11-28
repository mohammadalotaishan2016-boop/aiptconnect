<?php

namespace Modules\CompanyTasks\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\CompanyTasks\Entities\ChatMessage;

class ChatMessageCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ChatMessage $message)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('companytasks.thread.' . $this->message->thread_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'CompanyTasks.ChatMessageCreated';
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
                'type' => $m->type,
                'body' => $m->body,
                'created_at' => optional($m->created_at)->toISOString(),
                'attachments' => $m->attachments->map(fn ($a) => [
                    'id' => $a->id,
                    'kind' => $a->kind,
                    'filename' => $a->filename,
                    'mime' => $a->mime,
                    'size' => $a->size,
                ])->values()->all(),
            ],
        ];
    }
}

