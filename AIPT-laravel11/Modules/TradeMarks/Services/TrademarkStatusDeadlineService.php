<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\TrademarkChangeLog;
use Modules\TradeMarks\Exceptions\StatusDeadlineAlreadyCompletedException;

class TrademarkStatusDeadlineService
{
    public function findForTicketStatus(int $ticketId, int $methodeId, ?int $deadlineId = null): ?object
    {
        $query = DB::table('deadline_dates_messages')
            ->where('related_TKT', $ticketId)
            ->where('methode_id', $methodeId)
            ->orderByDesc('id');

        if ($deadlineId !== null) {
            $query->where('id', $deadlineId);
        }

        return $query->first();
    }

    public function updateDeadlineDate(int $ticketId, object $deadline, Carbon $deadlineDate): void
    {
        $actionDate = !empty($deadline->action_date)
            ? Carbon::parse($deadline->action_date)->startOfDay()
            : Carbon::parse($deadline->created_at)->startOfDay();
        $dateValues = $this->calculateDeadlineDates($actionDate, $deadlineDate);

        DB::table('deadline_dates_messages')
            ->where('id', $deadline->id)
            ->where('related_TKT', $ticketId)
            ->whereNull('completed_at')
            ->update([
                'date' => $dateValues['date'],
                'predate' => $dateValues['predate'],
                'updated_at' => now(),
            ]);
    }

    public function calculateDeadlineDates(Carbon $actionDate, Carbon $deadlineDate): array
    {
        $preDeadlineDate = $actionDate->copy()->startOfDay()->diffInDays($deadlineDate, false) >= 2
            ? $deadlineDate->copy()->startOfDay()->subDays(2)
            : $deadlineDate->copy()->startOfDay();

        return [
            'date' => $deadlineDate->format('Y-m-d'),
            'predate' => $preDeadlineDate->format('Y-m-d'),
        ];
    }

    public function completeDeadline(
        int $ticketId,
        object $deadline,
        string $deadlineDate,
        int $userId,
        string $userName,
        ?string $ipAddress,
        ?string $userAgent
    ): bool {
        return DB::transaction(function () use (
            $ticketId,
            $deadline,
            $deadlineDate,
            $userId,
            $userName,
            $ipAddress,
            $userAgent
        ) {
            $updated = DB::table('deadline_dates_messages')
                ->where('id', $deadline->id)
                ->where('related_TKT', $ticketId)
                ->whereNull('completed_at')
                ->update([
                    'current_status' => 0,
                    'completed_at' => now(),
                    'completed_by' => $userId,
                    'updated_at' => now(),
                ]);

            if ($updated) {
                TrademarkChangeLog::create([
                    'trademark_id' => $ticketId,
                    'field_name' => 'status_deadline',
                    'old_value' => 'Pending until ' . $deadlineDate,
                    'new_value' => 'Done',
                    'action' => 'updated',
                    'changed_by' => $userId,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'notes' => 'Status deadline marked as done by ' . $userName,
                ]);
            }

            return (bool) $updated;
        });
    }

    public function completeCurrentStatusDeadline(
        TradeMarkTicket $ticket,
        int $deadlineId,
        int $userId,
        string $userName,
        ?string $ipAddress,
        ?string $userAgent
    ): bool {
        $deadline = DB::table('deadline_dates_messages')
            ->where('id', $deadlineId)
            ->where('related_TKT', $ticket->id)
            ->where('methode_id', $ticket->methode_id)
            ->where('current_status', 1)
            ->whereNull('completed_at')
            ->first();

        if (!$deadline) {
            return false;
        }

        $statusName = DB::table('methodes')
            ->where('id', $deadline->methode_id)
            ->value('_methode_name') ?? 'Status';

        DB::transaction(function () use ($ticket, $deadline, $statusName, $userId, $userName, $ipAddress, $userAgent) {
            $updated = DB::table('deadline_dates_messages')
                ->where('id', $deadline->id)
                ->where('related_TKT', $ticket->id)
                ->where('current_status', 1)
                ->whereNull('completed_at')
                ->update([
                    'current_status' => 0,
                    'completed_at' => now(),
                    'completed_by' => $userId,
                    'updated_at' => now(),
                ]);

            if (!$updated) {
                throw new StatusDeadlineAlreadyCompletedException();
            }

            TrademarkChangeLog::create([
                'trademark_id' => $ticket->id,
                'field_name' => 'status_deadline',
                'old_value' => 'Pending until ' . $deadline->date,
                'new_value' => 'Done',
                'action' => 'updated',
                'changed_by' => $userId,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'notes' => sprintf('Status deadline for "%s" marked as done by %s.', $statusName, $userName),
            ]);
        });

        return true;
    }

    public function getTicketDisplayData(
        int $ticketId,
        int $methodeId,
        ?string $receivedDate,
        array $statusEvents
    ): array {
        $statusDeadlines = DB::table('deadline_dates_messages')
            ->leftJoin('methodes', 'methodes.id', '=', 'deadline_dates_messages.methode_id')
            ->leftJoin('users as completed_users', 'completed_users.id', '=', 'deadline_dates_messages.completed_by')
            ->where('deadline_dates_messages.related_TKT', $ticketId)
            ->whereNotNull('deadline_dates_messages.methode_id')
            ->orderByDesc('deadline_dates_messages.created_at')
            ->orderByDesc('deadline_dates_messages.id')
            ->get([
                'deadline_dates_messages.id',
                'deadline_dates_messages.methode_id',
                'deadline_dates_messages.action_date',
                'deadline_dates_messages.date',
                'deadline_dates_messages.current_status',
                'deadline_dates_messages.completed_at',
                'deadline_dates_messages.completed_by',
                'deadline_dates_messages.created_at',
                'methodes._methode_name as methode_name',
                'completed_users.name as completed_by_name',
                'completed_users.username as completed_by_username',
            ]);

        return $this->buildTicketDisplayData(
            $statusDeadlines,
            $statusEvents,
            $methodeId,
            $receivedDate
        );
    }

    public function buildTicketDisplayData(
        Collection $statusDeadlines,
        array $statusEvents,
        int $methodeId,
        ?string $receivedDate
    ): array {
        $latestStatusDeadline = $statusDeadlines->first(
            fn ($deadline) => (int) $deadline->methode_id === $methodeId
        );
        $currentStatusDeadline = $latestStatusDeadline &&
            ((int) $latestStatusDeadline->current_status === 1 || !empty($latestStatusDeadline->completed_at))
            ? $latestStatusDeadline
            : null;
        // Latest change into the current status (TrademarkActionTimelineService::editableStatusEvents,
        // oldest first); done_at is its action date, or its entry date when none was given.
        $currentStatusEvent = collect($statusEvents)->where('to_id', $methodeId)->last();
        $deadlineStartDate = $currentStatusDeadline?->action_date
            ?? ($currentStatusEvent['done_at'] ?? null)
            ?? $receivedDate
            ?? $currentStatusDeadline?->created_at;

        $statusDeadlineDays = (array) config('trademarks.email_sync.status_deadline_days', []);
        $statusDeadlineDefaultDays = config('trademarks.email_sync.status_deadline_default_days');
        $currentStatusDeadlineDays = $statusDeadlineDays[$methodeId] ?? $statusDeadlineDefaultDays;
        $calculatedDeadlineDate = $deadlineStartDate
            ? Carbon::parse($deadlineStartDate)->startOfDay()
            : Carbon::today();

        if ($currentStatusDeadlineDays !== null) {
            $calculatedDeadlineDate->addDays((int) $currentStatusDeadlineDays);
        }

        $shownDeadlineDate = $currentStatusDeadline?->date
            ?? $calculatedDeadlineDate->format('Y-m-d');
        $deadlineRemainingDays = Carbon::today()->diffInDays(
            Carbon::parse($shownDeadlineDate)->startOfDay(),
            false
        );

        return [
            'statusDeadlines' => $statusDeadlines,
            'currentStatusDeadline' => $currentStatusDeadline,
            'currentStatusEvent' => $currentStatusEvent,
            'deadlineStartDate' => $deadlineStartDate,
            'statusDeadlineDays' => $statusDeadlineDays,
            'statusDeadlineDefaultDays' => $statusDeadlineDefaultDays,
            'currentStatusDeadlineDays' => $currentStatusDeadlineDays,
            'deadlineIsDone' => $currentStatusDeadline && !empty($currentStatusDeadline->completed_at),
            'shownDeadlineDate' => $shownDeadlineDate,
            'deadlineRemainingDays' => $deadlineRemainingDays,
        ];
    }

    public function record(
        TradeMarkTicket $ticket,
        int $methodeId,
        Carbon $actionDate,
        ?int $userId,
        ?int $previousMethodeId = null,
        ?Carbon $customDeadlineDate = null
    ): int {
        return DB::transaction(function () use ($ticket, $methodeId, $actionDate, $userId, $previousMethodeId, $customDeadlineDate) {
            if ($previousMethodeId) {
                DB::table('deadline_dates_messages')
                    ->where('related_TKT', $ticket->id)
                    ->where('methode_id', $previousMethodeId)
                    ->where('current_status', 1)
                    ->update(['current_status' => 0, 'updated_at' => now()]);
            }

            DB::table('deadline_dates_messages')
                ->where('related_TKT', $ticket->id)
                ->where('methode_id', $methodeId)
                ->where('current_status', 1)
                ->update(['current_status' => 0, 'updated_at' => now()]);

            $daysByMethode = (array) config('trademarks.email_sync.status_deadline_days', []);
            $days = array_key_exists($methodeId, $daysByMethode)
                ? (int) $daysByMethode[$methodeId]
                : config('trademarks.email_sync.status_deadline_default_days');

            $startDate = $actionDate->copy()->startOfDay();
            $calculatedDueDate = $days !== null
                ? $startDate->copy()->addDays((int) $days)
                : $startDate->copy();
            $dueDate = $customDeadlineDate
                ? $customDeadlineDate->copy()->startOfDay()
                : $calculatedDueDate;
            $actualDurationDays = $startDate->diffInDays($dueDate, false);
            $preDate = ($days !== null && (int) $days >= 2)
                ? ($actualDurationDays >= 2 ? $dueDate->copy()->subDays(2) : $dueDate->copy())
                : $dueDate->copy();

            return (int) DB::table('deadline_dates_messages')->insertGetId([
                'predate' => $preDate->format('Y-m-d'),
                'date' => $dueDate->format('Y-m-d'),
                'action_date' => $startDate->format('Y-m-d'),
                'current_status' => 1,
                'noti_to' => $ticket->assigned_to ?: ($userId ?: 1),
                'client_id' => $ticket->client_id,
                'associate_id' => $ticket->associate_id,
                'methode_id' => $methodeId,
                'country_id' => $ticket->country_id,
                'applicant_id' => $ticket->applicant_id,
                'related_TKT' => $ticket->id,
                'added_by' => $userId ?: 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
