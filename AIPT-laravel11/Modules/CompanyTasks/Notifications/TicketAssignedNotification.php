<?php

namespace Modules\CompanyTasks\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use Modules\CompanyTasks\Entities\Ticket;

class TicketAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(private Ticket $ticket)
    {
    }

    public function via($notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'companytasks.ticket_assigned',
            'ticket_id' => $this->ticket->id,
            'title' => $this->ticket->title,
            'url' => route('companytasks.tickets.show', $this->ticket),
        ];
    }

    public function toBroadcast($notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}

