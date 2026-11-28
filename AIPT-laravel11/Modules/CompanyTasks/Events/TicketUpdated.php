<?php

namespace Modules\CompanyTasks\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\CompanyTasks\Entities\Ticket;

class TicketUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Ticket $ticket;

    public function __construct(Ticket $ticket)
    {
        $this->ticket = $ticket;
    }

    public function broadcastOn(): array
    {
        // Broad updates for anyone in module (UI can filter client-side).
        return [
            new PrivateChannel('companytasks.stream'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'CompanyTasks.TicketUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'ticket' => [
                'id' => $this->ticket->id,
                'title' => $this->ticket->title,
                'status' => $this->ticket->status,
                'priority' => $this->ticket->priority,
                'assignee_id' => $this->ticket->current_assignee_id,
                'board_id' => $this->ticket->board_id,
                'column_id' => $this->ticket->column_id,
                'updated_at' => optional($this->ticket->updated_at)->toISOString(),
            ],
        ];
    }
}

