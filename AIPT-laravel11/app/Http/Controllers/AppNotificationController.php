<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppNotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $notifications = $user
            ->notifications()
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('notifications.app-index', compact('notifications'));
    }

    public function go(Request $request, string $id)
    {
        $user = $request->user();

        $notification = $user->notifications()->where('id', $id)->firstOrFail();
        if ($notification->read_at === null) {
            $notification->markAsRead();
            \Illuminate\Support\Facades\Cache::forget('nav.unread_count.'.$user->id);
        }

        $data = is_array($notification->data) ? $notification->data : [];
        $url = $data['task_url'] ?? $data['url'] ?? null;

        return $url ? redirect()->to($url) : redirect()->back();
    }

    public function markAllRead(Request $request)
    {
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);
        \Illuminate\Support\Facades\Cache::forget('nav.unread_count.'.$user->id);

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * SSE stream for realtime unread count.
     *
     * IMPORTANT: This endpoint is disabled by default. Long-lived streams under
     * Apache/PHP-FPM pin one worker per connected browser tab for ~25s, which
     * saturates worker pools and made the whole app slow under real load.
     *
     * To re-enable for a deployment that has enough workers (or runs under a
     * non-blocking server like FrankenPHP / RoadRunner), set
     *   APP_NOTIFICATIONS_SSE_ENABLED=true
     * in .env. The frontend (notification-poll.blade.php) currently does NOT
     * connect to this endpoint either way; polling is preferred at scale.
     */
    public function stream(Request $request): StreamedResponse
    {
        if (! (bool) env('APP_NOTIFICATIONS_SSE_ENABLED', false)) {
            return response()->stream(function () {
                // Intentionally empty.
            }, 204);
        }

        @ini_set('zlib.output_compression', '0');
        @ini_set('output_buffering', '0');

        return response()->stream(function () use ($request) {
            $started = microtime(true);
            $lastCount = null;
            $userId = (int) $request->user()->id;

            $send = function (string $event, array $data): void {
                echo "event: {$event}\n";
                echo 'data: '.json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n\n";
                @ob_flush();
                @flush();
            };

            $send('ping', ['ok' => true, 't' => time()]);

            while (microtime(true) - $started < 25) {
                if (connection_aborted()) {
                    break;
                }

                $count = (int) \Illuminate\Support\Facades\Cache::remember(
                    'nav.unread_count.'.$userId,
                    5,
                    fn () => $request->user()->unreadNotifications()->count()
                );
                if ($lastCount === null || $count !== $lastCount) {
                    $lastCount = $count;
                    $send('unread', ['count' => $count]);
                }

                sleep(2); // Lower DB pressure: poll cache every ~2s instead of 0.8s.
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}

