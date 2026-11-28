<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use App\Models\TrademarkTicketHistory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TradeMarks\Entities\TrademarkTicketFile;
use Modules\TradeMarks\Support\TrademarkAccess;

class TrademarkTicketFileAccessService
{
    public function visibleFiles(TradeMarkTicket $ticket, object $user, int $userId): Collection
    {
        return TrademarkTicketFile::query()
            ->where('trademark_id', $ticket->id)
            ->orderByDesc('created_at')
            ->get()
            ->filter(fn ($file) => $this->canAccess($file, $user, $userId))
            ->values();
    }

    public function storeFile(
        TradeMarkTicket $ticket,
        UploadedFile $uploaded,
        array $validated,
        int $userId
    ): TrademarkTicketFile {
        $originalName = $uploaded->getClientOriginalName();
        $safeOriginal = trim(str_replace(["\0", "\r", "\n"], '', $originalName));
        $storedName = uniqid('tmf_', true) . '.' . $uploaded->getClientOriginalExtension();
        $storedPath = $uploaded->storeAs(
            'trademarks/tickets/' . $ticket->id,
            $storedName,
            ['disk' => 'local']
        );

        $file = TrademarkTicketFile::create([
            'trademark_id' => $ticket->id,
            'original_name' => $safeOriginal !== '' ? $safeOriginal : $storedName,
            'stored_path' => $storedPath,
            'mime_type' => $uploaded->getClientMimeType(),
            'size_bytes' => $uploaded->getSize(),
            'uploaded_by' => $userId,
            'visibility' => $validated['visibility'],
            'allowed_role_ids' => $validated['visibility'] === 'roles'
                ? array_values(array_map('intval', $validated['allowed_role_ids'] ?? []))
                : null,
            'allowed_user_ids' => $validated['visibility'] === 'users'
                ? array_values(array_map('intval', $validated['allowed_user_ids'] ?? []))
                : null,
        ]);

        TrademarkTicketHistory::create([
            'type' => 'attachment Upload',
            'comment' => $validated['note'] ?? ('Uploaded file: ' . $file->original_name),
            'status' => 'Uploaded successfully',
            'file_path' => null,
            'related_TKT' => $ticket->id,
            'added_by' => $userId,
            'created_at' => now(),
        ]);

        Log::info('Trademark ticket file uploaded', [
            'ticket_id' => $ticket->id,
            'file_id' => $file->id,
            'user_id' => $userId,
        ]);

        return $file;
    }

    public function findFile(int $ticketId, int $fileId): TrademarkTicketFile
    {
        return TrademarkTicketFile::query()
            ->where('trademark_id', $ticketId)
            ->where('id', $fileId)
            ->firstOrFail();
    }

    public function deleteFile(TradeMarkTicket $ticket, TrademarkTicketFile $file, int $userId): void
    {
        try {
            if (Storage::disk('local')->exists($file->stored_path)) {
                Storage::disk('local')->delete($file->stored_path);
            }
        } catch (\Throwable $exception) {
            Log::warning('Failed deleting trademark file from disk', [
                'ticket_id' => $ticket->id,
                'file_id' => $file->id,
                'error' => $exception->getMessage(),
            ]);
        }

        $file->delete();

        TrademarkTicketHistory::create([
            'type' => 'attachment Delete',
            'comment' => 'Deleted file: ' . $file->original_name,
            'status' => 'Deleted successfully',
            'file_path' => null,
            'related_TKT' => $ticket->id,
            'added_by' => $userId,
            'created_at' => now(),
        ]);

        Log::info('Trademark ticket file deleted', [
            'ticket_id' => $ticket->id,
            'file_id' => $file->id,
            'user_id' => $userId,
        ]);
    }

    public function canAccess(object $file, object $user, int $userId): bool
    {
        $isManager = $this->isManager($user);
        if ($isManager && (bool) config('trademarks.files.manager_bypass_acl', false)) {
            return true;
        }

        $visibility = (string) ($file->visibility ?? 'ticket');

        if ($visibility === 'private') {
            return (int) $file->uploaded_by === $userId;
        }

        if ($visibility === 'users') {
            $allowedUserIds = array_map('intval', (array) ($file->allowed_user_ids ?? []));

            return in_array($userId, $allowedUserIds, true);
        }

        if ($visibility === 'roles') {
            $allowedRoleIds = array_map('intval', (array) ($file->allowed_role_ids ?? []));
            if ($allowedRoleIds === []) {
                return false;
            }

            foreach ($this->getUserRoleIds($user) as $roleId) {
                if (in_array($roleId, $allowedRoleIds, true)) {
                    return true;
                }
            }

            return false;
        }

        return true;
    }

    /**
     * The secure ticket library depends on a migration that may not be applied yet.
     */
    public function isEnabled(): bool
    {
        return Schema::hasTable('trademark_ticket_files');
    }

    public function isManager(object $user): bool
    {
        return TrademarkAccess::isManager($user);
    }

    public function getUserRoleIds(object $user): array
    {
        $ids = [];

        try {
            if (method_exists($user, 'roles')) {
                $ids = $user->roles()->pluck('id')->all();
            }
        } catch (\Throwable) {
            // Legacy users.role_id remains the fallback when the role relation is unavailable.
        }

        if (!empty($user->role_id)) {
            $ids[] = (int) $user->role_id;
        }

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }
}
