<?php

namespace App\Services;

use App\Models\TrademarkChangeLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TrademarkActionTimelineService
{
    /**
     * Build audit-based actions timeline for one or more trademark tickets.
     *
     * Output: [ticketId => [event, ...], ...]
     * Each event:
     * - type: "status_change" | "procedure_change"
     * - from: string|null
     * - to: string|null
     * - to_id: int|null
     * - done_at: string (Y-m-d H:i:s) action date, entered_at when none was given
     * - entered_at: string (Y-m-d H:i:s)
     * - due_at: string|null (Y-m-d)
     * - changed_by: string|null
     * - log_id: int primary log row of the event
     * - log_ids: int[] every log row of the event (one edit writes several)
     */
    public function buildForTickets(array $ticketIds): array
    {
        $ticketIds = array_values(array_unique(array_filter(array_map('intval', $ticketIds))));
        if (empty($ticketIds)) {
            return [];
        }

        $logs = DB::table('trademark_change_logs')
            ->whereIn('trademark_id', $ticketIds)
            ->orderBy('created_at', 'desc')
            ->get([
                'id',
                'trademark_id',
                'old_methode_id',
                'new_methode_id',
                'old_procedure_id',
                'new_procedure_id',
                'changed_fields',
                'action',
                'field_name',
                'effective_at',
                'changed_by',
                'created_at',
                'updated_at',
            ]);

        $allMethodeIds = [];
        $allProcedureIds = [];
        $allUserIds = [];
        $allNewMethodeIdsForDeadlines = [];

        foreach ($logs as $log) {
            if (!empty($log->old_methode_id)) $allMethodeIds[] = (int) $log->old_methode_id;
            if (!empty($log->new_methode_id)) $allMethodeIds[] = (int) $log->new_methode_id;
            if (!empty($log->old_procedure_id)) $allProcedureIds[] = (int) $log->old_procedure_id;
            if (!empty($log->new_procedure_id)) $allProcedureIds[] = (int) $log->new_procedure_id;
            if (!empty($log->changed_by)) $allUserIds[] = (int) $log->changed_by;
            if (!empty($log->new_methode_id)) $allNewMethodeIdsForDeadlines[] = (int) $log->new_methode_id;
        }

        $methodeNameById = $this->loadMethodeNames($allMethodeIds);
        $procedureNameById = $this->loadProcedureNames($allProcedureIds);
        $userNameById = $this->loadUserNames($allUserIds);

        $deadlinesByTicketAndMethode = $this->loadDeadlinesByTicketAndMethode($ticketIds, $allNewMethodeIdsForDeadlines);

        $timelineByTicket = [];
        foreach ($ticketIds as $id) {
            $timelineByTicket[$id] = [];
        }

        $relevantLogs = $logs->filter(fn ($log) => $this->logIsRelevant($log));
        $timelineEvent = fn (string $type, array $event, array $names, string $unknownLabel, ?string $dueAt) => [
            'type' => $type,
            'from' => $event['from'] ? ($names[$event['from']] ?? "{$unknownLabel} #{$event['from']}") : null,
            'to' => $event['to'] ? ($names[$event['to']] ?? "{$unknownLabel} #{$event['to']}") : null,
            'to_id' => $event['to'],
            'done_at' => $event['done_at'],
            'entered_at' => $event['entered_at'],
            'due_at' => $dueAt,
            'changed_by' => $event['changed_by'] ? ($userNameById[$event['changed_by']] ?? null) : null,
            'log_id' => $event['primary_log_id'],
            'log_ids' => $event['log_ids'],
        ];

        foreach (TrademarkChangeEventGrouper::group($relevantLogs, TrademarkChangeEventGrouper::FIELD_STATUS) as $event) {
            $dueAt = $event['to']
                ? $this->bestDeadlineDateFor($deadlinesByTicketAndMethode, $event['trademark_id'], $event['to'], $event['done_at'])
                : null;
            $timelineByTicket[$event['trademark_id']][] = $timelineEvent('status_change', $event, $methodeNameById, 'Status', $dueAt);
        }

        foreach (TrademarkChangeEventGrouper::group($relevantLogs, TrademarkChangeEventGrouper::FIELD_PROCEDURE) as $event) {
            $timelineByTicket[$event['trademark_id']][] = $timelineEvent('procedure_change', $event, $procedureNameById, 'Procedure', null);
        }

        // The rows one save writes are already one event; separate saves stay separate even
        // when they repeat the same change, so the timeline matches the statistics.
        foreach ($timelineByTicket as $tId => $events) {
            usort($events, fn ($a, $b) => [$b['entered_at'], $b['log_id']] <=> [$a['entered_at'], $a['log_id']]);
            $timelineByTicket[$tId] = $events;
        }

        return $timelineByTicket;
    }

    /**
     * The status changes of a ticket's timeline whose date can be edited in Details
     * (those that reached a status), oldest first.
     */
    public function editableStatusEvents(array $timeline): array
    {
        $events = array_values(array_filter(
            $timeline,
            fn (array $event) => $event['type'] === 'status_change' && $event['to_id'] !== null
        ));
        usort($events, fn ($a, $b) => [$a['entered_at'], $a['log_id']] <=> [$b['entered_at'], $b['log_id']]);

        return $events;
    }

    /**
     * Set the action date of status-change events, keyed by any log row of the event. Every
     * row of an event gets the same date so the timeline and the statistics never disagree.
     * Nothing is written unless every key belongs to a status change of the ticket.
     *
     * @param array<int|string, string> $datesByLogId
     * @return int number of events whose date changed
     *
     * @throws ModelNotFoundException when a key is not a status change of the ticket
     */
    public function updateStatusDates(int $ticketId, array $datesByLogId): int
    {
        $logs = DB::table('trademark_change_logs')
            ->where('trademark_id', $ticketId)
            ->whereNotNull('new_methode_id')
            ->get(['id', 'trademark_id', 'field_name', 'old_methode_id', 'new_methode_id', 'effective_at', 'changed_by', 'created_at', 'updated_at']);

        $eventByLogId = [];
        foreach (TrademarkChangeEventGrouper::group($logs, TrademarkChangeEventGrouper::FIELD_STATUS) as $event) {
            foreach ($event['log_ids'] as $logId) {
                $eventByLogId[$logId] = $event;
            }
        }

        $changes = [];
        foreach ($datesByLogId as $logId => $date) {
            $event = $eventByLogId[(int) $logId] ?? null;
            if ($event === null) {
                throw (new ModelNotFoundException())->setModel(TrademarkChangeLog::class, [(int) $logId]);
            }
            $newDate = Carbon::parse($date)->startOfDay();
            if ($newDate->toDateString() !== substr($event['done_at'], 0, 10)) {
                $changes[$event['primary_log_id']] = [$event, $newDate];
            }
        }

        DB::transaction(function () use ($changes) {
            foreach ($changes as [$event, $newDate]) {
                // Saved through the model so the change is audited.
                $primary = TrademarkChangeLog::findOrFail($event['primary_log_id']);
                $primary->effective_at = $newDate;
                $primary->save();

                TrademarkChangeLog::query()
                    ->whereIn('id', array_diff($event['log_ids'], [$primary->id]))
                    ->update(['effective_at' => $newDate]);
            }
        });

        return count($changes);
    }

    protected function logIsRelevant(object $log): bool
    {
        if (!empty($log->old_methode_id) || !empty($log->new_methode_id) || !empty($log->old_procedure_id) || !empty($log->new_procedure_id)) {
            return true;
        }

        if (!empty($log->changed_fields)) {
            $decoded = $this->decodeChangedFields($log->changed_fields);
            if (in_array('methode_id', $decoded, true) || in_array('procedure_id', $decoded, true)) {
                return true;
            }
        }

        return false;
    }

    protected function decodeChangedFields($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value)) {
            $trim = trim($value);
            if ($trim === '') return [];
            $json = json_decode($trim, true);
            if (is_array($json)) return $json;
            // Some DB drivers may return a stringified array like '["a","b"]' already handled above.
            // Fallback: split by commas
            return array_values(array_filter(array_map('trim', explode(',', Str::of($trim)->trim('[]')->toString()))));
        }
        return [];
    }

    protected function loadMethodeNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) return [];

        return DB::table('methodes')
            ->whereIn('id', $ids)
            ->pluck('_methode_name', 'id')
            ->mapWithKeys(fn ($name, $id) => [(int) $id => (string) $name])
            ->all();
    }

    protected function loadProcedureNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) return [];

        return DB::table('procedures')
            ->whereIn('id', $ids)
            ->pluck('procedure_name', 'id')
            ->mapWithKeys(fn ($name, $id) => [(int) $id => (string) $name])
            ->all();
    }

    protected function loadUserNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) return [];

        $rows = DB::table('users')
            ->whereIn('id', $ids)
            ->get(['id', 'username', 'name']);

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->id] = (string) ($row->username ?? $row->name ?? '');
        }
        return $out;
    }

    /**
     * @return array [ticketId => [methodeId => [deadlineRow, ...]]]
     */
    protected function loadDeadlinesByTicketAndMethode(array $ticketIds, array $methodeIds): array
    {
        $methodeIds = array_values(array_unique(array_filter(array_map('intval', $methodeIds))));
        if (empty($methodeIds)) {
            return [];
        }

        $rows = DB::table('deadline_dates_messages')
            ->whereIn('related_TKT', $ticketIds)
            ->whereIn('methode_id', $methodeIds)
            ->orderBy('current_status', 'desc')
            ->orderBy('date', 'desc')
            ->get(['related_TKT', 'methode_id', 'date', 'current_status', 'predate', 'created_at']);

        $out = [];
        foreach ($rows as $row) {
            $tId = (int) $row->related_TKT;
            $mId = (int) $row->methode_id;
            $out[$tId] ??= [];
            $out[$tId][$mId] ??= [];
            $out[$tId][$mId][] = $row;
        }
        return $out;
    }

    protected function bestDeadlineDateFor(array $deadlinesByTicketAndMethode, int $ticketId, int $methodeId, ?string $doneAt): ?string
    {
        $candidates = $deadlinesByTicketAndMethode[$ticketId][$methodeId] ?? null;
        if (!$candidates || !is_array($candidates) || empty($candidates)) {
            return null;
        }

        // Prefer current_status=1; among them choose the nearest date to doneAt (or the latest if doneAt missing).
        $doneTs = $doneAt ? strtotime($doneAt) : null;

        $best = null;
        $bestScore = null;

        foreach ($candidates as $row) {
            if (empty($row->date)) continue;

            $dateTs = strtotime((string) $row->date);
            $isActive = ((int) ($row->current_status ?? 0)) === 1;

            // Score: active deadlines win; then smaller time distance to action wins; then later dates win
            $distance = $doneTs ? abs($dateTs - $doneTs) : 0;
            $score = [
                $isActive ? 0 : 1,
                $doneTs ? $distance : 0,
                -$dateTs,
            ];

            if ($best === null || $score < $bestScore) {
                $best = $row;
                $bestScore = $score;
            }
        }

        if (!$best || empty($best->date)) {
            return null;
        }

        return date('Y-m-d', strtotime((string) $best->date));
    }
}

