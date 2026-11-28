<?php

namespace Modules\TradeMarks\Services\Statistics;

use App\Services\TrademarkChangeEventGrouper;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\TradeMarks\Support\TrademarkStatisticsLayout as Layout;

/**
 * Month x country trademark counts for the statistics workbook.
 *
 * Filing trademarks are counted on their Filing Date; renewal trademarks and trademarks of
 * every other procedure on the Status Date of each change to "Filed", all as entered in the
 * trademark Details. Cells are keyed by the trademark's procedure. Included tickets: not
 * soft-deleted, approval status approved or pending.
 */
class TrademarkStatisticsService
{
    private const INCLUDED_APPROVAL_STATUSES = ['approved', 'pending'];

    /** Earlier dates (zero dates, typos such as year 0001) are invalid input, treated as missing. */
    private const MIN_VALID_YEAR = 1900;

    private const TICKET_CHUNK_SIZE = 2000;

    /** @var array<string, array<int, int>>|null */
    private ?array $procedureGroupIds = null;

    /** @var array<int, array>|null */
    private ?array $filedActions = null;

    /**
     * Build the given sheets (all by default) from a single aggregation, in workbook order.
     *
     * @param array<int, string>|null $sheetKeys
     * @return array<string, array> sheet key => report
     */
    public function buildWorkbook(int $year, bool $hideEmpty = false, ?array $sheetKeys = null): array
    {
        $cells = $this->aggregate($year, $year, null);
        $notices = $this->notices($year, null);

        $reports = [];
        foreach (array_keys(Layout::sheets()) as $sheetKey) {
            if ($sheetKeys !== null && !in_array($sheetKey, $sheetKeys, true)) {
                continue;
            }
            $reports[$sheetKey] = $this->assemble($sheetKey, $year, null, $cells, $notices, $hideEmpty);
        }

        return $reports;
    }

    public function buildSheet(string $sheetKey, int $year, ?int $procedureId = null, bool $hideEmpty = false): array
    {
        $this->assertSheetSelection($sheetKey, $procedureId);

        $cells = $this->aggregate($year, $year, $procedureId);
        $notices = $this->notices($year, $procedureId);

        return $this->assemble($sheetKey, $year, $procedureId, $cells, $notices, $hideEmpty);
    }

    /**
     * The sheet report plus charts, forecast and insights, from a single aggregation
     * over the selected year and the history years before it.
     *
     * @return array{report: array, charts: array}
     */
    public function buildDashboard(string $sheetKey, int $year, ?int $procedureId = null, bool $hideEmpty = false): array
    {
        $this->assertSheetSelection($sheetKey, $procedureId);

        $firstYear = $year - TrademarkStatisticsDashboard::HISTORY_YEARS;
        $cells = $this->aggregate($firstYear, $year, $procedureId);
        $dataThrough = $this->dataThrough();

        $notices = $this->notices($year, $procedureId);
        if ($dataThrough !== null && $dataThrough < now()->subDays(7)->toDateString() && $year >= (int) substr($dataThrough, 0, 4)) {
            $notices[] = [
                'level' => 'info',
                'text' => 'The latest trademark activity in the system is dated ' . Carbon::parse($dataThrough)->format('d M Y')
                    . '. Months after it are treated as not yet reported and are excluded from comparisons and the forecast.',
            ];
        }

        $report = $this->assemble($sheetKey, $year, $procedureId, $cells, $notices, $hideEmpty);
        $history = [];
        for ($y = $firstYear; $y < $year; $y++) {
            $history[$y] = $this->assemble($sheetKey, $y, $procedureId, $cells, [], false);
        }

        $keys = array_unique(array_filter(array_column($cells, 'procedure_id'), fn ($id) => $id !== null));
        $procedureGroups = ['' => $this->groupOfProcedure(null)];
        foreach ($keys as $key) {
            $procedureGroups[(string) $key] = $this->groupOfProcedure($key);
        }
        $procedureNames = $keys === [] ? [] : DB::table('procedures')
            ->whereIn('id', $keys)
            ->pluck('procedure_name', 'id')
            ->map(fn ($name) => $this->cleanName($name))
            ->all();

        $dashboard = new TrademarkStatisticsDashboard(
            $report,
            $history,
            $cells,
            $procedureGroups,
            $procedureNames,
            $this->coverageStart(Layout::sheets()[$sheetKey]['group']),
            $dataThrough,
            now()
        );

        return [
            'report' => $report,
            'charts' => $dashboard->build(),
        ];
    }

    /**
     * Procedures selectable on a sheet [id => name], in name order: filing procedures used by
     * trademarks, and the renewal / other procedures of trademarks that reached "Filed".
     */
    public function proceduresForSheet(string $sheetKey): array
    {
        $group = Layout::sheets()[$sheetKey]['group'] ?? Layout::GROUP_ALL;

        $ids = [];
        if (in_array($group, [Layout::GROUP_FILING, Layout::GROUP_ALL], true)) {
            $ids = DB::table('trade_mark_tickets')
                ->whereNull('deleted_at')
                ->whereIn('procedure_id', array_keys($this->procedureGroupIds()[Layout::GROUP_FILING]))
                ->distinct()
                ->pluck('procedure_id')
                ->all();
        }
        foreach ($this->filedActions() as $action) {
            if ($action['procedure_id'] !== null && $this->procedureInGroup($action['procedure_id'], $group)) {
                $ids[] = $action['procedure_id'];
            }
        }
        if ($ids === []) {
            return [];
        }

        $procedures = DB::table('procedures')
            ->whereNull('deleted_at')
            ->whereIn('id', array_unique(array_map('intval', $ids)))
            ->pluck('procedure_name', 'id')
            ->map(fn ($name) => $this->cleanName($name))
            ->all();
        asort($procedures, SORT_NATURAL | SORT_FLAG_CASE);

        return $procedures;
    }

    public function procedureName(int $procedureId): ?string
    {
        $name = DB::table('procedures')->where('id', $procedureId)->value('procedure_name');

        return $name === null ? null : $this->cleanName($name);
    }

    /**
     * The trademark records behind one number of a sheet, by the same rules as the counts:
     * a cell (month and country), a month total (no country), a country total (no month)
     * or the grand total, optionally of one client / associate (0 = none). Country 0 is
     * "No Country". A trademark appears once per record counted, so a trademark filed twice
     * in the month is listed twice.
     *
     * @return array<int, array{
     *     ticket_id: int, trademark_name: string, aiptref: string, clientref: string, filing_no: string,
     *     country: string, client: string, associate: string, counted_as: string, from: ?string, date: string, date_label: string
     * }> ordered by date, then ticket
     */
    public function records(
        string $sheetKey,
        int $year,
        ?int $procedureId,
        ?int $month,
        ?int $countryId,
        ?int $clientId = null,
        ?int $associateId = null
    ): array {
        $found = $this->countedEntries($sheetKey, $year, $procedureId, $month, $countryId);

        if ($clientId !== null || $associateId !== null) {
            $parties = $this->ticketParties(array_column($found, 'ticket_id'));
            $found = array_values(array_filter($found, fn (array $entry) => ($clientId === null || $parties[$entry['ticket_id']]['client_id'] === $clientId)
                && ($associateId === null || $parties[$entry['ticket_id']]['associate_id'] === $associateId)));
        }

        return $this->describeRecords($found);
    }

    /**
     * Counts of a sheet by client and by associate, by the same rules as the sheet table
     * (the clients' totals and the associates' totals both add up to the sheet grand total).
     * Client / associate 0 is "No Client" / "No Associate".
     *
     * @return array{
     *     total: int,
     *     clients: array<int, array{id: int, name: string, months: array<int, int>, total: int, share: float, countries: int, trademarks: int}>,
     *     associates: array<int, array{id: int, name: string, months: array<int, int>, total: int, share: float, countries: int, trademarks: int}>
     * } rows ordered by total (largest first), then name
     */
    public function relations(string $sheetKey, int $year, ?int $procedureId): array
    {
        $found = $this->countedEntries($sheetKey, $year, $procedureId, null, null);
        $parties = $this->ticketParties(array_column($found, 'ticket_id'));

        $rows = ['client_id' => [], 'associate_id' => []];
        foreach ($found as $entry) {
            $party = $parties[$entry['ticket_id']];
            $month = (int) substr($entry['date'], 5, 2);
            foreach (array_keys($rows) as $field) {
                $id = $party[$field];
                $rows[$field][$id] ??= ['id' => $id, 'months' => array_fill_keys(array_keys(Layout::MONTHS), 0), 'total' => 0, 'countries' => [], 'trademarks' => []];
                $rows[$field][$id]['months'][$month]++;
                $rows[$field][$id]['total']++;
                $rows[$field][$id]['countries'][$party['country_id']] = true;
                $rows[$field][$id]['trademarks'][$entry['ticket_id']] = true;
            }
        }

        $total = count($found);
        $finish = function (array $rows, string $table, string $nameColumn, string $none) use ($total): array {
            $ids = array_filter(array_keys($rows));
            $names = $ids === [] ? [] : DB::table($table)->whereIn('id', $ids)->pluck($nameColumn, 'id')->all();
            $out = [];
            foreach ($rows as $id => $row) {
                $out[] = [
                    'id' => $id,
                    'name' => $this->partyName($id, $names, $none),
                    'months' => $row['months'],
                    'total' => $row['total'],
                    'share' => $total > 0 ? round($row['total'] * 100 / $total, 1) : 0.0,
                    'countries' => count($row['countries']),
                    'trademarks' => count($row['trademarks']),
                ];
            }
            usort($out, fn ($a, $b) => [$b['total'], mb_strtolower($a['name'])] <=> [$a['total'], mb_strtolower($b['name'])]);

            return $out;
        };

        return [
            'total' => $total,
            'clients' => $finish($rows['client_id'], 'clients', 'client_name', 'No Client'),
            'associates' => $finish($rows['associate_id'], 'associates', 'associate_name', 'No Associate'),
        ];
    }

    /**
     * Client, associate and country of each ticket (0 when missing).
     *
     * @param array<int, int> $ticketIds
     * @return array<int, array{client_id: int, associate_id: int, country_id: int}>
     */
    private function ticketParties(array $ticketIds): array
    {
        $parties = [];
        foreach (array_chunk(array_values(array_unique($ticketIds)), self::TICKET_CHUNK_SIZE) as $ids) {
            $rows = DB::table('trade_mark_tickets')->whereIn('id', $ids)->get(['id', 'client_id', 'associate_id', 'country_id']);
            foreach ($rows as $row) {
                $parties[(int) $row->id] = [
                    'client_id' => (int) $row->client_id,
                    'associate_id' => (int) $row->associate_id,
                    'country_id' => (int) $row->country_id,
                ];
            }
        }

        return $parties;
    }

    /**
     * The counted entries behind one number of a sheet (see records()), undescribed.
     *
     * @return array<int, array{ticket_id: int, procedure_id: ?int, from: ?int, date: string, date_label: string}>
     */
    private function countedEntries(string $sheetKey, int $year, ?int $procedureId, ?int $month, ?int $countryId): array
    {
        $this->assertSheetSelection($sheetKey, $procedureId);

        $sheet = Layout::sheets()[$sheetKey];
        [$from, $to] = $month === null
            ? $this->yearWindow($year)
            : [sprintf('%04d-%02d-01', $year, $month), Carbon::create($year, $month, 1)->addMonth()->format('Y-m-d')];
        $regionByCountry = Layout::regionByCountry();
        $onSheet = function (?int $ticketCountryId) use ($sheet, $regionByCountry, $countryId): bool {
            $key = $ticketCountryId ?? 0;

            return ($countryId === null || $countryId === $key)
                && in_array($regionByCountry[$key] ?? Layout::REGION_OTHER, $sheet['regions'], true);
        };

        $found = [];
        if (in_array($sheet['group'], [Layout::GROUP_FILING, Layout::GROUP_ALL], true)) {
            $dateExpr = $this->filingDateExpression();
            $rows = $this->filingTicketQuery($procedureId)
                ->whereRaw("{$dateExpr} >= ?", [$from])
                ->whereRaw("{$dateExpr} < ?", [$to])
                ->selectRaw("t.id, t.procedure_id, t.country_id, DATE({$dateExpr}) AS d")
                ->get();
            foreach ($rows as $row) {
                if (!$onSheet($row->country_id === null ? null : (int) $row->country_id)) {
                    continue;
                }
                $found[] = [
                    'ticket_id' => (int) $row->id,
                    'procedure_id' => (int) $row->procedure_id,
                    'from' => null,
                    'date' => (string) $row->d,
                    'date_label' => 'Filing Date',
                ];
            }
        }

        foreach ($this->filedActions() as $action) {
            if (
                $action['date'] >= $from && $action['date'] < $to
                && $this->procedureInGroup($action['procedure_id'], $sheet['group'])
                && ($procedureId === null || $action['procedure_id'] === $procedureId)
                && $onSheet($action['country_id'])
            ) {
                $found[] = [
                    'ticket_id' => $action['trademark_id'],
                    'procedure_id' => $action['procedure_id'],
                    'from' => $action['from'],
                    'date' => $action['date'],
                    'date_label' => 'Status Date (' . Layout::FILED_STATUS_NAME . ')',
                ];
            }
        }

        usort($found, fn ($a, $b) => [$a['date'], $a['ticket_id']] <=> [$b['date'], $b['ticket_id']]);

        return $found;
    }

    /**
     * @param array<int, array{ticket_id: int, procedure_id: ?int, from: ?int, date: string, date_label: string}> $found
     */
    private function describeRecords(array $found): array
    {
        $tickets = [];
        foreach (array_chunk(array_values(array_unique(array_column($found, 'ticket_id'))), self::TICKET_CHUNK_SIZE) as $ids) {
            $rows = DB::table('trade_mark_tickets')
                ->whereIn('id', $ids)
                ->get(['id', 'trademark_name', 'aiptref', 'clientref', 'filing_no', 'country_id', 'client_id', 'associate_id']);
            foreach ($rows as $row) {
                $tickets[(int) $row->id] = $row;
            }
        }

        $countries = DB::table('countries')
            ->whereIn('id', array_filter(array_unique(array_map(fn ($t) => (int) $t->country_id, $tickets))))
            ->get(['id', 'code', 'country_name'])
            ->mapWithKeys(fn ($c) => [(int) $c->id => trim((string) $c->country_name) ?: trim((string) $c->code)])
            ->all();
        $procedureIds = array_unique(array_filter(array_column($found, 'procedure_id')));
        $procedures = $procedureIds === [] ? [] : DB::table('procedures')->whereIn('id', $procedureIds)->pluck('procedure_name', 'id')->all();
        $statuses = DB::table('methodes')->pluck('_methode_name', 'id')->all();
        $clients = DB::table('clients')->whereIn('id', array_filter(array_unique(array_map(fn ($t) => (int) $t->client_id, $tickets))))->pluck('client_name', 'id')->all();
        $associates = DB::table('associates')->whereIn('id', array_filter(array_unique(array_map(fn ($t) => (int) $t->associate_id, $tickets))))->pluck('associate_name', 'id')->all();

        return array_map(function (array $record) use ($tickets, $countries, $procedures, $statuses, $clients, $associates) {
            $ticket = $tickets[$record['ticket_id']] ?? null;
            $countryId = $ticket === null ? null : (int) $ticket->country_id;
            $countedAs = $record['procedure_id'] === null
                ? 'No procedure'
                : ($this->cleanName($procedures[$record['procedure_id']] ?? null) ?: 'Procedure #' . $record['procedure_id']);

            return [
                'ticket_id' => $record['ticket_id'],
                'trademark_name' => $this->cleanName($ticket->trademark_name ?? null),
                'aiptref' => trim((string) ($ticket->aiptref ?? '')),
                'clientref' => trim((string) ($ticket->clientref ?? '')),
                'filing_no' => trim((string) ($ticket->filing_no ?? '')),
                'country' => $countryId ? ($countries[$countryId] ?? 'Country #' . $countryId) : 'No Country',
                'client' => $this->partyName($ticket->client_id ?? null, $clients, 'No Client'),
                'associate' => $this->partyName($ticket->associate_id ?? null, $associates, 'No Associate'),
                'counted_as' => $countedAs,
                'from' => $record['from'] === null ? null : ($this->cleanName($statuses[$record['from']] ?? null) ?: '#' . $record['from']),
                'date' => substr($record['date'], 0, 10),
                'date_label' => $record['date_label'],
            ];
        }, $found);
    }

    private function partyName(mixed $id, array $names, string $none): string
    {
        $id = (int) $id;

        return $id === 0 ? $none : ($this->cleanName($names[$id] ?? null) ?: '#' . $id);
    }

    /**
     * Years that contain data, most recent first; always includes the current year.
     *
     * @return array<int, int>
     */
    public function availableYears(): array
    {
        $currentYear = (int) now()->year;
        $lastYear = $currentYear + Layout::FUTURE_YEARS;

        $years = DB::query()
            ->fromSub($this->filingTicketQuery(null)->selectRaw('YEAR(' . $this->filingDateExpression() . ') AS y'), 'd')
            ->whereNotNull('y')
            ->whereBetween('y', [Layout::MIN_YEAR, $lastYear])
            ->distinct()
            ->pluck('y')
            ->map(fn ($y) => (int) $y)
            ->all();

        foreach ($this->filedActions() as $action) {
            $year = (int) substr($action['date'], 0, 4);
            if ($year >= Layout::MIN_YEAR && $year <= $lastYear) {
                $years[] = $year;
            }
        }

        $years[] = $currentYear;
        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /**
     * Raw counts for the years fromYear..toYear (inclusive), keyed by the trademark's procedure:
     * filings on their Filing Date, every other procedure on its Filed Status Dates.
     *
     * @return array<int, array{procedure_id: ?int, country_id: ?int, year: int, month: int, n: int}>
     */
    private function aggregate(int $fromYear, int $toYear, ?int $procedureId): array
    {
        $from = $this->yearWindow($fromYear)[0];
        $to = $this->yearWindow($toYear)[1];
        $cells = [];

        if ($procedureId === null || $this->groupOfProcedure($procedureId) === Layout::GROUP_FILING) {
            $dateExpr = $this->filingDateExpression();
            $cells = $this->filingTicketQuery($procedureId)
                ->whereRaw("{$dateExpr} >= ?", [$from])
                ->whereRaw("{$dateExpr} < ?", [$to])
                ->selectRaw("t.procedure_id, t.country_id, YEAR({$dateExpr}) AS y, MONTH({$dateExpr}) AS m, COUNT(*) AS n")
                ->groupBy('t.procedure_id', 't.country_id', DB::raw("YEAR({$dateExpr})"), DB::raw("MONTH({$dateExpr})"))
                ->get()
                ->map(fn ($r) => [
                    'procedure_id' => $r->procedure_id === null ? null : (int) $r->procedure_id,
                    'country_id' => $r->country_id === null ? null : (int) $r->country_id,
                    'year' => (int) $r->y,
                    'month' => (int) $r->m,
                    'n' => (int) $r->n,
                ])
                ->all();
        }

        $records = [];
        foreach ($this->filedActions() as $action) {
            if (
                $action['date'] >= $from && $action['date'] < $to
                && ($procedureId === null || $action['procedure_id'] === $procedureId)
            ) {
                $records[] = [$action['procedure_id'], $action['country_id'], $action['date']];
            }
        }

        return array_merge($cells, $this->countCells($records));
    }

    /**
     * @param array<int, array{0: ?int, 1: ?int, 2: string}> $records [procedure_id, country_id, date]
     * @return array<int, array{procedure_id: ?int, country_id: ?int, year: int, month: int, n: int}>
     */
    private function countCells(array $records): array
    {
        $cells = [];
        foreach ($records as [$procedureId, $countryId, $date]) {
            $year = (int) substr($date, 0, 4);
            $month = (int) substr($date, 5, 2);
            $key = ($procedureId ?? '') . '|' . ($countryId ?? '') . '|' . $year . '|' . $month;
            $cells[$key] ??= ['procedure_id' => $procedureId, 'country_id' => $countryId, 'year' => $year, 'month' => $month, 'n' => 0];
            $cells[$key]['n']++;
        }

        return array_values($cells);
    }

    /**
     * Every change to "Filed" of every included renewal / other-procedure trademark, dated by
     * its Status Date (the date shown in the Actions Timeline and edited in Details). The
     * several log rows one save writes are one change; a trademark filed again in a separate
     * save counts again. Filing trademarks are counted on their Filing Date instead.
     *
     * @return array<int, array{trademark_id: int, procedure_id: ?int, from: ?int, country_id: ?int, date: string}>
     */
    private function filedActions(): array
    {
        if ($this->filedActions !== null) {
            return $this->filedActions;
        }

        $filedIds = $this->filedStatusIds();
        $filingIds = $this->procedureGroupIds()[Layout::GROUP_FILING];
        $tickets = [];
        $rows = DB::table('trade_mark_tickets')
            ->whereNull('deleted_at')
            ->whereIn('approval_status', self::INCLUDED_APPROVAL_STATUSES)
            ->get(['id', 'procedure_id', 'country_id']);
        foreach ($rows as $row) {
            if ($row->procedure_id === null || !isset($filingIds[(int) $row->procedure_id])) {
                $tickets[(int) $row->id] = $row;
            }
        }

        $actions = [];
        if ($filedIds === []) {
            return $this->filedActions = $actions;
        }
        foreach (array_chunk(array_keys($tickets), self::TICKET_CHUNK_SIZE) as $ticketIds) {
            $logs = DB::table('trademark_change_logs')
                ->whereIn('trademark_id', $ticketIds)
                ->whereIn('new_methode_id', $filedIds)
                ->whereRaw('NOT (old_methode_id <=> new_methode_id)')
                ->get(['id', 'trademark_id', 'field_name', 'old_methode_id', 'new_methode_id', 'effective_at', 'changed_by', 'created_at', 'updated_at']);

            foreach (TrademarkChangeEventGrouper::group($logs, TrademarkChangeEventGrouper::FIELD_STATUS) as $event) {
                if ((int) substr($event['done_at'], 0, 4) < self::MIN_VALID_YEAR) {
                    continue;
                }
                $ticket = $tickets[$event['trademark_id']];
                $actions[] = [
                    'trademark_id' => (int) $event['trademark_id'],
                    'procedure_id' => $ticket->procedure_id === null ? null : (int) $ticket->procedure_id,
                    'from' => $event['from'],
                    'country_id' => $ticket->country_id === null ? null : (int) $ticket->country_id,
                    'date' => $event['done_at'],
                ];
            }
        }

        return $this->filedActions = $actions;
    }

    /**
     * Methode IDs named "Filed" (names are typed by hand, so matched trimmed and case-insensitively).
     *
     * @return array<int, int>
     */
    private function filedStatusIds(): array
    {
        $wanted = mb_strtolower(Layout::FILED_STATUS_NAME);

        return DB::table('methodes')->get(['id', '_methode_name'])
            ->filter(fn ($methode) => mb_strtolower($this->cleanName($methode->_methode_name)) === $wanted)
            ->map(fn ($methode) => (int) $methode->id)
            ->values()
            ->all();
    }

    /** Trimmed, with inner whitespace collapsed (names are typed by hand and vary in spacing). */
    private function cleanName(?string $name): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $name));
    }

    /**
     * Included filing tickets, as alias `t`.
     */
    private function filingTicketQuery(?int $procedureId): Builder
    {
        return DB::table('trade_mark_tickets as t')
            ->whereNull('t.deleted_at')
            ->whereIn('t.approval_status', self::INCLUDED_APPROVAL_STATUSES)
            ->whereIn('t.procedure_id', array_keys($this->procedureGroupIds()[Layout::GROUP_FILING]))
            ->when($procedureId !== null, fn (Builder $query) => $query->where('t.procedure_id', $procedureId));
    }

    /**
     * The Filing Date; zero dates and typos such as year 0001 are treated as missing.
     */
    private function filingDateExpression(): string
    {
        return 'IF(YEAR(t.filing_date) < ' . self::MIN_VALID_YEAR . ', NULL, t.filing_date)';
    }

    private function assemble(
        string $sheetKey,
        int $year,
        ?int $procedureId,
        array $cells,
        array $notices,
        bool $hideEmpty
    ): array {
        $sheet = Layout::sheets()[$sheetKey];
        $regions = Layout::regions();
        $regionByCountry = Layout::regionByCountry();
        $regionLabels = Layout::regionLabels();

        $matrix = [];
        $otherCountryIds = [];
        $outsideRegions = [];
        foreach ($cells as $cell) {
            if ($cell['year'] !== $year || !$this->procedureInGroup($cell['procedure_id'], $sheet['group'])) {
                continue;
            }
            if ($cell['month'] < 1 || $cell['month'] > 12) {
                continue;
            }

            $countryKey = $cell['country_id'] ?? 0;
            $region = $regionByCountry[$countryKey] ?? Layout::REGION_OTHER;

            if (!in_array($region, $sheet['regions'], true)) {
                $outsideRegions[$region] = ($outsideRegions[$region] ?? 0) + $cell['n'];
                continue;
            }
            if ($region === Layout::REGION_OTHER) {
                $otherCountryIds[$countryKey] = true;
            }

            $matrix[$countryKey][$cell['month']] = ($matrix[$countryKey][$cell['month']] ?? 0) + $cell['n'];
        }

        $otherLabels = $this->otherCountryLabels(array_keys($otherCountryIds));

        $groups = [];
        foreach ($sheet['regions'] as $region) {
            $columns = $region === Layout::REGION_OTHER ? $otherLabels : ($regions[$region] ?? []);
            $groupColumns = [];
            foreach ($columns as $countryId => $label) {
                $monthly = [];
                foreach (Layout::MONTHS as $m => $monthName) {
                    $monthly[$m] = $matrix[$countryId][$m] ?? 0;
                }
                $total = array_sum($monthly);
                if ($hideEmpty && $total === 0) {
                    continue;
                }
                $groupColumns[] = [
                    'country_id' => $countryId,
                    'label' => $label,
                    'months' => $monthly,
                    'total' => $total,
                ];
            }
            if ($groupColumns === [] && ($hideEmpty || $region === Layout::REGION_OTHER)) {
                continue;
            }
            $groups[] = [
                'key' => $region,
                'label' => $regionLabels[$region],
                'columns' => $groupColumns,
            ];
        }

        $rowTotals = array_fill_keys(array_keys(Layout::MONTHS), 0);
        $grandTotal = 0;
        foreach ($groups as $group) {
            foreach ($group['columns'] as $column) {
                foreach ($column['months'] as $m => $n) {
                    $rowTotals[$m] += $n;
                }
                $grandTotal += $column['total'];
            }
        }

        $sheetNotices = [];
        foreach ($notices as $notice) {
            $noticeGroup = $notice['group'] ?? null;
            unset($notice['group']);
            if ($noticeGroup === null || $sheet['group'] === Layout::GROUP_ALL || $noticeGroup === $sheet['group']) {
                $sheetNotices[] = $notice;
            }
        }
        foreach ($outsideRegions as $region => $count) {
            if ($region === Layout::REGION_OTHER) {
                $sheetNotices[] = [
                    'level' => 'info',
                    'text' => number_format($count) . ' record(s) in countries outside the fixed Local / International / Africa lists are not on this sheet; they appear under "Other" on the General, Renewal and Other Procedures sheets.',
                ];
            }
        }

        $dateRule = Layout::dateRule();

        return [
            'sheet_key' => $sheetKey,
            'sheet_label' => $sheet['label'],
            'title' => $sheet['title'] . ' - ' . $year,
            'year' => $year,
            'date_label' => $dateRule['label'],
            'date_description' => $dateRule['description'],
            'unit' => $dateRule['unit'],
            'group' => $sheet['group'],
            'group_label' => Layout::groupLabels()[$sheet['group']],
            'procedure_id' => $procedureId,
            'procedure_label' => $procedureId !== null ? $this->procedureName($procedureId) : null,
            'groups' => $groups,
            'row_totals' => $rowTotals,
            'grand_total' => $grandTotal,
            'elapsed_months' => $this->lastElapsedMonth($year),
            'notices' => $sheetNotices,
            'generated_at' => now(),
        ];
    }

    /**
     * Data-quality notices for one year, each tagged with the procedure group it concerns
     * so a sheet only shows its own.
     */
    private function notices(int $year, ?int $procedureId): array
    {
        [$from, $to] = $this->yearWindow($year);
        $afterToday = max($from, Carbon::tomorrow()->toDateString());
        $hasFuture = $afterToday < $to;
        $filed = Layout::FILED_STATUS_NAME;

        $notices = [];
        $add = function (string $level, string $group, string $text) use (&$notices): void {
            $notices[] = ['level' => $level, 'group' => $group, 'text' => $text];
        };

        $dateExpr = $this->filingDateExpression();
        if (($undated = $this->filingTicketQuery($procedureId)->whereRaw("{$dateExpr} IS NULL")->count()) > 0) {
            $add('warning', Layout::GROUP_FILING, number_format($undated) . ' filing trademark(s) have no Filing Date (usually not filed yet) and are not counted in any year.');
        }
        $future = $hasFuture ? $this->filingTicketQuery($procedureId)->whereRaw("{$dateExpr} >= ? AND {$dateExpr} < ?", [$afterToday, $to])->count() : 0;
        if ($future > 0) {
            $add('warning', Layout::GROUP_FILING, number_format($future) . ' filing trademark(s) have a Filing Date after today. Check them for data-entry errors.');
        }

        $filedTickets = [];
        $futureFiled = [Layout::GROUP_RENEWAL => 0, Layout::GROUP_OTHER => 0];
        foreach ($this->filedActions() as $action) {
            if ($procedureId !== null && $action['procedure_id'] !== $procedureId) {
                continue;
            }
            $filedTickets[$action['trademark_id']] = true;
            if ($hasFuture && $action['date'] >= $afterToday && $action['date'] < $to) {
                $futureFiled[$this->groupOfProcedure($action['procedure_id'])]++;
            }
        }
        $neverFiled = [Layout::GROUP_RENEWAL => 0, Layout::GROUP_OTHER => 0];
        $tickets = DB::table('trade_mark_tickets')
            ->whereNull('deleted_at')
            ->whereIn('approval_status', self::INCLUDED_APPROVAL_STATUSES)
            ->when($procedureId !== null, fn (Builder $query) => $query->where('procedure_id', $procedureId))
            ->get(['id', 'procedure_id']);
        foreach ($tickets as $ticket) {
            $group = $this->groupOfProcedure($ticket->procedure_id === null ? null : (int) $ticket->procedure_id);
            if ($group !== Layout::GROUP_FILING && !isset($filedTickets[(int) $ticket->id])) {
                $neverFiled[$group]++;
            }
        }

        $firstLog = $this->firstStatusLogAt();
        foreach ([Layout::GROUP_RENEWAL => 'renewal', Layout::GROUP_OTHER => 'other-procedure'] as $group => $noun) {
            $add('info', $group, ucfirst($noun) . ' trademarks are counted in the month of the Status Date of their change to "' . $filed . '", as shown in the trademark Details and Actions Timeline. A trademark set to "' . $filed . '" again in a separate save is counted again.');
            if ($neverFiled[$group] > 0) {
                $add('warning', $group, number_format($neverFiled[$group]) . ' ' . $noun . ' trademark(s) have never been set to "' . $filed . '" and are not counted in any year.');
            }
            if ($firstLog !== null) {
                $add('info', $group, 'Status changes are recorded from ' . Carbon::parse($firstLog)->format('d M Y') . '. Earlier months only include Status Dates entered afterwards.');
            }
            if ($futureFiled[$group] > 0) {
                $add('warning', $group, number_format($futureFiled[$group]) . ' ' . $noun . ' "' . $filed . '" Status Date(s) are after today. Check them for data-entry errors.');
            }
        }

        $add('info', Layout::GROUP_ALL, 'This sheet adds filings (on their Filing Date) and renewals and other procedures (on their "' . $filed . '" Status Date).');

        return $notices;
    }

    /**
     * First moment the sheet has complete records for: status changes are only logged from
     * the first status log; Filing Dates have no such limit.
     */
    private function coverageStart(string $sheetGroup): ?string
    {
        if (!in_array($sheetGroup, [Layout::GROUP_RENEWAL, Layout::GROUP_OTHER], true)) {
            return null;
        }
        $first = $this->firstStatusLogAt();

        return $first === null ? null : Carbon::parse($first)->format('Y-m-d H:i:s');
    }

    private function firstStatusLogAt(): ?string
    {
        return DB::table('trademark_change_logs')
            ->where('field_name', 'methode_id')
            ->where(fn ($q) => $q->whereNotNull('new_methode_id')->orWhereNotNull('old_methode_id'))
            ->min('created_at');
    }

    /**
     * Date of the latest trademark activity up to today (Y-m-d), or null when there is none.
     * Data imported from a backup or a lagging sync can stop well before today.
     */
    private function dataThrough(): ?string
    {
        $now = now()->format('Y-m-d H:i:s');
        $latest = array_filter([
            DB::table('trade_mark_tickets')->where('created_at', '<=', $now)->max('created_at'),
            DB::table('trade_mark_tickets')->where('updated_at', '<=', $now)->max('updated_at'),
            DB::table('trademark_change_logs')->where('created_at', '<=', $now)->max('created_at'),
        ], fn ($value) => $value !== null && (int) substr((string) $value, 0, 4) > 0);

        return $latest === [] ? null : substr((string) max($latest), 0, 10);
    }

    private function assertSheetSelection(string $sheetKey, ?int $procedureId): void
    {
        if (!isset(Layout::sheets()[$sheetKey])) {
            throw new InvalidArgumentException("Unknown statistics sheet [{$sheetKey}].");
        }

        $group = Layout::sheets()[$sheetKey]['group'];
        if ($procedureId !== null && $group !== Layout::GROUP_ALL && $this->groupOfProcedure($procedureId) !== $group) {
            throw new InvalidArgumentException('The selected procedure does not belong to this sheet.');
        }
    }

    private function procedureInGroup(?int $procedureId, string $group): bool
    {
        return $group === Layout::GROUP_ALL || $this->groupOfProcedure($procedureId) === $group;
    }

    private function groupOfProcedure(?int $procedureId): string
    {
        $ids = $this->procedureGroupIds();
        if ($procedureId !== null && isset($ids[Layout::GROUP_FILING][$procedureId])) {
            return Layout::GROUP_FILING;
        }
        if ($procedureId !== null && isset($ids[Layout::GROUP_RENEWAL][$procedureId])) {
            return Layout::GROUP_RENEWAL;
        }

        return Layout::GROUP_OTHER;
    }

    /**
     * Procedure IDs per named group, matched on trimmed name and including
     * soft-deleted procedures that tickets may still reference.
     *
     * @return array<string, array<int, true>>
     */
    private function procedureGroupIds(): array
    {
        if ($this->procedureGroupIds !== null) {
            return $this->procedureGroupIds;
        }

        $names = [
            Layout::GROUP_FILING => mb_strtolower(Layout::PROCEDURE_FILING_NAME),
            Layout::GROUP_RENEWAL => mb_strtolower(Layout::PROCEDURE_RENEWAL_NAME),
        ];

        $groups = [Layout::GROUP_FILING => [], Layout::GROUP_RENEWAL => []];
        foreach (DB::table('procedures')->get(['id', 'procedure_name']) as $procedure) {
            $name = mb_strtolower($this->cleanName($procedure->procedure_name));
            foreach ($names as $group => $wanted) {
                if ($name === $wanted) {
                    $groups[$group][(int) $procedure->id] = true;
                }
            }
        }

        return $this->procedureGroupIds = $groups;
    }

    /**
     * Full country names, used to recognise countries in assistant questions.
     *
     * @param array<int, int|null> $countryIds
     * @return array<int, string>
     */
    public function countryNames(array $countryIds): array
    {
        $ids = array_values(array_filter($countryIds));
        if ($ids === []) {
            return [];
        }

        return DB::table('countries')->whereIn('id', $ids)->pluck('country_name', 'id')
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->all();
    }

    /**
     * Column labels for countries outside the fixed layout, ordered by label.
     *
     * @param array<int, int> $countryIds
     * @return array<int, string>
     */
    private function otherCountryLabels(array $countryIds): array
    {
        if ($countryIds === []) {
            return [];
        }

        $labels = [];
        $rows = DB::table('countries')->whereIn('id', array_filter($countryIds))->get(['id', 'code', 'country_name']);
        foreach ($rows as $row) {
            $code = trim((string) $row->code);
            $labels[(int) $row->id] = $code !== '' ? $code : trim((string) $row->country_name);
        }
        foreach ($countryIds as $countryId) {
            if (!isset($labels[$countryId])) {
                $labels[$countryId] = $countryId === 0 ? 'No Country' : 'Country #' . $countryId;
            }
        }

        asort($labels, SORT_NATURAL | SORT_FLAG_CASE);

        return $labels;
    }

    /**
     * Last month of the year that has started (12 for past years, 0 for future years).
     */
    private function lastElapsedMonth(int $year): int
    {
        $now = now();
        if ($year < $now->year) {
            return 12;
        }
        if ($year > $now->year) {
            return 0;
        }

        return (int) $now->month;
    }

    /**
     * @return array{0: string, 1: string} [from inclusive, to exclusive] as Y-m-d
     */
    private function yearWindow(int $year): array
    {
        return [sprintf('%04d-01-01', $year), sprintf('%04d-01-01', $year + 1)];
    }
}
