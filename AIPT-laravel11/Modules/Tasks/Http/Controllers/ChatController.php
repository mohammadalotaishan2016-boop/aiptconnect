<?php

namespace Modules\Tasks\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Tasks\Entities\ChatAttachment;
use Modules\Tasks\Entities\ChatMessage;
use Modules\Tasks\Entities\ChatThread;
use Modules\Tasks\Entities\ChatThreadParticipant;
use Modules\Tasks\Entities\Task;
use Modules\Tasks\Entities\Workspace;
use Modules\Tasks\Events\ChatMessageCreated;
use Modules\Tasks\Notifications\TaskChatMessageNotification;
use Modules\Tasks\Support\VoiceRecordingRules;

class ChatController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:tasks-chat-use', ['only' => ['index', 'openDirectMessage', 'show', 'messages', 'send', 'downloadAttachment', 'participants', 'addParticipants', 'removeParticipant', 'markRead', 'stream', 'openTaskThread']]);

        $this->middleware('auth');
    }

    public function index()
    {
        $userId = (int) auth()->id();
        $threads = ChatThread::query()
            ->whereExists(fn ($q) => $q->select(DB::raw(1))
                ->from('tasks_chat_thread_participants')
                ->whereColumn('thread_id', 'tasks_chat_threads.id')
                ->where('user_id', $userId))
            ->with(['participants.user:id,name', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->orderByDesc('last_message_at')
            ->limit(100)
            ->get();

        $dmUsers = User::query()
            ->where('id', '!=', $userId)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('tasks::chat.index', compact('threads', 'dmUsers'));
    }

    /** Open or create a private 1:1 chat with another user. */
    public function openDirectMessage(User $user)
    {
        $me = (int) auth()->id();
        abort_if((int) $user->id === $me, 422, 'You cannot message yourself.');

        $thread = ChatThread::findOrCreateDirect($me, (int) $user->id);

        return redirect()->route('tasks.chat.show', $thread);
    }

    public function show(ChatThread $thread)
    {
        $userId = (int) auth()->id();
        abort_unless($thread->isParticipant($userId), 403);

        $messages = $thread->messages()
            ->with(['user:id,name,email', 'attachments'])
            ->orderBy('id')
            ->limit(200)
            ->get();

        // Update read cursor
        ChatThreadParticipant::where('thread_id', $thread->id)
            ->where('user_id', $userId)
            ->update([
                'last_read_at' => now(),
                'last_read_message_id' => $messages->last()?->id,
            ]);

        $participants = $thread->participants()->with('user:id,name,email')->get();
        $participantIds = $participants->pluck('user_id')->all();
        $isDirect = $thread->isDirect();
        $isAdmin = ! $isDirect && $participants->where('user_id', $userId)->where('role', 'admin')->isNotEmpty();
        $displayTitle = $thread->displayTitleFor($userId);

        // Group threads only: admins can invite more people. DMs are always exactly two users.
        $invitableUsers = $isAdmin
            ? User::whereNotIn('id', $participantIds)->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        return view('tasks::chat.show', compact(
            'thread',
            'messages',
            'participants',
            'isAdmin',
            'invitableUsers',
            'isDirect',
            'displayTitle',
        ));
    }

    /** JSON: participants list for live updates (admin-only for invitable list). */
    public function participants(ChatThread $thread)
    {
        $userId = (int) auth()->id();
        abort_unless($thread->isParticipant($userId), 403);

        $participants = $thread->participants()->with('user:id,name,email')->get();
        $participantIds = $participants->pluck('user_id')->all();
        $isAdmin = $participants->where('user_id', $userId)->where('role', 'admin')->isNotEmpty();

        $invitableUsers = $isAdmin
            ? User::whereNotIn('id', $participantIds)->orderBy('name')->limit(500)->get(['id', 'name', 'email'])
            : collect();

        return response()->json([
            'ok' => true,
            'is_admin' => $isAdmin,
            'participants' => $participants->map(fn ($p) => [
                'user_id' => (int) $p->user_id,
                'role' => (string) $p->role,
                'name' => (string) ($p->user?->name ?? ''),
                'email' => (string) ($p->user?->email ?? ''),
                'last_read_message_id' => $p->last_read_message_id ? (int) $p->last_read_message_id : null,
            ])->values(),
            'invitable' => $invitableUsers->map(fn ($u) => [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'email' => (string) ($u->email ?? ''),
            ])->values(),
        ]);
    }

    /**
     * JSON: fetch messages for infinite scroll / realtime catch-up.
     * Query:
     * - before_id: fetch older messages (< before_id), newest-first.
     * - after_id: fetch newer messages (> after_id), oldest-first.
     */
    public function messages(Request $request, ChatThread $thread)
    {
        $userId = (int) auth()->id();
        abort_unless($thread->isParticipant($userId), 403);

        $data = $request->validate([
            'before_id' => ['nullable', 'integer', 'min:1'],
            'after_id'  => ['nullable', 'integer', 'min:0'],
            'limit'     => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $limit = (int) ($data['limit'] ?? 30);
        $beforeId = isset($data['before_id']) ? (int) $data['before_id'] : null;
        $afterId  = isset($data['after_id']) ? (int) $data['after_id'] : null;

        $q = ChatMessage::query()
            ->where('thread_id', $thread->id)
            ->with(['user:id,name,email', 'attachments']);

        if ($beforeId) {
            $q->where('id', '<', $beforeId)->orderByDesc('id');
        } else {
            $q->orderBy('id');
        }

        if ($afterId !== null && $afterId > 0) {
            $q->where('id', '>', $afterId)->orderBy('id');
        }

        $rows = $q->limit($limit + 1)->get();
        $hasMore = $rows->count() > $limit;
        $rows = $rows->take($limit);

        // Normalize ordering: API returns oldest->newest for rendering append.
        $ordered = $beforeId ? $rows->sortBy('id')->values() : $rows->values();

        $items = $ordered->map(function (ChatMessage $m) use ($thread) {
            return [
                'id' => (int) $m->id,
                'user_id' => (int) $m->user_id,
                'created_at' => $m->created_at?->toIso8601String(),
                'html' => view('tasks::partials.chat-message', ['m' => $m, 'thread' => $thread])->render(),
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'items' => $items,
            'has_more' => $hasMore,
            'next_before_id' => $beforeId ? ($ordered->first()?->id) : null,
            'last_id' => $items->last()['id'] ?? null,
        ]);
    }

    /** JSON: mark messages read for current user. */
    public function markRead(Request $request, ChatThread $thread)
    {
        $userId = (int) auth()->id();
        abort_unless($thread->isParticipant($userId), 403);

        $data = $request->validate([
            'last_read_message_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $lastId = (int) ($data['last_read_message_id'] ?? 0);
        if ($lastId <= 0) {
            $lastId = (int) ChatMessage::where('thread_id', $thread->id)->max('id');
        }

        ChatThreadParticipant::where('thread_id', $thread->id)
            ->where('user_id', $userId)
            ->update([
                'last_read_at' => now(),
                'last_read_message_id' => $lastId ?: null,
            ]);

        return response()->json(['ok' => true, 'last_read_message_id' => $lastId]);
    }

    /**
     * Open or create the thread for a given task; only members of the workspace can use it.
     */
    public function openTaskThread(Workspace $workspace, Task $task)
    {
        $this->ensureMember($workspace);
        abort_unless($task->workspace_id === $workspace->id, 404);

        $thread = ChatThread::firstOrCreate(
            ['scope' => 'task', 'scope_id' => $task->id],
            ['title' => 'Task ' . $task->reference, 'created_by' => auth()->id()]
        );

        // Auto-add participants: creator, primary assignee, all assignees, all watchers, current user.
        $userIds = collect()
            ->merge($task->assignees()->pluck('users.id')->all())
            ->merge($task->watchers()->pluck('users.id')->all())
            ->push($task->primary_assignee_id)
            ->push($task->created_by)
            ->push(auth()->id())
            ->filter()->map(fn ($v) => (int) $v)->unique();

        foreach ($userIds as $uid) {
            ChatThreadParticipant::firstOrCreate(
                ['thread_id' => $thread->id, 'user_id' => $uid],
                ['role' => $uid === (int) $thread->created_by ? 'admin' : 'member']
            );
        }

        return redirect()->route('tasks.chat.show', $thread);
    }

    public function send(Request $request, ChatThread $thread)
    {
        $userId = (int) auth()->id();
        abort_unless($thread->isParticipant($userId), 403);

        $data = $request->validate([
            'body'                 => ['nullable', 'string', 'max:10000'],
            'attachments'          => ['nullable', 'array', 'max:10'],
            'attachments.*'        => ['file', 'max:20480'],
            'voice_recordings'   => VoiceRecordingRules::arrayRules(),
            'voice_recordings.*' => VoiceRecordingRules::fileRules(),
        ]);

        if (empty($data['body']) && empty($data['attachments']) && empty($data['voice_recordings'])) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'empty'], 422);
            }
            return back()->withErrors(['body' => 'Cannot send empty message.']);
        }

        $message = DB::transaction(function () use ($thread, $data, $request, $userId) {
            $msg = ChatMessage::create([
                'thread_id' => $thread->id,
                'user_id'   => $userId,
                'body'      => $data['body'] ?? null,
            ]);

            $disk = config('tasks.storage_disk', 'public');
            $root = trim((string) config('tasks.storage_root', 'tasks'), '/');
            $folder = "{$root}/chat/{$thread->id}/{$msg->id}";

            foreach ((array) $request->file('attachments', []) as $file) {
                $path = $file->store($folder, $disk);
                ChatAttachment::create([
                    'message_id'    => $msg->id,
                    'disk'          => $disk,
                    'path'          => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type'     => $file->getMimeType(),
                    'size_bytes'    => $file->getSize(),
                    'is_voice'      => false,
                ]);
            }
            foreach ((array) $request->file('voice_recordings', []) as $file) {
                $path = $file->store($folder, $disk);
                ChatAttachment::create([
                    'message_id'    => $msg->id,
                    'disk'          => $disk,
                    'path'          => $path,
                    'original_name' => $file->getClientOriginalName() ?: 'voice.webm',
                    'mime_type'     => $file->getMimeType() ?: 'audio/webm',
                    'size_bytes'    => $file->getSize(),
                    'is_voice'      => true,
                ]);
            }

            $thread->last_message_at = now();
            $thread->save();

            ChatThreadParticipant::where('thread_id', $thread->id)
                ->where('user_id', $userId)
                ->update(['last_read_at' => now()]);

            return $msg->load('attachments');
        });

        // Broadcast (queued, non-blocking)
        try {
            event(new ChatMessageCreated($message));
        } catch (\Throwable $e) {
            \Log::warning('Tasks chat broadcast failed', ['err' => $e->getMessage()]);
        }

        // Notifications — eager-load relations once so toArray() doesn't fire
        // extra queries per user, then dispatch each as a queued job so the
        // HTTP response returns immediately (no blocking Beams/database writes).
        $message->loadMissing(['thread', 'user:id,name']);
        $otherIds = ChatThreadParticipant::where('thread_id', $thread->id)
            ->where('user_id', '!=', $userId)
            ->pluck('user_id');

        if ($otherIds->isNotEmpty()) {
            User::whereIn('id', $otherIds)
                ->get(['id', 'name', 'email'])
                ->each(function ($u) use ($message) {
                    try {
                        $u->notify(new TaskChatMessageNotification($message));
                    } catch (\Throwable $e) {
                        \Log::debug('Tasks chat notify failed', ['uid' => $u->id, 'err' => $e->getMessage()]);
                    }
                });
        }

        if ($request->wantsJson()) {
            $message->loadMissing(['user:id,name,email']);
            return response()->json([
                'ok' => true,
                'message' => $message,
                'html' => view('tasks::partials.chat-message', ['m' => $message->loadMissing('attachments'), 'thread' => $thread])->render(),
            ]);
        }
        return back();
    }

    public function downloadAttachment(ChatThread $thread, ChatMessage $message, ChatAttachment $attachment)
    {
        $userId = (int) auth()->id();
        abort_unless($thread->isParticipant($userId), 403);
        abort_unless($message->thread_id === $thread->id && $attachment->message_id === $message->id, 404);

        $disk = Storage::disk($attachment->disk ?: 'public');
        abort_unless($disk->exists($attachment->path), 404);
        return $disk->download($attachment->path, $attachment->original_name ?: basename($attachment->path));
    }

    /**
     * Add one or more users to a chat thread (admin or thread creator only).
     */
    public function addParticipants(Request $request, ChatThread $thread)
    {
        abort_if($thread->isDirect(), 422, 'Cannot add participants to a private direct message.');

        $userId = (int) auth()->id();
        $me = ChatThreadParticipant::where('thread_id', $thread->id)->where('user_id', $userId)->first();
        abort_unless($me && $me->role === 'admin', 403);

        $data = $request->validate(['user_ids' => ['required', 'array'], 'user_ids.*' => ['integer', 'exists:users,id']]);

        foreach ($data['user_ids'] as $uid) {
            ChatThreadParticipant::firstOrCreate(
                ['thread_id' => $thread->id, 'user_id' => (int) $uid],
                ['role' => 'member']
            );
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }
        return back()->with('success', count($data['user_ids']) . ' participant(s) added.');
    }

    /**
     * Remove a participant from a thread (admin only, cannot remove self if last admin).
     */
    public function removeParticipant(ChatThread $thread, int $userId)
    {
        abort_if($thread->isDirect(), 422, 'Cannot remove participants from a private direct message.');

        $me = (int) auth()->id();
        $myRow = ChatThreadParticipant::where('thread_id', $thread->id)->where('user_id', $me)->first();
        abort_unless($myRow && $myRow->role === 'admin', 403);

        ChatThreadParticipant::where('thread_id', $thread->id)->where('user_id', $userId)->delete();

        if (request()->wantsJson()) {
            return response()->json(['ok' => true]);
        }
        return back()->with('success', 'Participant removed.');
    }

    /** SSE fallback for environments without broadcasting / WebSockets. */
    public function stream(Request $request, ChatThread $thread)
    {
        $userId = (int) auth()->id();
        abort_unless($thread->isParticipant($userId), 403);

        $lastId = (int) $request->query('last_id', 0);

        @ini_set('zlib.output_compression', '0');
        @ini_set('output_buffering', '0');

        return response()->stream(function () use ($thread, $lastId) {
            $started = microtime(true);
            $cursor = $lastId;

            $send = function (string $event, array $data, ?string $id = null): void {
                if ($id !== null) {
                    echo "id: {$id}\n";
                }
                echo "event: {$event}\n";
                echo 'data: ' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n\n";
                @ob_flush();
                @flush();
            };

            $send('ping', ['ok' => true], null);

            while ((microtime(true) - $started) < 25) {
                if (connection_aborted()) {
                    break;
                }

                $rows = ChatMessage::query()
                    ->where('thread_id', $thread->id)
                    ->where('id', '>', $cursor)
                    ->with(['user:id,name', 'attachments'])
                    ->orderBy('id')
                    ->limit(50)
                    ->get();

                foreach ($rows as $row) {
                    $cursor = (int) $row->id;
                    $send('Tasks.ChatMessageCreated', [
                        'message_id'  => $cursor,
                        'thread_id'   => (int) $row->thread_id,
                        'user_id'     => (int) $row->user_id,
                        'body'        => $row->body,
                        'attachments' => $row->attachments->count(),
                        'created_at'  => $row->created_at?->toIso8601String(),
                    ], (string) $cursor);
                }

                usleep(900000);
            }
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache, no-store, must-revalidate',
            'Pragma'            => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
