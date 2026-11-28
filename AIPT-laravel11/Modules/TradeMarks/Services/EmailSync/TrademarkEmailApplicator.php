<?php

namespace Modules\TradeMarks\Services\EmailSync;

use App\Models\TradeMarkTicket;
use App\Models\TrademarkTicketHistory;
use App\Services\TrademarkChangeLogger;
use Illuminate\Support\Facades\DB;
use Modules\TradeMarks\Entities\TrademarkSyncedEmail;
use Modules\TradeMarks\Services\TrademarkStatusDeadlineService;

class TrademarkEmailApplicator
{
    /**
     * Apply suggestions to all matched trademarks in the email.
     *
     * @return array{success: bool, message: string, updated_count: int}
     */
    public function applyAll(TrademarkSyncedEmail $email, ?int $userId = null, bool $auto = false): array
    {
        $matches = (array) ($email->extracted_matches ?? []);
        $ticketIds = [];

        foreach ($matches as $match) {
            $id = (int) ($match['trademark_id'] ?? 0);
            if ($id > 0) {
                $ticketIds[$id] = $id;
            }
        }

        if (empty($ticketIds) && $email->trademark_id) {
            $ticketIds[(int) $email->trademark_id] = (int) $email->trademark_id;
        }

        if (empty($ticketIds)) {
            return ['success' => false, 'message' => 'No trademark linked to this email.', 'updated_count' => 0];
        }

        $newMethodeId = $email->suggested_methode_id;
        $newProcedureId = $email->suggested_procedure_id;

        if (!$newMethodeId && !$newProcedureId) {
            return ['success' => false, 'message' => 'No status or procedure suggestion to apply.', 'updated_count' => 0];
        }

        $updated = 0;
        $reason = 'Updated from synced email'
            . ($email->subject ? ': ' . mb_substr((string) $email->subject, 0, 120) : '');

        DB::transaction(function () use ($ticketIds, $newMethodeId, $newProcedureId, $email, $userId, $auto, $reason, &$updated) {
            foreach ($ticketIds as $ticketId) {
                if ($this->applyChangesToTicket((int) $ticketId, $newMethodeId, $newProcedureId, $email, $userId, $reason)) {
                    $updated++;
                }
            }

            $email->update([
                'processing_status' => $updated > 0 ? 'updated' : 'matched',
                'applied_methode_id' => $newMethodeId ?: $email->applied_methode_id,
                'applied_procedure_id' => $newProcedureId ?: $email->applied_procedure_id,
                'processing_notes' => $updated > 0
                    ? "Updated {$updated} trademark(s) from email."
                    : 'No changes required for matched trademarks.',
                'processed_by' => $userId,
                'processed_at' => now(),
                'auto_applied' => $auto,
            ]);
        });

        return [
            'success' => $updated > 0,
            'message' => $updated > 0
                ? "Updated {$updated} trademark(s) successfully."
                : 'Trademarks already up to date.',
            'updated_count' => $updated,
        ];
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function apply(TrademarkSyncedEmail $email, ?int $userId = null, bool $auto = false): array
    {
        $result = $this->applyAll($email, $userId, $auto);

        return [
            'success' => $result['success'],
            'message' => $result['message'],
        ];
    }

    protected function applyChangesToTicket(
        int $ticketId,
        ?int $newMethodeId,
        ?int $newProcedureId,
        TrademarkSyncedEmail $email,
        ?int $userId,
        string $reason
    ): bool {
        $ticket = TradeMarkTicket::whereNull('deleted_at')->find($ticketId);
        if (!$ticket) {
            return false;
        }

        $oldMethodeId = $ticket->methode_id;
        $oldProcedureId = $ticket->procedure_id;
        $changes = [];

        if ($newMethodeId && (int) $newMethodeId !== (int) $oldMethodeId) {
            $changes['methode_id'] = (int) $newMethodeId;
        }
        if ($newProcedureId && (int) $newProcedureId !== (int) $oldProcedureId) {
            $changes['procedure_id'] = (int) $newProcedureId;
        }

        if (empty($changes)) {
            return false;
        }

        DB::table('trade_mark_tickets')
            ->where('id', $ticket->id)
            ->update(array_merge($changes, ['updated_at' => now()]));

        if (isset($changes['methode_id'])) {
            TrademarkChangeLogger::logStatusChange(
                (int) $ticket->id,
                $oldMethodeId,
                $changes['methode_id'],
                $reason,
                $email->received_at
            );

            $this->recordStatusDeadline(
                $ticket,
                (int) $changes['methode_id'],
                $email,
                $userId,
                $oldMethodeId ? (int) $oldMethodeId : null
            );
        }

        if (isset($changes['procedure_id'])) {
            TrademarkChangeLogger::logProcedureChange(
                (int) $ticket->id,
                $oldProcedureId,
                $changes['procedure_id'],
                $reason,
                $email->received_at
            );
        }

        TrademarkTicketHistory::create([
            'type' => 'email sync',
            'comment' => $reason,
            'status' => 'updated from email',
            'related_TKT' => $ticket->id,
            'added_by' => $userId ?: 1,
            'created_at' => now(),
        ]);

        return true;
    }

    /**
     * Record a deadline/notification entry for an email-applied status.
     * This makes the status visible in the ticket's Deadline
     * Notifications timeline and populates the Actions Timeline "Due/Deadline" column.
     */
    protected function recordStatusDeadline(
        TradeMarkTicket $ticket,
        int $methodeId,
        TrademarkSyncedEmail $email,
        ?int $userId,
        ?int $previousMethodeId
    ): void {
        if (!config('trademarks.email_sync.create_status_deadlines', true)) {
            return;
        }

        // Use the email date as the real action date (fallback to now).
        try {
            $base = $email->received_at
                ? \Carbon\Carbon::parse($email->received_at)->startOfDay()
                : now()->startOfDay();
        } catch (\Throwable) {
            $base = now()->startOfDay();
        }

        app(TrademarkStatusDeadlineService::class)->record(
            $ticket,
            $methodeId,
            $base,
            $userId,
            $previousMethodeId
        );
    }
}
