<?php

namespace Modules\CompanyTasks\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\CompanyTasks\Entities\Ticket;

class TicketMovedColumn implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public ?int $fromColumnId,
        public ?int $toColumnId
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('companytasks.stream'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'CompanyTasks.TicketMovedColumn';
    }

    public function broadcastWith(): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'from_column_id' => $this->fromColumnId,
            'to_column_id' => $this->toColumnId,
        ];
    }
}

