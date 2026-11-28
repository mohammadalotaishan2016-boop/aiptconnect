<?php

namespace Modules\Secretary\Http\Controllers;

use App\Models\User;
use App\Notifications\SecretaryTicketCommentNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Modules\Secretary\Entities\SecretaryTicket;
use Modules\Secretary\Entities\SecretaryTicketComment;
use Modules\Secretary\Http\Requests\StoreSecretaryTicketCommentRequest;

class SecretaryTicketCommentController extends Controller
{
    public function __construct()
    {
        // Allow commenting if user can create comments OR edit the ticket (avoids 403 when ticket-edit was granted without comment-create)
        $this->middleware('permission:secretary-comment-create|secretary-ticket-edit', ['only' => ['store']]);
        $this->middleware('permission:secretary-comment-edit|secretary-ticket-edit', ['only' => ['update']]);
        $this->middleware('permission:secretary-comment-delete|secretary-ticket-delete', ['only' => ['destroy']]);
        $this->middleware('permission:secretary-ticket-list', ['only' => ['downloadAttachment']]);
    }

    private function authorizeTicketDepartmentAccess(SecretaryTicket $ticket): void
    {
        $user = auth()->user();
        if (! $ticket->isVisibleToUser($user)) {
            abort(403);
        }
    }

    /**
     * Stream a comment attachment from storage (same as ticket attachments: no symlink / APP_URL required).
     */
    public function downloadAttachment(SecretaryTicket $ticket, SecretaryTicketComment $comment, int $index)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        if ((int) $comment->ticket_id !== (int) $ticket->id) {
            abort(404);
        }

        $attachments = $comment->attachments ?? [];
        if (! array_key_exists($index, $attachments)) {
            abort(404);
        }

        $meta = $attachments[$index];
        $path = $meta['path'] ?? null;
        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404, __('Attachment file is missing on the server.'));
        }

        return Storage::disk('public')->response(
            $path,
            $meta['original_name'] ?? 'attachment',
            array_filter([
                'Content-Type' => $meta['mime_type'] ?? null,
            ])
        );
    }
    /**
     * Store a newly created comment.
     */
    public function store(StoreSecretaryTicketCommentRequest $request, SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        try {
            $originalStatus = (string) $ticket->status;
            $bodies = $request->commentBodies();
            $created = [];

            foreach ($bodies as $body) {
                $created[] = $ticket->comments()->create([
                    'comment' => $body,
                    'type' => $request->type ?? 'comment',
                    'is_internal' => $request->boolean('is_internal'),
                    'is_visible_to_client' => $request->boolean('is_visible_to_client', true),
                    'created_by' => auth()->id(),
                    'attachments' => $request->input('attachments'),
                ]);
            }

            $previousLastUpdatedBy = $ticket->last_updated_by;
            $ticket->update(['last_updated_by' => auth()->id()]);
            // If ticket is resolved and someone adds a comment, reopen it to in_progress.
            // This matches the typical workflow: new update means more work is needed.
            if ($originalStatus === 'resolved' && count($created) > 0) {
                $ticket->refresh();
                if ($ticket->status === 'resolved') {
                    $ticket->update([
                        'status' => 'in_progress',
                        'resolved_at' => null,
                        'last_updated_by' => auth()->id(),
                    ]);

                    $ticket->activities()->create([
                        'action' => 'status_changed',
                        'description' => 'Status changed from resolved to in_progress (comment added)',
                        'old_values' => ['status' => 'resolved'],
                        'new_values' => ['status' => 'in_progress'],
                        'performed_by' => auth()->id(),
                    ]);
                }
            }

            $this->notifyStakeholdersNewComments($ticket->fresh(), count($created), $previousLastUpdatedBy);

            $message = count($created) === 1
                ? __('Comment added successfully.')
                : __(':count comments added successfully.', ['count' => count($created)]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'comments' => collect($created)->map(fn ($c) => $c->load('author')),
                ]);
            }

            return redirect()
                ->route('secretary.tickets.show', $ticket)
                ->with('success', $message);
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error adding comment: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()
                ->back()
                ->with('error', __('Error adding comment: :msg', ['msg' => $e->getMessage()]))
                ->withInput();
        }
    }

    /**
     * Notify stakeholders (in-app): same idea as resolved tickets — creator, assignee, previous
     * last updater (before this comment), prior commenters; always notify the comment author (like resolver always gets a row).
     */
    protected function notifyStakeholdersNewComments(SecretaryTicket $ticket, int $commentCount, $previousLastUpdatedBy = null): void
    {
        $author = auth()->user();
        if (! $author || $commentCount < 1) {
            return;
        }

        $ticket->refresh();
        $authorId = (int) $author->id;
        $recipientIds = collect();

        if ($ticket->created_by && (int) $ticket->created_by !== $authorId) {
            $recipientIds->push((int) $ticket->created_by);
        }
        if ($ticket->assigned_to && (int) $ticket->assigned_to !== $authorId) {
            $recipientIds->push((int) $ticket->assigned_to);
        }
        if ($previousLastUpdatedBy && (int) $previousLastUpdatedBy !== $authorId) {
            $recipientIds->push((int) $previousLastUpdatedBy);
        }

        $priorCommentAuthors = $ticket->comments()
            ->where('created_by', '!=', $authorId)
            ->distinct()
            ->pluck('created_by')
            ->filter();
        foreach ($priorCommentAuthors as $uid) {
            $recipientIds->push((int) $uid);
        }

        $recipientIds = $recipientIds->unique()->values();

        if ($recipientIds->isEmpty() && $ticket->department_id) {
            User::query()
                ->where('department_id', $ticket->department_id)
                ->where('id', '!=', $authorId)
                ->limit(15)
                ->pluck('id')
                ->each(function ($id) use (&$recipientIds) {
                    $recipientIds->push((int) $id);
                });
            $recipientIds = $recipientIds->unique()->values();
        }

        $author->notify(new SecretaryTicketCommentNotification($ticket, $commentCount, $author, 'author'));

        $stakeholderNotification = new SecretaryTicketCommentNotification($ticket, $commentCount, $author, 'stakeholder');

        foreach ($recipientIds->all() as $userId) {
            $user = User::query()->find($userId);
            if ($user) {
                $user->notify($stakeholderNotification);
            }
        }
    }

    /**
     * Update the specified comment.
     */
    public function update(Request $request, SecretaryTicketComment $comment)
    {
        $this->authorizeTicketDepartmentAccess($comment->ticket()->firstOrFail());
        $request->validate([
            'comment' => 'required|string|max:5000',
            'is_internal' => 'boolean',
            'is_visible_to_client' => 'boolean'
        ]);

        try {
            $comment->update([
                'comment' => $request->comment,
                'is_internal' => $request->boolean('is_internal'),
                'is_visible_to_client' => $request->boolean('is_visible_to_client', true)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Comment updated successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating comment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified comment.
     */
    public function destroy(SecretaryTicketComment $comment)
    {
        $this->authorizeTicketDepartmentAccess($comment->ticket()->firstOrFail());
        try {
            $comment->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Comment deleted successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting comment: ' . $e->getMessage()
            ], 500);
        }
    }
}

