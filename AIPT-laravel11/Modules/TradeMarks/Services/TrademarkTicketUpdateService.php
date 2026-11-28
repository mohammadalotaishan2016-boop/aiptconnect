<?php

namespace Modules\TradeMarks\Services;

use App\Models\AccTransaction;
use App\Models\TradeMarkTicket;
use App\Models\TrademarkChangeLog;
use App\Models\TrademarkTicketHistory;
use App\Services\TrademarkActionTimelineService;
use App\Services\TrademarkChangeLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\TradeMarks\Exceptions\TrademarkUpdateException;
use Modules\TradeMarks\Support\TrademarkInput;

class TrademarkTicketUpdateService
{
    public function __construct(
        private TrademarkTicketDataService $ticketDataService,
        private TrademarkStatusDeadlineService $statusDeadlines
    ) {
    }

    /**
     * Validate and apply an edit-form submission.
     *
     * @return array{
     *     status_change_not_confirmed: bool,
     *     status_changed: bool,
     *     old_img_path: ?string,
     *     details_locked: bool
     * }
     *
     * @throws ModelNotFoundException when the ticket does not exist
     * @throws TrademarkUpdateException when the submission is rejected or its status deadline
     *                                   cannot be saved (nothing is saved)
     */
    public function update(
        int $ticketId,
        array $input,
        array $validatedStatusDates,
        int $userId,
        string $userName,
        ?string $ipAddress,
        ?string $userAgent
    ): array {
        $ticket = DB::table('trade_mark_tickets')->where('id', $ticketId)->first();
        if (!$ticket) {
            throw (new ModelNotFoundException())->setModel(TradeMarkTicket::class, [$ticketId]);
        }

        $detailsLocked = !empty($ticket->verified_at ?? null);

        // Capture OLD data before update for change logging
        $oldData = (array) $ticket;

        $updatePayload = $this->ticketDataService->prepareUpdateData($input, $oldData);
        $newData = $updatePayload['data'];
        $statusChangeNotConfirmed = $updatePayload['status_change_not_confirmed'];

        // A verified record keeps every stored detail. Status, its deadline, and Procedure still save.
        if ($detailsLocked) {
            $newData = $this->preserveVerifiedDetails($newData, $oldData);
            $validatedStatusDates = [];
        }

        $oldMethodeId = $oldData['methode_id'] ?? null;
        $newMethodeId = $newData['methode_id'] ?? null;

        // The deadline of the status the ticket is in now. On a status change, DONE completes it and
        // status_deadline_date is the new status's deadline, so the completed-date check is skipped.
        $statusChanged = $oldMethodeId != $newMethodeId;
        $statusDeadline = null;
        if ($oldMethodeId && !$statusChangeNotConfirmed) {
            $statusDeadline = $this->resolveStatusDeadline($ticketId, (int) $oldMethodeId, $input, !$statusChanged);
        }

        if ($oldMethodeId != $newMethodeId && empty($input['status_action_date'] ?? null)) {
            throw new TrademarkUpdateException('Please enter the action date for the Status change.');
        }
        // Procedure action date is OPTIONAL: allow procedure change without it.

        [$statusEffectiveAt, $procedureEffectiveAt] = $this->parseActionDates($input);

        // One transaction for the ticket, its change logs, deadlines, status dates and history, so a failure
        // part-way through (e.g. an unknown status_dates log id) leaves nothing half-saved.
        DB::transaction(fn () => $this->persist(
            $ticketId,
            $oldData,
            $newData,
            $validatedStatusDates,
            $input,
            $statusEffectiveAt,
            $procedureEffectiveAt,
            $statusDeadline,
            $statusChangeNotConfirmed,
            $userId,
            $userName,
            $ipAddress,
            $userAgent
        ));

        return [
            'status_change_not_confirmed' => $statusChangeNotConfirmed,
            'status_changed' => $statusChanged,
            'old_img_path' => $ticket->img_paths ?? null,
            'details_locked' => $detailsLocked,
        ];
    }

    /**
     * Keep a verified trademark's stored details. Status and procedure are the only columns that change.
     *
     * @param array<string, mixed> $newData
     * @param array<string, mixed> $oldData
     * @return array<string, mixed>
     */
    private function preserveVerifiedDetails(array $newData, array $oldData): array
    {
        foreach ($newData as $column => $value) {
            if ($column === 'methode_id' || $column === 'procedure_id') {
                continue;
            }
            if (array_key_exists($column, $oldData)) {
                $newData[$column] = $oldData[$column];
            }
        }

        return $newData;
    }

    /**
     * Find the active deadline for the ticket's current status and make sure
     * the submitted deadline fields are still applicable to it.
     */
    private function resolveStatusDeadline(int $ticketId, int $methodeId, array $input, bool $checkDeadlineDate): ?object
    {
        $hasDeadlineId = TrademarkInput::filled($input, 'status_deadline_id');
        $statusDeadline = $this->statusDeadlines->findForTicketStatus(
            $ticketId,
            $methodeId,
            $hasDeadlineId ? (int) $input['status_deadline_id'] : null
        );

        if (
            $statusDeadline &&
            (int) $statusDeadline->current_status !== 1 &&
            empty($statusDeadline->completed_at)
        ) {
            if ($hasDeadlineId) {
                throw new TrademarkUpdateException('This status deadline is no longer active. Refresh the page and try again.');
            }
            $statusDeadline = null;
        }

        if ($hasDeadlineId && !$statusDeadline) {
            throw new TrademarkUpdateException('The status deadline could not be found. Refresh the page and try again.');
        }

        if (
            $checkDeadlineDate &&
            $statusDeadline &&
            !empty($statusDeadline->completed_at) &&
            TrademarkInput::filled($input, 'status_deadline_date') &&
            $input['status_deadline_date'] !== $statusDeadline->date
        ) {
            throw new TrademarkUpdateException('A completed status deadline cannot be changed.');
        }

        return $statusDeadline;
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function parseActionDates(array $input): array
    {
        $statusActionDate = $input['status_action_date'] ?? null; // expected YYYY-MM-DD
        $procedureActionDate = $input['procedure_action_date'] ?? null; // expected YYYY-MM-DD

        try {
            return [
                !empty($statusActionDate) ? Carbon::parse($statusActionDate)->startOfDay() : null,
                !empty($procedureActionDate) ? Carbon::parse($procedureActionDate)->startOfDay() : null,
            ];
        } catch (\Exception $exception) {
            throw new TrademarkUpdateException('Invalid action date format. Please use YYYY-MM-DD.');
        }
    }

    private function persist(
        int $ticketId,
        array $oldData,
        array $newData,
        array $validatedStatusDates,
        array $input,
        ?Carbon $statusEffectiveAt,
        ?Carbon $procedureEffectiveAt,
        ?object $statusDeadline,
        bool $statusChangeNotConfirmed,
        int $userId,
        string $userName,
        ?string $ipAddress,
        ?string $userAgent
    ): void {
        $oldMethodeId = $oldData['methode_id'] ?? null;
        $oldProcedureId = $oldData['procedure_id'] ?? null;
        $newMethodeId = $newData['methode_id'] ?? null;
        $newProcedureId = $newData['procedure_id'] ?? null;

        // Status action dates edited on the form (same order as before: before the ticket update).
        if (!empty($validatedStatusDates)) {
            app(TrademarkActionTimelineService::class)->updateStatusDates($ticketId, $validatedStatusDates);
        }

        DB::table('trade_mark_tickets')->where('id', $ticketId)->update($newData);

        $oldCountryId = $oldData['country_id'] ?? null;
        $newCountryId = $newData['country_id'] ?? null;
        if ($newCountryId && (string) $oldCountryId !== (string) $newCountryId) {
            AccTransaction::syncCountryForTrademark($ticketId, (int) $newCountryId);
        }

        try {
            $completeNewData = array_merge($oldData, $newData);
            TrademarkChangeLogger::logChanges(
                $ticketId,
                $oldData,
                $completeNewData,
                'updated',
                'Trademark ticket updated via edit form'
            );

            if (isset($oldData['methode_id'], $newData['methode_id'])
                && $oldData['methode_id'] != $newData['methode_id']) {
                try {
                    TrademarkChangeLogger::logStatusChange(
                        $ticketId,
                        $oldData['methode_id'],
                        $newData['methode_id'],
                        'Status updated by user',
                        $statusEffectiveAt
                    );
                } catch (\Exception $exception) {
                    Log::warning('Failed to log status change (non-critical): ' . $exception->getMessage());
                }
            }

            if (isset($oldData['procedure_id'], $newData['procedure_id'])
                && $oldData['procedure_id'] != $newData['procedure_id']) {
                try {
                    TrademarkChangeLogger::logProcedureChange(
                        $ticketId,
                        $oldData['procedure_id'],
                        $newData['procedure_id'],
                        'Procedure updated by user',
                        $procedureEffectiveAt
                    );
                } catch (\Exception $exception) {
                    Log::warning('Failed to log procedure change (non-critical): ' . $exception->getMessage());
                }
            }
        } catch (\Illuminate\Database\QueryException $exception) {
            if (strpos($exception->getMessage(), 'Too many connections') !== false) {
                Log::error('Database connection pool exhausted during trademark change logging', [
                    'trademark_id' => $ticketId,
                    'error' => $exception->getMessage(),
                ]);
            } else {
                Log::error('Failed to log trademark changes: ' . $exception->getMessage());
            }
        } catch (\Exception $exception) {
            Log::error('Failed to log trademark changes: ' . $exception->getMessage());
        }

        // A deadline failure is rethrown, so the transaction in update() rolls the whole update back.
        try {
            $this->persistStatusDeadline(
                $ticketId,
                $oldData,
                $newMethodeId ? (int) $newMethodeId : null,
                $input,
                $statusEffectiveAt,
                $statusDeadline,
                $statusChangeNotConfirmed,
                $userId,
                $userName,
                $ipAddress,
                $userAgent
            );
        } catch (\Throwable $exception) {
            Log::error('Failed to save trademark status deadline', [
                'trademark_id' => $ticketId,
                'methode_id' => $newMethodeId,
                'error' => $exception->getMessage(),
            ]);
            throw new TrademarkUpdateException(
                'The status deadline could not be saved, so the trademark was not updated. Please try again.',
                0,
                $exception
            );
        }

        $oldTrademark = (object) $oldData;
        $hasChanges = false;
        $changeData = [
            'trademark_id' => $ticketId,
            'changed_by' => $userId,
            'change_reason' => ($input['change_reason'] ?? null) ?? 'Updated via edit form',
        ];

        // Compare against what was saved: an unconfirmed status change was reverted in $newData.
        if ($oldMethodeId != $newMethodeId) {
            $changeData['old_methode_id'] = $oldMethodeId;
            $changeData['new_methode_id'] = $newMethodeId;
            $hasChanges = true;
        }

        if ($oldProcedureId != $newProcedureId) {
            $changeData['old_procedure_id'] = $oldProcedureId;
            $changeData['new_procedure_id'] = $newProcedureId;
            $hasChanges = true;
        }

        if ($hasChanges) {
            TrademarkChangeLog::create($changeData);
        }

        TrademarkTicketHistory::create([
            'type' => 'status update',
            'comment' => 'updated the trademark',
            'status' => 'updateed successfully',
            'related_TKT' => $ticketId,
            'added_by' => $userId,
            'created_at' => now(),
        ]);
    }

    /**
     * Complete, move or create the status deadline for this submission.
     *
     * On a confirmed status change, DONE completes the previous status's deadline and a deadline is
     * recorded for the new status. Without a status change, the current deadline's date can be moved
     * and DONE completes it.
     */
    private function persistStatusDeadline(
        int $ticketId,
        array $oldData,
        ?int $newMethodeId,
        array $input,
        ?Carbon $statusEffectiveAt,
        ?object $statusDeadline,
        bool $statusChangeNotConfirmed,
        int $userId,
        string $userName,
        ?string $ipAddress,
        ?string $userAgent
    ): void {
        $oldMethodeId = $oldData['methode_id'] ?? null;
        if (!$newMethodeId || $statusChangeNotConfirmed) {
            return;
        }
        $isDone = ($input['status_deadline_done'] ?? null) === '1';

        if ($oldMethodeId != $newMethodeId) {
            if ($isDone && $statusDeadline && empty($statusDeadline->completed_at)) {
                $this->statusDeadlines->completeDeadline(
                    $ticketId,
                    $statusDeadline,
                    (string) $statusDeadline->date,
                    $userId,
                    $userName,
                    $ipAddress,
                    $userAgent
                );
            }

            $this->statusDeadlines->record(
                TradeMarkTicket::findOrFail($ticketId),
                $newMethodeId,
                $statusEffectiveAt ?: Carbon::today(),
                $userId,
                $oldMethodeId ? (int) $oldMethodeId : null,
                TrademarkInput::filled($input, 'status_deadline_date')
                    ? Carbon::parse($input['status_deadline_date'])->startOfDay()
                    : null
            );

            return;
        }

        if (!$statusDeadline && TrademarkInput::filled($input, 'status_deadline_date')) {
            $ticket = TradeMarkTicket::findOrFail($ticketId);
            $statusActionLog = TrademarkChangeLog::query()
                ->where('trademark_id', $ticketId)
                ->where('new_methode_id', $newMethodeId)
                ->where(function ($query) {
                    $query->whereNull('old_methode_id')
                        ->orWhereColumn('old_methode_id', '!=', 'new_methode_id');
                })
                ->orderByDesc('created_at')
                ->first(['effective_at', 'created_at']);
            $deadlineBaseDate = $statusActionLog?->effective_at
                ?? $statusActionLog?->created_at
                ?? $oldData['received_date']
                ?? Carbon::today();

            $this->statusDeadlines->record(
                $ticket,
                $newMethodeId,
                Carbon::parse($deadlineBaseDate)->startOfDay(),
                $userId
            );
            $statusDeadline = DB::table('deadline_dates_messages')
                ->where('related_TKT', $ticketId)
                ->where('methode_id', $newMethodeId)
                ->orderByDesc('id')
                ->first();
        }

        if ($statusDeadline && empty($statusDeadline->completed_at)) {
            if (TrademarkInput::filled($input, 'status_deadline_date')) {
                $deadlineDate = Carbon::parse($input['status_deadline_date'])->startOfDay();
                $this->statusDeadlines
                    ->updateDeadlineDate($ticketId, $statusDeadline, $deadlineDate);
            }

            if ($isDone) {
                $completionDate = TrademarkInput::get($input, 'status_deadline_date', $statusDeadline->date);
                $this->statusDeadlines->completeDeadline(
                    $ticketId,
                    $statusDeadline,
                    (string) $completionDate,
                    $userId,
                    $userName,
                    $ipAddress,
                    $userAgent
                );
            }
        }
    }
}
