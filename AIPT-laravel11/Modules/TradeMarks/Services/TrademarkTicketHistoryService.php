<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use App\Models\TrademarkTicketHistory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Ticket history entries: comments, legacy attachments and notification dismissals.
 */
class TrademarkTicketHistoryService
{
    /**
     * Store the attachment in local storage (NOT public/) and record it on the ticket history.
     */
    public function addAttachment(TradeMarkTicket $ticket, UploadedFile $file, string $comment, int $userId): TrademarkTicketHistory
    {
        $fileName = uniqid('tmh_', true) . '_' . $ticket->id . '_' . $userId . '.' . $file->extension();
        $storedPath = $file->storeAs('trademarks/history/' . $ticket->id, $fileName, ['disk' => 'local']);

        return TrademarkTicketHistory::create([
            'type' => 'attachment Upload',
            'comment' => $comment,
            'status' => 'Uploaded successfully',
            // file_path stores the storage path for secure downloads
            'file_path' => $storedPath,
            'related_TKT' => $ticket->id,
            'added_by' => $userId,
            'created_at' => now(),
        ]);
    }

    public function addComment(int $ticketId, string $comment, int $userId): TrademarkTicketHistory
    {
        return TrademarkTicketHistory::create([
            'type' => 'commment',
            'comment' => $comment,
            'status' => 'Uploaded successfully',
            'file_path' => null,
            'related_TKT' => $ticketId,
            'added_by' => $userId,
            'created_at' => now(),
        ]);
    }

    public function findTicketEntry(int $ticketId, int $historyId): TrademarkTicketHistory
    {
        return TrademarkTicketHistory::query()
            ->where('related_TKT', $ticketId)
            ->where('id', $historyId)
            ->firstOrFail();
    }

    /**
     * Hide a breached-deadline notification and record who dismissed it.
     */
    public function dismissBreachedNotification(int $messageId, int $userId): void
    {
        $message = DB::table('messages')->where('id', $messageId)->first();

        DB::table('messages')
            ->where('id', $messageId)
            ->update(['department_id' => 5]);

        TrademarkTicketHistory::create([
            'type' => 'status update',
            'comment' => 'deleted a notification from Breached Tickets about :' . $message->message,
            'status' => 'created successfully',
            'related_TKT' => $message->title,
            'added_by' => $userId,
            'created_at' => now(),
        ]);
    }
}
