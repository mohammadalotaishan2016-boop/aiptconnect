<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\Secretary\Entities\SecretaryTicket;

/**
 * Database (in-app) notification when someone adds comment(s) on a secretary ticket.
 *
 * @param  'stakeholder'|'author'  $audience  stakeholder = others; author = commenter (parity with resolver notifications)
 */
class SecretaryTicketCommentNotification extends Notification
{
    use Queueable;

    public function __construct(
        public SecretaryTicket $ticket,
        public int $commentCount,
        public User $author,
        public string $audience = 'stakeholder'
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
        $num = $this->ticket->ticket_number;
        $name = $this->author->name;

        if ($this->audience === 'author') {
            $description = $this->commentCount === 1
                ? __('You added a comment on ticket :num.', ['num' => $num])
                : __('You added :count comments on ticket :num.', [
                    'count' => $this->commentCount,
                    'num' => $num,
                ]);

            return [
                'type' => 'secretary_ticket_comment_self',
                'ticket_number' => $num,
                'ticket_id' => $this->ticket->id,
                'comment_count' => $this->commentCount,
                'author_id' => $this->author->id,
                'Title' => __('Comment on secretary ticket'),
                'discription' => $description,
            ];
        }

        $description = $this->commentCount === 1
            ? __(':name added a comment on ticket :num.', ['name' => $name, 'num' => $num])
            : __(':name added :count comments on ticket :num.', [
                'name' => $name,
                'count' => $this->commentCount,
                'num' => $num,
            ]);

        return [
            'type' => 'secretary_ticket_comment',
            'ticket_number' => $num,
            'ticket_id' => $this->ticket->id,
            'comment_count' => $this->commentCount,
            'author_id' => $this->author->id,
            'Title' => __('New comment on secretary ticket'),
            'discription' => $description,
        ];
    }
}
