<?php

namespace Modules\TradeMarks\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Models\TradeMarkTicket;
use App\Models\TrademarkChangeLog;
use App\Services\TrademarkActionTimelineService;
use Modules\TradeMarks\Entities\TrademarkTicketFile;

class TrademarkTicketDetailsService
{
    public function getShowAuxiliaryData(int $ticketId, ?object $user = null): array
    {
        $secretaryRelatedTickets = collect([]);
        try {
            if (class_exists(\Modules\Secretary\Entities\SecretaryTicket::class)) {
                $secretaryRelatedTickets = \Modules\Secretary\Entities\SecretaryTicket::query()
                    ->visibleToUser($user ?? auth()->user())
                    ->where('related_trademark_id', $ticketId)
                    ->with(['creator', 'assignee', 'department'])
                    ->orderByDesc('created_at')
                    ->get();
            }
        } catch (\Throwable $exception) {
            Log::warning('Secretary related tickets on trademark show: ' . $exception->getMessage());
        }

        $ticketFiles = collect([]);
        $ticketFilesEnabled = false;
        $rolesList = collect([]);
        $usersList = collect([]);
        try {
            if (Schema::hasTable('trademark_ticket_files')) {
                $ticketFilesEnabled = true;
                $ticketRow = TradeMarkTicket::whereNull('deleted_at')->find($ticketId);

                if ($ticketRow && $user) {
                    $ticketFiles = app(TrademarkTicketFileAccessService::class)
                        ->visibleFiles($ticketRow, $user, (int) $user->id);
                }

                $rolesList = DB::table('roles')->orderBy('name')->get(['id', 'name']);
                $usersList = DB::table('users')
                    ->whereNull('deleted_at')
                    ->orderBy('name')
                    ->get(['id', 'name', 'username', 'role_id']);
            }
        } catch (\Throwable $exception) {
            Log::warning('Ticket files table check/query failed', [
                'ticket_id' => $ticketId,
                'error' => $exception->getMessage(),
            ]);
            $ticketFiles = collect([]);
            $ticketFilesEnabled = false;
        }

        return compact('secretaryRelatedTickets', 'ticketFiles', 'ticketFilesEnabled', 'rolesList', 'usersList');
    }

    public function getRelatedViewData(int $ticketId, object $ticket): array
    {
        $requestTypes = DB::table('actions_type_transactions')->get(['id', 'name']);

        $ticketHistories = DB::table('trademark_ticket_histories')
            ->join('users', 'users.id', '=', 'trademark_ticket_histories.added_by')
            ->where('trademark_ticket_histories.related_TKT', '=', $ticketId)
            ->select(
                'trademark_ticket_histories.id',
                'trademark_ticket_histories.type',
                'trademark_ticket_histories.comment',
                'trademark_ticket_histories.file_path',
                'trademark_ticket_histories.created_at',
                'users.username'
            )
            ->get();

        $notifications = [];
        foreach ([
            'trademark_ticket_notifications_filing' => [6, 'date'],
            'trademark_ticket_notifications_underexamination' => [118, 'date'],
            'trademark_ticket_notifications_Acceptance' => [5, 'date'],
            'trademark_ticket_notifications_Published' => [8, 'id'],
            'trademark_ticket_notifications_Rejected' => [113, 'date'],
            'trademark_ticket_notifications_Final_registration' => [1327, 'date'],
            'trademark_ticket_notifications_current' => [(int) $ticket->methode_id, 'date'],
        ] as $key => [$methodeId, $sortColumn]) {
            $notifications[$key] = DB::table('deadline_dates_messages')
                ->where('related_TKT', '=', $ticketId)
                ->where('methode_id', '=', $methodeId)
                ->where('current_status', '=', 1)
                ->orderBy($sortColumn, 'DESC')
                ->limit(1)
                ->get();
        }

        try {
            $auditLogs = TrademarkChangeLog::where('trademark_id', $ticketId)
                ->with('changedBy')
                ->orderBy('created_at', 'desc')
                ->get();
        } catch (\Exception $exception) {
            Log::error('Error loading trademark change logs in show method: ' . $exception->getMessage());
            $auditLogs = collect([]);
        }

        try {
            $map = app(TrademarkActionTimelineService::class)->buildForTickets([$ticketId]);
            $actionsTimeline = $map[$ticketId] ?? [];
        } catch (\Exception $exception) {
            Log::error('Error building actions timeline in show method: ' . $exception->getMessage());
            $actionsTimeline = [];
        }

        $statusEvents = app(TrademarkActionTimelineService::class)->editableStatusEvents($actionsTimeline);

        $statusDeadlineData = app(TrademarkStatusDeadlineService::class)->getTicketDisplayData(
            $ticketId,
            (int) $ticket->methode_id,
            $ticket->received_date,
            $statusEvents
        );

        return array_merge([
            'requestTypes' => $requestTypes,
            'trademark_ticket_histories' => $ticketHistories,
            'auditLogs' => $auditLogs,
            'actionsTimeline' => $actionsTimeline,
            'statusEvents' => $statusEvents,
        ], $notifications, $statusDeadlineData);
    }

    public function buildTicketDetailsQuery(int $ticketId): Builder
    {
        return DB::table('trade_mark_tickets')
            ->leftJoin('li_cases_ids', function ($join) {
                $join->on('li_cases_ids.id_tkt', '=', 'trade_mark_tickets.id')
                    ->where('li_cases_ids.type', '=', 2);
            })
            ->leftJoin('li_opponent_trademarks', function ($join) {
                $join->on('li_opponent_trademarks.related_trademark_id', '=', 'trade_mark_tickets.id')
                    ->whereNull('li_opponent_trademarks.deleted_at');
            })
            ->where('trade_mark_tickets.id', '=', $ticketId)
            ->whereNull('trade_mark_tickets.deleted_at')
            ->select(
                'trade_mark_tickets.id',
                'trade_mark_tickets.TKT_Type',
                'trade_mark_tickets.clientref',
                'trade_mark_tickets.aiptref',
                'trade_mark_tickets.folder_path',
                'trade_mark_tickets.class',
                'trade_mark_tickets.register_no',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.renewal_date',
                'trade_mark_tickets.received_date',
                'trade_mark_tickets.img_paths',
                'trade_mark_tickets.assigned_to',
                'trade_mark_tickets.procedure_id',
                'trade_mark_tickets.methode_id',
                'trade_mark_tickets.client_id',
                'trade_mark_tickets.associate_id',
                'trade_mark_tickets.country_id',
                'trade_mark_tickets.applicant_id',
                'trade_mark_tickets.filing_no',
                'trade_mark_tickets.filing_date',
                'trade_mark_tickets.client_comments',
                'trade_mark_tickets.created_at',
                'trade_mark_tickets.approval_status',
                'trade_mark_tickets.approved_by',
                'trade_mark_tickets.approved_at',
                DB::raw('MAX(CASE WHEN li_cases_ids.case_id IS NOT NULL THEN 1 ELSE 0 END) as is_related_to_case'),
                DB::raw('MAX(li_cases_ids.case_id) as related_case_id'),
                DB::raw('MAX(CASE WHEN li_opponent_trademarks.id IS NOT NULL THEN 1 ELSE 0 END) as has_opponent'),
                DB::raw('MAX(li_opponent_trademarks.id) as opponent_trademark_id'),
                ...$this->verifiedDetailColumns(),
                ...$this->verifiedByNameSelect()
            )
            ->groupBy(
                'trade_mark_tickets.id',
                'trade_mark_tickets.TKT_Type',
                'trade_mark_tickets.clientref',
                'trade_mark_tickets.aiptref',
                'trade_mark_tickets.folder_path',
                'trade_mark_tickets.class',
                'trade_mark_tickets.register_no',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.renewal_date',
                'trade_mark_tickets.received_date',
                'trade_mark_tickets.img_paths',
                'trade_mark_tickets.assigned_to',
                'trade_mark_tickets.procedure_id',
                'trade_mark_tickets.methode_id',
                'trade_mark_tickets.client_id',
                'trade_mark_tickets.associate_id',
                'trade_mark_tickets.country_id',
                'trade_mark_tickets.applicant_id',
                'trade_mark_tickets.filing_no',
                'trade_mark_tickets.filing_date',
                'trade_mark_tickets.client_comments',
                'trade_mark_tickets.created_at',
                'trade_mark_tickets.approval_status',
                'trade_mark_tickets.approved_by',
                'trade_mark_tickets.approved_at',
                ...$this->verifiedDetailColumns()
            );
    }

    /**
     * @return array<int, string>
     */
    private function verifiedDetailColumns(): array
    {
        if (!Schema::hasColumn('trade_mark_tickets', 'verified_at')) {
            return [];
        }

        return ['trade_mark_tickets.verified_by', 'trade_mark_tickets.verified_at'];
    }

    /**
     * @return array<int, \Illuminate\Database\Query\Expression>
     */
    private function verifiedByNameSelect(): array
    {
        if (!Schema::hasColumn('trade_mark_tickets', 'verified_by')) {
            return [];
        }

        return [
            DB::raw('(SELECT name FROM users WHERE users.id = trade_mark_tickets.verified_by LIMIT 1) as verified_by_name'),
        ];
    }
}
