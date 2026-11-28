<?php

namespace Modules\CompanyTasks\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\CompanyTasks\Entities\Ticket;

class TicketAssigned implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Ticket $ticket;
    public int $assignedToUserId;

    public function __construct(Ticket $ticket, int $assignedToUserId)
    {
        $this->ticket = $ticket;
        $this->assignedToUserId = $assignedToUserId;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('companytasks.user.' . $this->assignedToUserId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'CompanyTasks.TicketAssigned';
    }

    public function broadcastWith(): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'assigned_to' => $this->assignedToUserId,
            'title' => $this->ticket->title,
        ];
    }
}

