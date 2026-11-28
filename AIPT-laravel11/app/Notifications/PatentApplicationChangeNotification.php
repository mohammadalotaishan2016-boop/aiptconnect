<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PatentApplicationChangeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $eventId,
        public int $applicationId,
        public string $applicationType,
        public string $changeType,
        public string $title,
        public string $message,
        public string $url,
        public ?string $actorName = null,
        public ?string $actorRole = null,
        public ?int $actorId = null,
        public string $notificationKind = 'update',
        public ?string $deadlineDate = null,
    ) {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'module' => 'patent',
            'event_id' => $this->eventId,
            'notification_kind' => $this->notificationKind,
            'application_id' => $this->applicationId,
            'application_type' => $this->applicationType,
            'change_type' => $this->changeType,
            'title' => $this->title,
            'message' => $this->message,
            'actor_name' => $this->actorName,
            'actor_role' => $this->actorRole,
            'actor_id' => $this->actorId,
            'deadline_date' => $this->deadlineDate,
            'url' => $this->url,
        ];
    }
}
