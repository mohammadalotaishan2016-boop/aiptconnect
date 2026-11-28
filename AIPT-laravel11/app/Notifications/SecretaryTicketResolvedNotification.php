<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\Secretary\Entities\SecretaryTicket;

/**
 * Database-only (in-app) notification for secretary ticket resolution.
 */
class SecretaryTicketResolvedNotification extends Notification
{
    use Queueable;

    /**
     * @param  'creator'|'resolver'|'resolver_self'  $audience
     */
    public function __construct(
        public SecretaryTicket $ticket,
        public string $audience = 'creator'
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $base = [
            'ticket_number' => $this->ticket->ticket_number,
            'ticket_id' => $this->ticket->id,
        ];

        return match ($this->audience) {
            'resolver' => array_merge($base, [
                'type' => 'secretary_ticket_marked_resolved',
                'Title' => __('Ticket marked resolved'),
                'discription' => __('You marked ticket :num as resolved.', ['num' => $this->ticket->ticket_number]),
            ]),
            'resolver_self' => array_merge($base, [
                'type' => 'secretary_ticket_resolved_self',
                'Title' => __('Your ticket was resolved'),
                'discription' => __('You marked your ticket ":title" as resolved.', ['title' => $this->ticket->title]),
            ]),
            default => array_merge($base, [
                'type' => 'secretary_ticket_resolved',
                'Title' => __('Secretary ticket resolved'),
                'discription' => __('Your ticket ":title" is resolved.', ['title' => $this->ticket->title]),
            ]),
        };
    }
}
