<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\TradeMarks\Support\TrademarkInput;

class TrademarkReportQueryService
{
    private const ACTIONS_TIMELINE_COLUMNS = [
        'tcl.trademark_id',
        'tcl.field_name',
        'tcl.old_value',
        'tcl.new_value',
        'tcl.effective_at',
        'tcl.created_at as entered_at',
        'tmt.aiptref',
        'tmt.trademark_name',
        'tmt.class',
        'tmt.filing_no',
        'tmt.filing_date',
        'tmt.renewal_date',
        'c.client_name',
        'c.code as client_code',
        'co.country_name',
        'a.associate_name',
        'a.code as associate_code',
        'ap.name as applicant_name',
        'ap.code as applicant_code',
        'p.procedure_name',
        'm._methode_name as methode_name',
        'm.color as methode_color',
        'u.name as changed_by_name',
    ];

    /**
     * Actions timeline date range; defaults to the last 30 days to avoid huge scans.
     *
     * @return array{0: string, 1: string}
     */
    public function resolveActionsDateRange(array $filters): array
    {
        $from = TrademarkInput::filled($filters, 'actions_from')
            ? $filters['actions_from']
            : now()->subDays(30)->toDateString();
        $to = TrademarkInput::filled($filters, 'actions_to')
            ? $filters['actions_to']
            : now()->toDateString();

        return $from > $to ? [$to, $from] : [$from, $to];
    }

    /**
     * Ordered actions timeline rows. The listing page also needs the log id,
     * action and image columns.
     */
    public function buildActionsTimelineRowsQuery(array $filters, string $from, string $to, bool $forListing = false)
    {
        $columns = self::ACTIONS_TIMELINE_COLUMNS;
        if ($forListing) {
            $columns = array_merge(['tcl.id as change_log_id'], $columns, ['tcl.action', 'tmt.img_paths']);
        }

        return $this->buildActionsTimelineQuery($filters, $from, $to)
            ->select($columns)
            ->orderByRaw('COALESCE(tcl.effective_at, tcl.created_at) desc');
    }

    public function parseSelectedColumns(mixed $selectedColumns): ?array
    {
        $raw = trim((string) $selectedColumns);

        return $raw !== '' ? array_values(array_filter(explode(',', $raw))) : null;
    }

    /**
     * Resolve each row's logo to a readable absolute path (or null) for DomPDF,
     * the same way the Excel export (TradeMarkTicketExport) does.
     */
    public function attachLogoPaths($rows)
    {
        $logoDirCandidates = [
            public_path('TradeMarksLogo'),
            '/home/aipter5/public_html/public/TradeMarksLogo',
            public_path('public/TradeMarksLogo'),
            base_path('public/public/TradeMarksLogo'),
            base_path('public/TradeMarksLogo'),
        ];

        return $rows->transform(function ($row) use ($logoDirCandidates) {
            $row->logo_abs_path = null;
            $img = trim((string) ($row->img_paths ?? ''));
            if ($img === '') {
                return $row;
            }

            $path = null;
            foreach ($logoDirCandidates as $dir) {
                $candidate = rtrim((string) $dir, '/') . '/' . $img;
                if (file_exists($candidate) && is_readable($candidate)) {
                    $path = $candidate;
                    break;
                }
            }

            if ($path !== null) {
                $size = @filesize($path);
                if ($size !== false && $size > 0 && $size <= 5 * 1024 * 1024) {
                    $row->logo_abs_path = $path;
                }
            }

            return $row;
        });
    }

    public function buildActionsTimelineQuery(array $filters, string $from, string $to)
    {
        $query = DB::table('trademark_change_logs as tcl')
            ->join('trade_mark_tickets as tmt', 'tmt.id', '=', 'tcl.trademark_id')
            ->leftJoin('users as u', 'u.id', '=', 'tcl.changed_by')
            ->leftJoin('clients as c', 'c.id', '=', 'tmt.client_id')
            ->leftJoin('countries as co', 'co.id', '=', 'tmt.country_id')
            ->leftJoin('associates as a', 'a.id', '=', 'tmt.associate_id')
            ->leftJoin('applicants as ap', 'ap.id', '=', 'tmt.applicant_id')
            ->leftJoin('procedures as p', 'p.id', '=', 'tmt.procedure_id')
            ->leftJoin('methodes as m', 'm.id', '=', 'tmt.methode_id')
            ->whereNull('tmt.deleted_at');

        $this->applyStatusProcedureActionDateConstraints($query, $from, $to);

        foreach ([
            'countries' => 'country_id',
            'clients' => 'client_id',
            'associates' => 'associate_id',
            'applicant' => 'applicant_id',
            'methodes' => 'methode_id',
            'procedures' => 'procedure_id',
        ] as $filter => $column) {
            if (TrademarkInput::filled($filters, $filter) && (int) $filters[$filter] !== 0) {
                $query->where('tmt.' . $column, (int) $filters[$filter]);
            }
        }

        return $query;
    }

    public function applyStatusProcedureActionDateConstraints(
        $query,
        string $from,
        string $to,
        string $alias = 'tcl'
    ): void {
        $query
            ->whereIn("{$alias}.field_name", ['methode_id', 'procedure_id'])
            ->whereBetween(DB::raw("DATE(COALESCE({$alias}.effective_at, {$alias}.created_at))"), [$from, $to])
            ->whereIn("{$alias}.id", function ($sub) {
                $sub->select(DB::raw(
                    "CAST(SUBSTRING_INDEX(GROUP_CONCAT(id ORDER BY "
                    . "(effective_at IS NOT NULL) DESC, "
                    . "(COALESCE(old_methode_id, new_methode_id, old_procedure_id, new_procedure_id) IS NOT NULL) DESC, "
                    . "id DESC SEPARATOR ','), ',', 1) AS UNSIGNED)"
                ))
                    ->from('trademark_change_logs')
                    ->whereIn('field_name', ['methode_id', 'procedure_id'])
                    ->groupBy(
                        'trademark_id',
                        'field_name',
                        DB::raw("IFNULL(old_value, '')"),
                        DB::raw("IFNULL(new_value, '')"),
                        DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s')")
                    );
            });
    }

    public function buildTrademarkReportBaseQuery()
    {
        return TradeMarkTicket::query()
            ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
            ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
            ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
            ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
            ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
            ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
            ->leftJoin('users as assigned_user', 'assigned_user.id', '=', 'trade_mark_tickets.assigned_to')
            ->leftJoin('users as added_user', 'added_user.id', '=', 'trade_mark_tickets.added_by')
            ->leftJoin('users as approved_user', 'approved_user.id', '=', 'trade_mark_tickets.approved_by')
            ->leftJoin('users as renewal_done_user', 'renewal_done_user.id', '=', 'trade_mark_tickets.renewal_marked_done_by')
            ->select([
                'trade_mark_tickets.id',
                'trade_mark_tickets.procedure_id',
                'trade_mark_tickets.applicant_id',
                'trade_mark_tickets.associate_id',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.aiptref',
                'trade_mark_tickets.clientref',
                'trade_mark_tickets.img_paths',
                'trade_mark_tickets.class',
                'trade_mark_tickets.filing_no',
                'trade_mark_tickets.filing_date',
                'trade_mark_tickets.renewal_date',
                'trade_mark_tickets.register_no',
                'trade_mark_tickets.client_id',
                'trade_mark_tickets.methode_id',
                'trade_mark_tickets.approval_status',
                'trade_mark_tickets.approved_at',
                'trade_mark_tickets.client_comments',
                'trade_mark_tickets.related_TKT',
                'trade_mark_tickets.folder_path',
                'trade_mark_tickets.imageexport',
                'trade_mark_tickets.received_date',
                'trade_mark_tickets.created_at',
                'trade_mark_tickets.updated_at',
                'trade_mark_tickets.renewal_status',
                'trade_mark_tickets.renewal_marked_done_at',
                'countries.country_name',
                'clients.client_name',
                'clients.code as client_code',
                'associates.associate_name',
                'associates.code as associate_code',
                'applicants.name as applicant_name',
                'applicants.code as applicant_code',
                'procedures.procedure_name',
                'methodes._methode_name as methode_name',
                'methodes.color as methode_color',
                'assigned_user.username as assigned_to_name',
                'added_user.username as added_by_name',
                'approved_user.username as approved_by_name',
                'renewal_done_user.username as renewal_marked_done_by_name',
            ]);
    }

    public function buildPdfExportQuery(array $ticketIds)
    {
        return DB::table('trade_mark_tickets')
            ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
            ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
            ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
            ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
            ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
            ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
            ->leftJoin('users as assigned_users', 'assigned_users.id', '=', 'trade_mark_tickets.assigned_to')
            ->whereIn('trade_mark_tickets.id', $ticketIds)
            ->select(
                'trade_mark_tickets.aiptref',
                'trade_mark_tickets.clientref',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.img_paths',
                'trade_mark_tickets.class',
                'trade_mark_tickets.filing_no',
                'trade_mark_tickets.filing_date',
                'trade_mark_tickets.renewal_date',
                'trade_mark_tickets.register_no',
                'trade_mark_tickets.client_comments',
                'trade_mark_tickets.received_date',
                'trade_mark_tickets.created_at',
                'trade_mark_tickets.updated_at',
                'countries.country_name',
                'associates.associate_name',
                'associates.code as associate_code',
                'applicants.name as applicant_name',
                'applicants.code as applicant_code',
                'clients.client_name',
                'clients.code as client_code',
                'methodes._methode_name as methode_name',
                'methodes.color as methode_color',
                'procedures.procedure_name',
                'assigned_users.username as assigned_to_name',
                'assigned_users.name as assigned_to_fullname'
            )
            ->orderBy('trade_mark_tickets.id', 'asc');
    }

    public function applyTrademarkReportFilters($query, array $filters, bool $includeDateRanges = false)
    {
        $search = $filters['search'] ?? null;
        $type = (int) ($filters['type'] ?? 0);

        if (TrademarkInput::has($filters, 'search') && $search != null && TrademarkInput::has($filters, 'type') && $type !== 0) {
            if ($type === 1) {
                $query->where(function ($builder) use ($search) {
                    $builder->where('trade_mark_tickets.trademark_name', '=', $search)
                        ->orWhere('trade_mark_tickets.trademark_name', 'LIKE', "%{$search}%")
                        ->orWhereRaw('SOUNDEX(trade_mark_tickets.trademark_name) = SOUNDEX(?)', [$search]);
                })->orderByRaw(
                    "CASE 
                        WHEN trade_mark_tickets.trademark_name = ? THEN 1
                        WHEN trade_mark_tickets.trademark_name LIKE ? THEN 2
                        ELSE 3
                    END",
                    [$search, "%{$search}%"]
                )->orderBy('trade_mark_tickets.trademark_name', 'ASC');
            } elseif ($type === 2) {
                $query->where('trade_mark_tickets.aiptref', $search);
            } elseif ($type === 3) {
                $query->where('trade_mark_tickets.filing_no', '=', $search);
            } elseif ($type === 4) {
                $query->where('trade_mark_tickets.register_no', '=', $search);
            }
        }

        foreach ([
            'procedures' => 'procedure_id',
            'countries' => 'country_id',
            'methodes' => 'methode_id',
            'associates' => 'associate_id',
            'clients' => 'client_id',
            'users' => 'assigned_to',
            'applicant' => 'applicant_id',
        ] as $filter => $column) {
            if (TrademarkInput::has($filters, $filter) && (int) $filters[$filter] !== 0) {
                $query->where('trade_mark_tickets.' . $column, (int) $filters[$filter]);
            }
        }

        if (($filters['approval_status'] ?? null) !== null && $filters['approval_status'] !== '') {
            if (Schema::hasColumn('trade_mark_tickets', 'approval_status')) {
                $query->where('trade_mark_tickets.approval_status', $filters['approval_status']);
            }
        }

        if (!empty($filters['actions_from']) && !empty($filters['actions_to'])) {
            $from = $filters['actions_from'];
            $to = $filters['actions_to'];
            $query->whereExists(function ($builder) use ($from, $to) {
                $builder->select(DB::raw(1))
                    ->from('trademark_change_logs as tcl')
                    ->whereColumn('tcl.trademark_id', 'trade_mark_tickets.id');
                $this->applyStatusProcedureActionDateConstraints($builder, $from, $to);
            });
        }

        if ($includeDateRanges) {
            foreach ([
                ['starts_at', 'ends_at', 'filing_date'],
                ['starts_create_at', 'ends_create_at', 'created_at'],
                ['starts_renewal', 'ends_renewal', 'renewal_date'],
            ] as [$startKey, $endKey, $column]) {
                $start = $filters[$startKey] ?? null;
                $end = $filters[$endKey] ?? null;
                $hasRange = TrademarkInput::has($filters, $startKey) && TrademarkInput::has($filters, $endKey);
                $hasValues = $column === 'renewal_date'
                    ? $start != null && $end != null
                    : (int) $start != null && (int) $end != null;

                if ($hasRange && $hasValues) {
                    $query->whereBetween('trade_mark_tickets.' . $column, [$start, $end]);
                }
            }
        }

        return $query;
    }
}
