<?php

namespace Modules\Tasks\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Tasks\Entities\NotificationPreference;

class NotificationController extends Controller
{
    protected function tasksNotificationTypeLike(): string
    {
        // MySQL treats backslash as LIKE escape by default, so we must double it.
        // Stored notification `type` looks like: Modules\Tasks\Notifications\Foo
        return 'Modules\\\\Tasks\\\\Notifications\\\\%';
    }

    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-notifications-manage', ['only' => ['index', 'prefs', 'savePrefs', 'markAllRead', 'unreadCount', 'markRead']]);

        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $perPage = 25;

        $items = $user->notifications()
            ->where('type', 'like', $this->tasksNotificationTypeLike())
            ->orderByDesc('created_at')
            ->paginate($perPage);

        $unread = $user->unreadNotifications()
            ->where('type', 'like', $this->tasksNotificationTypeLike())
            ->count();

        return view('tasks::notifications.index', compact('items', 'unread'));
    }

    public function markRead(Request $request, string $id)
    {
        $user = $request->user();
        $n = $user->unreadNotifications()->where('id', $id)->first();
        if ($n) {
            $n->markAsRead();
        }
        return response()->json(['ok' => true]);
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()
            ->where('type', 'like', $this->tasksNotificationTypeLike())
            ->update(['read_at' => now()]);
        return back()->with('success', 'All Tasks notifications marked as read.');
    }

    public function unreadCount(Request $request)
    {
        $count = (int) $request->user()
            ->unreadNotifications()
            ->where('type', 'like', $this->tasksNotificationTypeLike())
            ->count();
        return response()->json(['count' => $count]);
    }

    public function prefs(Request $request)
    {
        $events = [
            'tasks.task.assigned',
            'tasks.task.status_changed',
            'tasks.task.commented',
            'tasks.task.due_soon',
            'tasks.task.spawned',
            'tasks.chat.message',
        ];

        $prefs = NotificationPreference::where('user_id', $request->user()->id)
            ->get()
            ->keyBy('event_type');

        return view('tasks::notifications.prefs', compact('events', 'prefs'));
    }

    public function savePrefs(Request $request)
    {
        $events = (array) $request->input('events', []);

        foreach ($events as $event => $channels) {
            NotificationPreference::updateOrCreate(
                ['user_id' => $request->user()->id, 'event_type' => $event],
                [
                    'database_enabled' => (bool) ($channels['database'] ?? false),
                    'beams_enabled'    => (bool) ($channels['beams'] ?? false),
                    'email_enabled'    => (bool) ($channels['email'] ?? false),
                ]
            );
        }

        return back()->with('success', 'Notification preferences saved.');
    }
}
