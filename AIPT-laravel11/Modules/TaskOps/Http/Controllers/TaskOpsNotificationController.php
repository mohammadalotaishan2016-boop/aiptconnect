<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\TaskOps\Support\TaskOpsNotificationTypes;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskOpsNotificationController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:taskops-work-item-list', ['only' => ['index', 'stream']]);
    }

    private function can(string $permission): bool
    {
        $u = Auth::user();
        if (! $u) {
            return false;
        }
        return method_exists($u, 'canTransaction') ? $u->canTransaction($permission) : $u->can($permission);
    }

    /**
     * Laravel database notifications for TaskOps (assign + status), with links to work items.
     */
    public function index()
    {
        // Critical: Alerts should be visible for TaskOps users (chat/responsibilities),
        // not only work-item list users.
        abort_unless(
            $this->can('taskops-work-item-list')
                || $this->can('taskops-chat-use')
                || $this->can('taskops-responsibility-evaluate')
                || $this->can('taskops-responsibility-manage'),
            403
        );

        $notifications = auth()->user()
            ->notifications()
            ->whereIn('type', TaskOpsNotificationTypes::databaseTypes())
            ->paginate(30)
            ->withQueryString();

        return view('taskops::notifications.index', compact('notifications'));
    }

    /**
     * SSE stream: push newly-created TaskOps notifications for this user (no websockets required).
     *
     * Query params:
     * - since: ISO datetime string (optional) to only send newer rows
     */
    public function stream(Request $request): StreamedResponse
    {
        abort_unless(
            $this->can('taskops-work-item-list')
                || $this->can('taskops-chat-use')
                || $this->can('taskops-responsibility-evaluate')
                || $this->can('taskops-responsibility-manage'),
            403
        );

        $sinceRaw = (string) $request->query('since', '');
        $since = null;
        if ($sinceRaw !== '') {
            try {
                $since = \Carbon\Carbon::parse($sinceRaw);
            } catch (\Throwable $e) {
                $since = null;
            }
        }

        @ini_set('zlib.output_compression', '0');
        @ini_set('output_buffering', '0');

        return response()->stream(function () use ($request, $since) {
            $started = microtime(true);
            $lastSeen = $since;

            $send = function (string $event, array $data, ?string $id = null): void {
                if ($id !== null) {
                    echo "id: {$id}\n";
                }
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

                $q = $request->user()
                    ->notifications()
                    ->whereIn('type', TaskOpsNotificationTypes::databaseTypes())
                    ->orderBy('created_at')
                    ->limit(25);

                if ($lastSeen) {
                    $q->where('created_at', '>', $lastSeen);
                }

                $rows = $q->get();

                foreach ($rows as $n) {
                    $lastSeen = $n->created_at;
                    $send('taskops.notification', [
                        'id' => $n->id,
                        'type' => $n->type,
                        'created_at' => optional($n->created_at)->toISOString(),
                        'read_at' => optional($n->read_at)->toISOString(),
                        'data' => is_array($n->data) ? $n->data : [],
                    ], (string) $n->id);
                }

                // keep-alive
                if (((int) (microtime(true) - $started)) % 5 === 0) {
                    $send('ping', ['t' => time()]);
                }

                usleep(800000); // ~0.8s
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
