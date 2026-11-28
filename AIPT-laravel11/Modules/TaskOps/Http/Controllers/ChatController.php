<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Modules\TaskOps\Entities\ChatAttachment;
use Modules\TaskOps\Entities\ChatMessage;
use Modules\TaskOps\Entities\ChatParticipant;
use Modules\TaskOps\Entities\ChatThread;
use Modules\TaskOps\Events\ChatMessageCreated;
use Modules\TaskOps\Notifications\NewChatMessageNotification;

class ChatController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:taskops-chat-use', ['only' => ['index', 'store', 'create', 'show', 'updateGroup', 'send', 'downloadAttachment', 'addParticipants', 'removeParticipant', 'stream']]);
    }

    private function can(string $permission): bool
    {
        $u = Auth::user();
        if (! $u) return false;
        return method_exists($u, 'canTransaction') ? $u->canTransaction($permission) : $u->can($permission);
    }

    private function require(string $permission): void
    {
        abort_unless($this->can($permission), 403);
    }

    private function requireThreadAccess(ChatThread $thread): void
    {
        $me = Auth::id();
        abort_unless($me, 403);

        if ($this->can('taskops-chat-admin')) {
            return;
        }

        $isParticipant = ChatParticipant::query()
            ->where('thread_id', $thread->id)
            ->where('user_id', $me)
            ->exists();

        abort_unless($isParticipant, 403);
    }

    private function requireThreadAdmin(ChatThread $thread): void
    {
        $me = Auth::id();
        abort_unless($me, 403);

        if ($this->can('taskops-chat-admin')) {
            return;
        }

        $isAdmin = ChatParticipant::query()
            ->where('thread_id', $thread->id)
            ->where('user_id', $me)
            ->where('role', 'admin')
            ->exists();

        abort_unless($isAdmin, 403);
    }

    public function index(Request $request)
    {
        $this->require('taskops-chat-use');

        $me = Auth::id();
        $q = trim((string) $request->get('q', ''));

        $threads = ChatThread::query()
            ->whereIn('id', function ($sub) use ($me) {
                $sub->select('thread_id')->from('task_ops_chat_participants')->where('user_id', $me);
            })
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where('title', 'like', '%'.$q.'%');
            })
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $participants = ChatParticipant::query()
            ->whereIn('thread_id', $threads->pluck('id'))
            ->with('user')
            ->get()
            ->groupBy('thread_id');

        $lastMessages = ChatMessage::query()
            ->whereIn('thread_id', $threads->pluck('id'))
            ->select('thread_id', DB::raw('MAX(id) as last_id'))
            ->groupBy('thread_id')
            ->pluck('last_id', 'thread_id');

        $lastMessageRows = ChatMessage::query()
            ->whereIn('id', $lastMessages->values())
            ->with('user')
            ->get()
            ->keyBy('id');

        return view('taskops::chat.index', compact('threads', 'participants', 'lastMessages', 'lastMessageRows', 'q'));
    }

    public function create()
    {
        $this->require('taskops-chat-thread-create');
        $users = User::query()->orderBy('name')->limit(800)->get();
        return view('taskops::chat.create', compact('users'));
    }

    public function store(Request $request)
    {
        $this->require('taskops-chat-thread-create');

        $data = $request->validate([
            'type' => 'required|in:dm,group',
            'title' => 'nullable|string|max:255',
            'participant_ids' => 'required|array|min:1',
            'participant_ids.*' => 'integer|exists:users,id',
        ]);

        $me = Auth::id();
        $participantIds = collect($data['participant_ids'])->map(fn ($v) => (int) $v)->unique()->values();
        $participantIds = $participantIds->push($me)->unique()->values();

        if ($data['type'] === 'dm') {
            // Ensure exactly 2 users: me + one other.
            $participantIds = $participantIds->reject(fn ($id) => $id === (int) $me)->take(1)->push((int) $me)->unique()->values();
        }

        $thread = null;

        DB::transaction(function () use (&$thread, $data, $participantIds, $me) {
            $thread = ChatThread::create([
                'type' => $data['type'],
                'title' => $data['type'] === 'group' ? ($data['title'] ?: null) : null,
                'created_by_user_id' => $me,
                'last_message_at' => null,
            ]);

            foreach ($participantIds as $uid) {
                ChatParticipant::create([
                    'thread_id' => $thread->id,
                    'user_id' => (int) $uid,
                    'role' => ((int) $uid === (int) $me) ? 'admin' : 'member',
                ]);
            }
        });

        return redirect()->route('taskops.chat.show', $thread);
    }

    public function show(ChatThread $thread)
    {
        $this->require('taskops-chat-use');
        $this->requireThreadAccess($thread);

        $thread->load(['participants.user']);

        $canManageGroup = false;
        $manageUsers = collect();
        if ($thread->type === 'group') {
            $canManageGroup = $this->can('taskops-chat-admin')
                || ChatParticipant::query()
                    ->where('thread_id', $thread->id)
                    ->where('user_id', Auth::id())
                    ->where('role', 'admin')
                    ->exists();

            if ($canManageGroup) {
                $manageUsers = User::query()->orderBy('name')->limit(800)->get();
            }
        }

        $messages = ChatMessage::query()
            ->where('thread_id', $thread->id)
            ->with(['user', 'attachments'])
            ->orderBy('id')
            ->paginate(50);

        // mark read
        $me = Auth::id();
        $last = $messages->last();
        if ($me && $last) {
            ChatParticipant::query()
                ->where('thread_id', $thread->id)
                ->where('user_id', $me)
                ->update([
                    'last_read_message_id' => $last->id,
                    'last_read_at' => now(),
                ]);
        }

        return view('taskops::chat.show', compact('thread', 'messages', 'canManageGroup', 'manageUsers'));
    }

    public function stream(Request $request, ChatThread $thread): StreamedResponse
    {
        $this->require('taskops-chat-use');
        $this->requireThreadAccess($thread);

        $lastId = (int) $request->query('last_id', 0);

        @ini_set('zlib.output_compression', '0');
        @ini_set('output_buffering', '0');

        return response()->stream(function () use ($thread, $request, $lastId) {
            $started = microtime(true);
            $cursor = $lastId;

            $send = function (string $event, array $data, ?string $id = null): void {
                if ($id !== null) {
                    echo "id: {$id}\n";
                }
                echo "event: {$event}\n";
                echo 'data: '.json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n\n";
                @ob_flush();
                @flush();
            };

            // initial ping so EventSource opens cleanly
            $send('ping', ['ok' => true], null);

            while (microtime(true) - $started < 25) {
                if (connection_aborted()) {
                    break;
                }

                $rows = ChatMessage::query()
                    ->where('thread_id', $thread->id)
                    ->where('id', '>', $cursor)
                    ->with(['user', 'attachments'])
                    ->orderBy('id')
                    ->limit(50)
                    ->get();

                foreach ($rows as $m) {
                    $cursor = (int) $m->id;
                    $send('TaskOps.ChatMessageCreated', [
                        'message' => [
                            'id' => $m->id,
                            'thread_id' => $m->thread_id,
                            'user_id' => $m->user_id,
                            'user_name' => $m->user?->name,
                            'body' => $m->body,
                            'created_at' => optional($m->created_at)->toISOString(),
                            'attachments' => $m->attachments->map(fn ($a) => [
                                'id' => $a->id,
                                'original_name' => $a->original_name,
                                'mime_type' => $a->mime_type,
                                'size_bytes' => $a->size_bytes,
                                'is_voice' => (bool) $a->is_voice,
                            ])->values()->all(),
                        ],
                    ], (string) $cursor);
                }

                // keep-alive every ~5 seconds
                if (((int) (microtime(true) - $started)) % 5 === 0) {
                    $send('ping', ['t' => time()], null);
                }

                usleep(900000); // ~0.9s
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function updateGroup(Request $request, ChatThread $thread)
    {
        $this->require('taskops-chat-use');
        $this->requireThreadAccess($thread);
        $this->requireThreadAdmin($thread);

        abort_unless($thread->type === 'group', 404);

        $data = $request->validate([
            'title' => 'nullable|string|max:255',
        ]);

        $title = trim((string) ($data['title'] ?? ''));
        $thread->update([
            'title' => $title !== '' ? $title : null,
        ]);

        return back()->with('success', 'Group updated.');
    }

    public function addParticipants(Request $request, ChatThread $thread)
    {
        $this->require('taskops-chat-use');
        $this->requireThreadAccess($thread);
        $this->requireThreadAdmin($thread);

        abort_unless($thread->type === 'group', 404);

        $data = $request->validate([
            'participant_ids' => 'required|array|min:1',
            'participant_ids.*' => 'integer|exists:users,id',
        ]);

        $ids = collect($data['participant_ids'])->map(fn ($v) => (int) $v)->unique()->values();
        $existing = ChatParticipant::query()
            ->where('thread_id', $thread->id)
            ->whereIn('user_id', $ids->all())
            ->pluck('user_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $toAdd = $ids->reject(fn ($id) => in_array((int) $id, $existing, true))->values();

        DB::transaction(function () use ($thread, $toAdd) {
            foreach ($toAdd as $uid) {
                ChatParticipant::create([
                    'thread_id' => $thread->id,
                    'user_id' => (int) $uid,
                    'role' => 'member',
                ]);
            }
        });

        return back()->with('success', 'Participants added.');
    }

    public function removeParticipant(ChatThread $thread, User $user)
    {
        $this->require('taskops-chat-use');
        $this->requireThreadAccess($thread);
        $this->requireThreadAdmin($thread);

        abort_unless($thread->type === 'group', 404);

        $participant = ChatParticipant::query()
            ->where('thread_id', $thread->id)
            ->where('user_id', $user->id)
            ->first();

        abort_unless($participant, 404);

        if ($participant->role === 'admin') {
            $adminCount = (int) ChatParticipant::query()
                ->where('thread_id', $thread->id)
                ->where('role', 'admin')
                ->count();
            abort_unless($adminCount > 1, 422);
        }

        $participant->delete();

        return back()->with('success', 'Participant removed.');
    }

    public function send(Request $request, ChatThread $thread)
    {
        $this->require('taskops-chat-use');
        $this->requireThreadAccess($thread);

        $data = $request->validate([
            'body' => 'nullable|string|max:10000',
            'attachments.*' => 'file|max:20480',
            'voice_recordings.*' => 'file|max:20480',
        ]);

        $me = Auth::id();
        abort_unless($me, 403);

        $hasFiles = (bool) $request->file('attachments') || (bool) $request->file('voice_recordings');
        abort_unless(($data['body'] ?? null) || $hasFiles, 422);

        $msg = null;

        DB::transaction(function () use (&$msg, $request, $thread, $me, $data) {
            $msg = ChatMessage::create([
                'thread_id' => $thread->id,
                'user_id' => $me,
                'body' => $data['body'] ?: null,
            ]);

            $disk = 'taskops';
            $storeFile = function ($file, bool $isVoice) use ($msg, $disk) {
                if (! $file || ! $file->isValid()) return;
                $path = $file->store('chat/'.$msg->thread_id.'/'.$msg->id, $disk);
                ChatAttachment::create([
                    'message_id' => $msg->id,
                    'disk' => $disk,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName() ?: 'file',
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'is_voice' => $isVoice,
                ]);
            };

            foreach ($request->file('attachments', []) ?: [] as $file) {
                $storeFile($file, false);
            }
            foreach ($request->file('voice_recordings', []) ?: [] as $file) {
                $storeFile($file, true);
            }

            $thread->update(['last_message_at' => now()]);

            // update sender read marker
            ChatParticipant::query()
                ->where('thread_id', $thread->id)
                ->where('user_id', $me)
                ->update([
                    'last_read_message_id' => $msg->id,
                    'last_read_at' => now(),
                ]);
        });

        // notify other participants
        $preview = $msg->body ? mb_strimwidth($msg->body, 0, 140, '…') : null;
        $participantIds = ChatParticipant::query()->where('thread_id', $thread->id)->pluck('user_id')->all();
        $otherIds = array_values(array_filter($participantIds, fn ($id) => (int) $id !== (int) $me));

        if (! empty($otherIds)) {
            User::query()->whereIn('id', $otherIds)->get()
                ->each(fn ($u) => $u->notify(new NewChatMessageNotification($thread->id, Auth::user()->name, $preview)));
        }

        try {
            event(new ChatMessageCreated($msg));
        } catch (\Throwable $e) {
            // If broadcasting is misconfigured / websocket server down, do not break chat send.
            Log::warning('TaskOps chat broadcast failed', [
                'thread_id' => $thread->id,
                'message_id' => $msg?->id,
                'error' => $e->getMessage(),
            ]);
        }

        return back()->with('success', 'Message sent.');
    }

    public function downloadAttachment(ChatThread $thread, ChatMessage $message, ChatAttachment $attachment)
    {
        $this->require('taskops-chat-use');
        $this->requireThreadAccess($thread);

        abort_unless((int) $message->thread_id === (int) $thread->id, 404);
        abort_unless((int) $attachment->message_id === (int) $message->id, 404);

        $disk = $attachment->disk ?: 'taskops';
        abort_unless(Storage::disk($disk)->exists($attachment->path), 404);

        return Storage::disk($disk)->download($attachment->path, $attachment->original_name);
    }
}

