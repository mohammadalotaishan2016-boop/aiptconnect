<?php

namespace Modules\TradeMarks\Http\Controllers;

use App\Exports\TrademarkStatisticsExport;
use App\Exports\TrademarkStatisticsRelationsExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Modules\TradeMarks\Services\Statistics\TrademarkStatisticsAssistant;
use Modules\TradeMarks\Services\Statistics\TrademarkStatisticsService;
use Modules\TradeMarks\Services\Statistics\TrademarkStatisticsSummary;
use Modules\TradeMarks\Support\TrademarkStatisticsLayout as Layout;

class TrademarkStatisticsController extends Controller
{
    private const RECORDS_PER_PAGE = 50;

    /** Country columns that fit across one A3 landscape page; wider sheets continue on the next page. */
    private const PDF_COLUMNS_PER_PAGE = 40;

    /** The service caches per-request data, so each action gets a fresh instance. */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:trademark-statistics-view|trademark-statistics-export', ['only' => ['index', 'records', 'relations', 'assistant']]);
        $this->middleware('permission:trademark-statistics-export', ['only' => ['export', 'relationsExport']]);
    }

    public function index(Request $request, TrademarkStatisticsService $statistics)
    {
        $filters = $this->filters($request, $statistics);

        $dashboard = $statistics->buildDashboard(
            $filters['sheet'],
            $filters['year'],
            $filters['procedure'],
            $filters['hide_empty']
        );

        $assistant = $this->assistantFor($dashboard, $statistics);

        return view('trademarks::statistics.index', [
            'report' => $dashboard['report'],
            'charts' => $dashboard['charts'],
            'assistantSuggestions' => $assistant->suggestions(),
            'assistantAi' => $assistant->isAiEnabled(),
            'filters' => $filters,
            'sheets' => Layout::sheets(),
            'exportSheets' => Layout::exportSheetKeys(),
            'years' => $statistics->availableYears(),
            'procedures' => $statistics->proceduresForSheet($filters['sheet']),
            'months' => Layout::MONTHS,
        ]);
    }

    /**
     * The trademarks behind one number of the sheet table.
     */
    public function records(Request $request, TrademarkStatisticsService $statistics)
    {
        $filters = $this->filters($request, $statistics);
        $cell = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'country' => ['nullable', 'integer', 'min:0'],
            'client' => ['nullable', 'integer', 'min:0'],
            'associate' => ['nullable', 'integer', 'min:0'],
        ]);
        $month = isset($cell['month']) ? (int) $cell['month'] : null;
        $country = isset($cell['country']) ? (int) $cell['country'] : null;
        $client = isset($cell['client']) ? (int) $cell['client'] : null;
        $associate = isset($cell['associate']) ? (int) $cell['associate'] : null;

        $records = $statistics->records($filters['sheet'], $filters['year'], $filters['procedure'], $month, $country, $client, $associate);

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            array_slice($records, ($page - 1) * self::RECORDS_PER_PAGE, self::RECORDS_PER_PAGE),
            count($records),
            self::RECORDS_PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $countryLabel = null;
        if ($country !== null) {
            $countryLabel = $country === 0 ? 'No Country' : ($statistics->countryNames([$country])[$country] ?? 'Country #' . $country);
        }

        return view('trademarks::statistics.records', [
            'records' => $paginator,
            'filters' => $filters,
            'sheet' => Layout::sheets()[$filters['sheet']],
            'procedureLabel' => $filters['procedure'] !== null ? $statistics->procedureName($filters['procedure']) : null,
            'monthLabel' => $month !== null ? Layout::MONTHS[$month] : null,
            'countryLabel' => $countryLabel,
            'partyLabel' => $this->partyLabel($client, $associate),
            'fromRelations' => $request->boolean('from_relations'),
        ]);
    }

    /** "Client: X" / "Associate: Y" heading of a records list opened from the clients & associates page. */
    private function partyLabel(?int $client, ?int $associate): ?string
    {
        $parts = [];
        foreach ([['Client', 'clients', 'client_name', $client], ['Associate', 'associates', 'associate_name', $associate]] as [$label, $table, $column, $id]) {
            if ($id === null) {
                continue;
            }
            $name = $id === 0 ? 'None' : (trim((string) DB::table($table)->where('id', $id)->value($column)) ?: '#' . $id);
            $parts[] = $label . ': ' . $name;
        }

        return $parts === [] ? null : implode(' · ', $parts);
    }

    public function assistant(Request $request, TrademarkStatisticsService $statistics)
    {
        $filters = $this->filters($request, $statistics);
        $input = $request->validate([
            'message' => ['required', 'string', 'max:' . TrademarkStatisticsAssistant::MAX_QUESTION_LENGTH],
            'history' => ['nullable', 'array', 'max:' . TrademarkStatisticsAssistant::MAX_HISTORY_MESSAGES * 2],
            'history.*.role' => ['required', Rule::in(['user', 'assistant'])],
            'history.*.content' => ['required', 'string', 'max:4000'],
        ]);

        $dashboard = $statistics->buildDashboard(
            $filters['sheet'],
            $filters['year'],
            $filters['procedure'],
            $filters['hide_empty']
        );
        $answer = $this->assistantFor($dashboard, $statistics)->answer($input['message'], $input['history'] ?? []);

        Log::info('trademarks.statistics.assistant', [
            'user_id' => auth()->id(),
            'filters' => $filters,
            'source' => $answer['source'],
            'question_length' => mb_strlen($input['message']),
        ]);

        return response()->json($answer);
    }

    public function export(Request $request, TrademarkStatisticsService $statistics)
    {
        $filters = $this->filters($request, $statistics);
        $scope = $request->input('scope') === 'sheet' ? 'sheet' : 'workbook';
        $format = $request->input('format') === 'pdf' ? 'pdf' : 'xlsx';

        if ($scope === 'sheet') {
            abort_unless(in_array($filters['sheet'], Layout::exportSheetKeys(), true), 404);
            $sheetKeys = [$filters['sheet']];
            $procedure = $filters['procedure'];
            $name = Layout::sheets()[$filters['sheet']]['label'];
        } else {
            $sheetKeys = Layout::exportSheetKeys();
            $procedure = null;
            $name = 'Workbook';
        }

        $reports = [];
        $summaries = [];
        foreach ($sheetKeys as $sheetKey) {
            $dashboard = $statistics->buildDashboard($sheetKey, $filters['year'], $procedure, $filters['hide_empty']);
            $reports[] = $dashboard['report'];
            $summaries[] = TrademarkStatisticsSummary::build(
                $dashboard['report'],
                $dashboard['charts'],
                $statistics->relations($sheetKey, $filters['year'], $procedure)
            );
        }

        Log::info('trademarks.statistics.export', [
            'user_id' => auth()->id(),
            'scope' => $scope,
            'format' => $format,
            'filters' => $filters,
        ]);

        $filename = sprintf(
            'TM_Statistics_%s_%d_%s_%s.%s',
            $this->filenamePart($name),
            $filters['year'],
            $this->filenamePart(Layout::dateRule()['label']),
            now()->format('Ymd_His'),
            $format
        );

        if ($format === 'pdf') {
            return Pdf::loadView('trademarks::statistics.pdf', [
                'reports' => $reports,
                'summaries' => $summaries,
                'months' => Layout::MONTHS,
                'columnsPerPage' => self::PDF_COLUMNS_PER_PAGE,
            ])->setPaper('a3', 'landscape')->download($filename);
        }

        return Excel::download(new TrademarkStatisticsExport($reports, $summaries), $filename);
    }

    /**
     * Counts of the selected sheet by client and by associate.
     */
    public function relations(Request $request, TrademarkStatisticsService $statistics)
    {
        $filters = $this->filters($request, $statistics);

        return view('trademarks::statistics.relations', [
            'relations' => $statistics->relations($filters['sheet'], $filters['year'], $filters['procedure']),
            'context' => $this->relationsContext($filters, $statistics),
            'filters' => $filters,
            'sheets' => Layout::sheets(),
            'years' => $statistics->availableYears(),
            'procedures' => $statistics->proceduresForSheet($filters['sheet']),
            'months' => Layout::MONTHS,
        ]);
    }

    public function relationsExport(Request $request, TrademarkStatisticsService $statistics)
    {
        $filters = $this->filters($request, $statistics);
        $format = $request->input('format') === 'pdf' ? 'pdf' : 'xlsx';
        $relations = $statistics->relations($filters['sheet'], $filters['year'], $filters['procedure']);
        $context = $this->relationsContext($filters, $statistics);

        Log::info('trademarks.statistics.relations_export', [
            'user_id' => auth()->id(),
            'format' => $format,
            'filters' => $filters,
        ]);

        $filename = sprintf(
            'TM_Statistics_Clients_Associates_%s_%d_%s.%s',
            $this->filenamePart($context['sheet_label']),
            $filters['year'],
            now()->format('Ymd_His'),
            $format
        );

        if ($format === 'pdf') {
            return Pdf::loadView('trademarks::statistics.relations-pdf', [
                'relations' => $relations,
                'context' => $context,
                'months' => Layout::MONTHS,
            ])->setPaper('a4', 'landscape')->download($filename);
        }

        return Excel::download(new TrademarkStatisticsRelationsExport($relations, $context), $filename);
    }

    /**
     * @return array{sheet_label: string, date_label: string, procedure_label: string, year: int, elapsed_months: int, generated_at: \Illuminate\Support\Carbon}
     */
    private function relationsContext(array $filters, TrademarkStatisticsService $statistics): array
    {
        $sheet = Layout::sheets()[$filters['sheet']];
        $currentYear = (int) now()->year;

        return [
            'sheet_label' => $sheet['label'],
            'date_label' => Layout::dateRule()['label'],
            'procedure_label' => $filters['procedure'] !== null
                ? ($statistics->procedureName($filters['procedure']) ?? 'Procedure #' . $filters['procedure'])
                : Layout::groupLabels()[$sheet['group']],
            'year' => $filters['year'],
            'elapsed_months' => $filters['year'] < $currentYear ? 12 : ($filters['year'] > $currentYear ? 0 : (int) now()->month),
            'generated_at' => now(),
        ];
    }

    /** "Filing / Renewal / Status Date" => "Filing_Renewal_Status_Date" (download names cannot contain "/"). */
    private function filenamePart(string $label): string
    {
        return trim(preg_replace('/[^A-Za-z0-9]+/', '_', $label), '_');
    }

    private function assistantFor(array $dashboard, TrademarkStatisticsService $statistics): TrademarkStatisticsAssistant
    {
        return new TrademarkStatisticsAssistant(
            $dashboard['report'],
            $dashboard['charts'],
            $statistics->countryNames(array_column($dashboard['charts']['countries'], 'country_id'))
        );
    }

    /**
     * @return array{sheet: string, year: int, procedure: ?int, hide_empty: bool}
     */
    private function filters(Request $request, TrademarkStatisticsService $statistics): array
    {
        $currentYear = (int) now()->year;

        $validated = $request->validate([
            'sheet' => ['nullable', Rule::in(array_keys(Layout::sheets()))],
            'year' => ['nullable', 'integer', 'min:' . Layout::MIN_YEAR, 'max:' . ($currentYear + Layout::FUTURE_YEARS)],
            'procedure' => ['nullable', 'integer', 'min:1'],
            'hide_empty' => ['nullable', 'boolean'],
        ]);

        $sheet = $validated['sheet'] ?? 'general';
        $procedure = isset($validated['procedure']) ? (int) $validated['procedure'] : null;
        if ($procedure !== null && !array_key_exists($procedure, $statistics->proceduresForSheet($sheet))) {
            $procedure = null;
        }

        return [
            'sheet' => $sheet,
            'year' => (int) ($validated['year'] ?? $currentYear),
            'procedure' => $procedure,
            'hide_empty' => (bool) ($validated['hide_empty'] ?? true),
        ];
    }
}
