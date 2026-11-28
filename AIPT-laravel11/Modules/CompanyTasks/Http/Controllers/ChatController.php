<?php

namespace Modules\CompanyTasks\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\CompanyTasks\Entities\ChatAttachment;
use Modules\CompanyTasks\Entities\ChatMessage;
use Modules\CompanyTasks\Entities\ChatParticipant;
use Modules\CompanyTasks\Entities\ChatThread;
use Modules\CompanyTasks\Events\ChatMessageCreated;
use Modules\CompanyTasks\Notifications\NewChatMessageNotification;
use Modules\CompanyTasks\Services\AuditLogger;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChatController extends Controller
{
    public function index(): Renderable
    {
        $threads = ChatThread::query()
            ->with(['ticket', 'participants.user'])
            ->whereIn('id', function ($q) {
                $q->select('thread_id')
                    ->from('ct_chat_participants')
                    ->where('user_id', auth()->id());
            })
            ->orderByDesc('updated_at')
            ->paginate(20);

        return view('companytasks::chat.index', [
            'threads' => $threads,
        ]);
    }

    public function show(ChatThread $thread): Renderable
    {
        $this->authorizeThreadAccess($thread);

        $thread->load([
            'ticket',
            'participants.user',
            'messages.user',
            'messages.attachments',
        ]);

        return view('companytasks::chat.show', [
            'thread' => $thread,
        ]);
    }

    public function send(Request $request, ChatThread $thread, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeThreadAccess($thread);

        $data = $request->validate([
            'type' => ['nullable', 'in:text,voice'],
            'body' => ['nullable', 'string', 'max:8000'],
            'attachments' => ['array'],
            'attachments.*' => ['file', 'max:20480'],
            'voice' => ['nullable', 'file', 'max:20480'],
        ]);

        $type = $data['type'] ?? 'text';
        if ($type === 'text' && empty($data['body']) && empty($data['attachments'])) {
            return back()->withErrors(['body' => 'Message cannot be empty.']);
        }

        $message = DB::transaction(function () use ($thread, $data, $type, $audit) {
            $message = ChatMessage::create([
                'thread_id' => $thread->id,
                'user_id' => auth()->id(),
                'type' => $type,
                'body' => $type === 'voice' ? null : ($data['body'] ?? null),
            ]);

            $stored = [];

            foreach (($data['attachments'] ?? []) as $file) {
                $stored[] = $this->storeAttachment($message, $file, 'file');
            }

            if (!empty($data['voice'])) {
                $stored[] = $this->storeAttachment($message, $data['voice'], 'voice');
                $message->update(['type' => 'voice']);
            }

            if ($thread->ticket_id) {
                $audit->ticket($thread->ticket, 'message_posted', null, [
                    'thread_id' => $thread->id,
                    'message_id' => $message->id,
                    'attachments' => array_map(fn ($a) => ['id' => $a->id, 'kind' => $a->kind], $stored),
                ]);
            } else {
                $audit->system('message_posted', ChatThread::class, $thread->id, null, ['message_id' => $message->id]);
            }

            return $message->load('attachments');
        });

        // Notify other participants
        $participantUserIds = ChatParticipant::query()
            ->where('thread_id', $thread->id)
            ->where('user_id', '<>', auth()->id())
            ->pluck('user_id')
            ->map(fn ($x) => (int) $x)
            ->all();

        if (!empty($participantUserIds)) {
            $users = User::query()->whereIn('id', $participantUserIds)->get();
            foreach ($users as $u) {
                $u->notify(new NewChatMessageNotification($message));
            }
        }

        try {
            event(new ChatMessageCreated($message));
        } catch (\Throwable $e) {
            Log::warning('CompanyTasks broadcast failed (ChatMessageCreated)', [
                'thread_id' => $thread->id,
                'message_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()
            ->route('companytasks.chat.show', $thread)
            ->with('success', 'Message sent.');
    }

    public function downloadAttachment(ChatThread $thread, ChatMessage $message, ChatAttachment $attachment): BinaryFileResponse
    {
        $this->authorizeThreadAccess($thread);

        if ((int) $message->thread_id !== (int) $thread->id || (int) $attachment->message_id !== (int) $message->id) {
            abort(404);
        }

        $disk = $attachment->disk ?: 'public';
        if (!Storage::disk($disk)->exists($attachment->path)) {
            abort(404);
        }

        $localPath = Storage::disk($disk)->path($attachment->path);

        return response()->download($localPath, $attachment->filename);
    }

    private function authorizeThreadAccess(ChatThread $thread): void
    {
        $exists = ChatParticipant::query()
            ->where('thread_id', $thread->id)
            ->where('user_id', auth()->id())
            ->exists();

        if (!$exists) {
            abort(403);
        }
    }

    private function storeAttachment(ChatMessage $message, $file, string $kind): ChatAttachment
    {
        $disk = 'public';
        $dir = 'companytasks/chat/' . $message->thread_id . '/' . $message->id;
        $path = $file->store($dir, $disk);

        $mime = method_exists($file, 'getClientMimeType') ? $file->getClientMimeType() : null;
        $filename = method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : basename($path);

        return ChatAttachment::create([
            'message_id' => $message->id,
            'kind' => $kind,
            'disk' => $disk,
            'path' => $path,
            'filename' => $filename,
            'mime' => $mime,
            'size' => method_exists($file, 'getSize') ? $file->getSize() : null,
            'meta' => null,
        ]);
    }
}

