<?php

namespace Modules\Tasks\Notifications\Channels;

use App\Services\PusherBeamsService;
use Illuminate\Notifications\Notification;

/**
 * Custom notification channel that publishes Web Push via Pusher Beams.
 *
 * Notifications opt in by:
 *   - returning 'beams' (or BeamsChannel::class) from via()
 *   - implementing toBeams($notifiable): array{title:string, body:string, url?:string}
 *
 * Notifiable identity: we publish to interest "user.{id}" by default.
 */
class BeamsChannel
{
    public const NAME = 'beams';

    public function send($notifiable, Notification $notification): void
    {
        if (! config('tasks.beams.enabled', true)) {
            return;
        }

        // Guard: if PusherBeamsService hasn't been registered/created yet, skip silently.
        if (! class_exists(PusherBeamsService::class)) {
            return;
        }

        if (! method_exists($notification, 'toBeams')) {
            return;
        }

        $payload = $notification->toBeams($notifiable);
        if (! is_array($payload) || empty($payload['title']) || empty($payload['body'])) {
            return;
        }

        $userId = (int) ($notifiable->getKey() ?? $notifiable->id ?? 0);
        if ($userId <= 0) {
            return;
        }

        $interest = 'user.' . $userId;

        try {
            /** @var PusherBeamsService $beams */
            $beams = app(PusherBeamsService::class);
            $beams->publishToInterests(
                [$interest],
                (string) $payload['title'],
                (string) $payload['body'],
                $payload['url'] ?? null,
            );
        } catch (\Throwable $e) {
            \Log::warning('Tasks Beams publish failed', [
                'user_id' => $userId,
                'err'     => $e->getMessage(),
            ]);
        }
    }
}
