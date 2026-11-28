<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Response;
use Modules\Accounting\Entities\Statement;
use Modules\Accounting\Entities\Client;
use App\Models\Country;
use Modules\Accounting\Entities\Attachment;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Http\JsonResponse;
use Barryvdh\DomPDF\Facade\Pdf;


class StatementController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.statements.view', ['only' => [
            'index', 'show', 'getClient', 'getCountry', 'getStatementLines', 'getAttachments',
        ]]);
        $this->middleware('permission:accounting.statements.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.statements.edit', ['only' => ['edit', 'update', 'attachAttachment']]);
        $this->middleware('permission:accounting.statements.delete', ['only' => ['destroy']]);
        $this->middleware('permission:accounting.statements.export', ['only' => ['exportExcel', 'exportATB', 'exportATB_PDF']]);
    }

    private function excelSafeTitle(string $title, string $fallback = 'Statement'): string
    {
        $title = trim($title);
        if ($title === '') {
            return $fallback;
        }

        // Excel worksheet title constraints: max 31 chars, no: : \ / ? * [ ]
        $title = preg_replace('/[:\\\\\\/\\?\\*\\[\\]]+/', ' ', $title) ?? $fallback;
        $title = preg_replace('/\\s+/', ' ', $title) ?? $fallback;
        $title = trim($title);
        if ($title === '') {
            return $fallback;
        }

        return mb_substr($title, 0, 31);
    }

    private function safeDownloadBasename(string $name, string $fallback = 'statement'): string
    {
        $name = trim($name);
        if ($name === '') {
            $name = $fallback;
        }

        // Keep letters, numbers, spaces, dots, underscores, hyphens.
        $name = preg_replace('/[^\\pL\\pN\\s._-]+/u', '', $name) ?? $fallback;
        $name = preg_replace('/\\s+/', ' ', $name) ?? $fallback;
        $name = trim($name, " ._-");
        if ($name === '') {
            $name = $fallback;
        }

        // Avoid overly long file names.
        return mb_substr($name, 0, 60);
    }

    /** @var string[] */
    private const STATEMENT_EXPORT_COLUMN_KEYS = [
        'line_no',
        'invoice_date',
        'invoice_no',
        'filing_no',
        'particulars',
        'official_fees',
        'attorney_fees',
        'debit',
        'credit',
        'balance',
        'balance_sar',
        'official_fees_usd',
        'attorney_fees_usd',
        'debit_usd',
        'credit_usd',
        'balance_usd',
        'client_ref',
        'remarks',
    ];

    /** Default column order: standard Excel export */
    private const STATEMENT_EXPORT_DEFAULT_SIMPLE = [
        'line_no', 'invoice_date', 'invoice_no', 'filing_no', 'particulars',
        'debit', 'credit', 'balance', 'balance_sar', 'official_fees', 'attorney_fees',
        'official_fees_usd', 'attorney_fees_usd', 'debit_usd', 'credit_usd', 'balance_usd',
        'client_ref', 'remarks',
    ];

    /** Default column order: Client ATB Excel */
    private const STATEMENT_EXPORT_DEFAULT_ATB = [
        'line_no', 'invoice_date', 'invoice_no', 'filing_no', 'particulars',
        'official_fees', 'attorney_fees', 'debit', 'credit', 'balance', 'balance_sar',
        'official_fees_usd', 'attorney_fees_usd', 'debit_usd', 'credit_usd', 'balance_usd',
        'client_ref', 'remarks',
    ];

    /**
     * Labels for statement line Excel exports (used in view + exports).
     *
     * @return array<string, string>
     */
    public static function statementExportColumnLabels(): array
    {
        return [
            'line_no' => '#',
            'invoice_date' => 'Invoice Date',
            'invoice_no' => 'Invoice No.',
            'filing_no' => 'Filing No.',
            'particulars' => 'Particulars',
            'official_fees' => 'Official Fees',
            'attorney_fees' => 'Attorney Fees',
            'debit' => 'Debit',
            'credit' => 'Credit',
            'balance' => 'Balance',
            'balance_sar' => 'Balance (SAR)',
            'official_fees_usd' => 'Official Fees (USD)',
            'attorney_fees_usd' => 'Attorney Fees (USD)',
            'debit_usd' => 'Debit (USD)',
            'credit_usd' => 'Credit (USD)',
            'balance_usd' => 'Balance (USD)',
            'client_ref' => 'Client Ref',
            'remarks' => 'Remarks',
        ];
    }

    /**
     * Header text per export style (ATB uses slightly different wording).
     *
     * @return array<string, string>
     */
    private function statementExportHeadersForStyle(string $style): array
    {
        $base = self::statementExportColumnLabels();
        if ($style === 'atb') {
            $base['invoice_date'] = 'INVOICE DATE';
            $base['invoice_no'] = 'INVOICE NO.';
            $base['filing_no'] = 'FILING NO.';
            $base['particulars'] = 'PARTICULARS';
            $base['official_fees'] = 'Official Fees:';
            $base['attorney_fees'] = 'Attorney Fees:';
            $base['debit'] = 'DEBIT';
            $base['credit'] = 'CREDIT';
            $base['balance'] = 'BALANCE';
            $base['balance_sar'] = 'BALANCE (SAR)';
            $base['official_fees_usd'] = 'Official Fees (USD)';
            $base['attorney_fees_usd'] = 'Attorney Fees (USD)';
            $base['debit_usd'] = 'DEBIT (USD)';
            $base['credit_usd'] = 'CREDIT (USD)';
            $base['balance_usd'] = 'BALANCE (USD)';
            $base['client_ref'] = 'Client Ref';
            $base['remarks'] = 'REMARKS';
        } else {
            $base['invoice_date'] = 'INVOICE DATE';
            $base['invoice_no'] = 'INVOICE NO.';
            $base['filing_no'] = 'FILING NO.';
            $base['particulars'] = 'PARTICULARS';
            $base['official_fees'] = 'official_fees';
            $base['attorney_fees'] = 'attorney_fees';
            $base['debit'] = 'DEBIT';
            $base['credit'] = 'CREDIT';
            $base['balance'] = 'BALANCE';
            $base['balance_sar'] = 'balance_sar';
            $base['official_fees_usd'] = 'official_fees_usd';
            $base['attorney_fees_usd'] = 'attorney_fees_usd';
            $base['debit_usd'] = 'debit_usd';
            $base['credit_usd'] = 'credit_usd';
            $base['balance_usd'] = 'balance_usd';
            $base['remarks'] = 'REMARKS';
        }

        return $base;
    }

    /**
     * @return string[]
     */
    private function parseStatementExportColumns(?string $raw, array $defaultOrder): array
    {
        $allowed = array_flip(self::STATEMENT_EXPORT_COLUMN_KEYS);
        $out = [];
        if ($raw !== null && $raw !== '') {
            foreach (explode(',', $raw) as $part) {
                $k = trim($part);
                if ($k !== '' && isset($allowed[$k])) {
                    $out[] = $k;
                }
            }
        }
        if ($out === []) {
            return $defaultOrder;
        }

        return $out;
    }

    /**
     * Build one row's values for export (all keys). SAR debit/credit use total_fees and payment_sar;
     * balance is Debit − Credit (same for simple and ATB).
     *
     * @return array{values: array<string, mixed>, remarks_original: string, bg_color: ?string}
     */
    private function buildStatementLineExportRow(
        $line,
        Statement $statement,
        string $style
    ): array {
        $refDate = $line->invoice?->renewal_date
            ?? $line->invoice?->invoice_date
            ?? $line->date;

        $bgColor = null;
        if ($refDate) {
            $months = (int) \Carbon\Carbon::parse($refDate)->diffInMonths(now(), true);
            if ($months >= 6) {
                $bgColor = 'FF0000';
            } elseif ($months >= 4) {
                $bgColor = 'FF9900';
            } elseif ($months >= 3) {
                $bgColor = 'FFFF00';
            }
        }

        $remarksOriginal = trim((string) ($line->remarks ?? ''));
        $remarks = $remarksOriginal;

        if ($style === 'atb') {
            $invoiceDate = $line->invoice?->invoice_date
                ? $line->invoice->invoice_date->format('m/d/Y')
                : ($line->date ? $line->date->format('m/d/Y') : '');
            $particulars = $line->particulars ?? 'N/A';
        } else {
            $invoiceDate = $line->invoice?->invoice_date
                ? $line->invoice->invoice_date->format('Y-m-d')
                : ($line->date ? $line->date->format('Y-m-d') : '');
            $particulars = $line->particulars ?? '';
        }

        $rate = (float) ($line->exchange_rate ?? 0);
        $debitSar = (float) ($line->total_fees ?? 0);
        $creditSar = (float) ($line->payment_sar ?? 0);
        $debit = $debitSar;
        $credit = $creditSar;
        $balanceLine = $debitSar - $creditSar;
        $officialSar = (float) ($line->official_fees ?? 0);
        $attorneySar = (float) ($line->attorney_fees ?? 0);

        $debitUsdVal = (float) ($line->debit_usd ?? 0);
        if ($debitUsdVal == 0.0 && $rate > 0) {
            $debitUsdVal = $debitSar / $rate;
        }

        $creditUsdVal = (float) ($line->credit_usd ?? 0);
        if ($creditUsdVal == 0.0 && $rate > 0 && $creditSar > 0) {
            $creditUsdVal = $creditSar / $rate;
        }

        $officialFeesUsd = $rate > 0 ? round($officialSar / $rate, 2) : 0.0;
        $attorneyFeesUsd = $rate > 0 ? round($attorneySar / $rate, 2) : 0.0;

        // Running balance tracking will be handled in the export methods
        $balanceUsdLine = $debitUsdVal - $creditUsdVal;
        $balanceSarLine = $debitSar - $creditSar;

        $values = [
            'line_no' => null,
            'invoice_date' => $invoiceDate,
            'invoice_no' => $line->invoice?->invoice_number ?? '',
            'filing_no' => $line->filing_no ?? '',
            'particulars' => $particulars,
            'official_fees' => $line->official_fees,
            'attorney_fees' => $line->attorney_fees,
            'debit' => $debit,
            'credit' => $credit,
            'balance' => $balanceLine,
            'balance_sar' => null, // We'll calculate running balance in export loop
            'official_fees_usd' => $officialFeesUsd,
            'attorney_fees_usd' => $attorneyFeesUsd,
            'debit_usd' => round($debitUsdVal, 2),
            'credit_usd' => round($creditUsdVal, 2),
            'balance_usd' => null, // We'll calculate running balance in export loop
            'client_ref' => $line->invoice?->client_ref ?? $statement->client->reference ?? '-',
            'remarks' => $remarks,
        ];

        return [
            'values' => $values,
            'remarks_original' => $remarksOriginal,
            'bg_color' => $bgColor,
        ];
    }

    /**
     * Display a listing of the statements.
     * @return View
     */
  public function index(Request $request): View
{
    $search = trim((string) $request->input('search'));

    $query = Statement::with(['client', 'country', 'statementLines']);

    if ($search !== '') {
        $like = '%' . $search . '%';

        $query->where(function ($q) use ($like, $search) {
            // البحث في العميل
            $q->whereHas('client', function ($cq) use ($like) {
                $cq->where('name', 'like', $like)
                   ->orWhere('reference', 'like', $like);
            })
            // البحث في id للـ statement نفسه
            ->orWhere('id', 'like', $like)
            // البحث في رقم الفايلنج لكل سطر من statementLines
            ->orWhereHas('statementLines', function ($slq) use ($like) {
                $slq->where('filing_no', 'like', $like);
            });
        });
    }

    $statements = $query->paginate(10)->withQueryString(); // حفظ قيمة البحث مع الباجينيشن

    return view('accounting::statements.index', compact('statements'));
}

    /**
     * Show the form for creating a new statement.
     * @return View
     */
    public function create(): View
    {
        $clients = Client::all();
        $countries = Country::all();
        return view('accounting::statements.create', compact('clients', 'countries'));
    }

    /**
     * Store a newly created statement in storage.
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            'client_id' => ['required', 'exists:acc_clients,id'],
            'country_id' => ['required', 'exists:countries,id'],
            'added_by' => ['nullable', 'exists:users,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'opening_balance_usd' => ['nullable', 'numeric'],
            'opening_balance_sar' => ['nullable', 'numeric']
        ]);

        // Set default values for nullable fields
        $validatedData['opening_balance_usd'] = $validatedData['opening_balance_usd'] ?? 0;
        $validatedData['opening_balance_sar'] = $validatedData['opening_balance_sar'] ?? 0;

        $statement = Statement::create($validatedData);
        return redirect()->route('accounting.statements.show', $statement)
            ->with('success', 'Statement created successfully.');
    }

    /**
     * Show the specified statement.
     * @param Statement $statement
     * @return View
     */
    public function show(Statement $statement): View
    {
        // Load the relationships to avoid null issues
        $statement->load(['client', 'country', 'statementLines', 'attachments']);
        return view('accounting::statements.show', compact('statement'));
    }

    /**
     * Show the form for editing the specified statement.
     * @param Statement $statement
     * @return View
     */
    public function edit(Statement $statement): View
    {
        $clients = Client::all();
        $countries = Country::all();
        return view('accounting::statements.edit', compact('statement', 'clients', 'countries'));
    }

    /**
     * Update the specified statement in storage.
     * @param Request $request
     * @param Statement $statement
     * @return RedirectResponse
     */
    public function update(Request $request, Statement $statement): RedirectResponse
    {
        $validatedData = $request->validate([
            'client_id' => ['required', 'exists:acc_clients,id'],
            'country_id' => ['required', 'exists:countries,id'],
            'added_by' => ['nullable', 'exists:users,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'opening_balance_usd' => ['nullable', 'numeric'],
            'opening_balance_sar' => ['nullable', 'numeric']
        ]);

        $statement->update($validatedData);
        return redirect()->route('accounting.statements.show', $statement)
            ->with('success', 'Statement updated successfully.');
    }

    /**
     * Remove the specified statement from storage.
     * @param Statement $statement
     * @return RedirectResponse
     */
    public function destroy(Statement $statement): RedirectResponse
    {
        $statement->delete();
        return redirect()->route('accounting.statements.index')
            ->with('success', 'Statement deleted successfully.');
    }

    /**
     * Display a listing of statements for a specific client.
     * @param Client $client
     * @return View
     */
    public function getClient(Statement $statement): View
    {
        $client = $statement->client;
        return view('accounting::statements.client.show', compact('statement', 'client'));
    }

    /**
     * Display a listing of statements for a specific country.
     * @param Statement $statement
     * @return View
     */
    public function getCountry(Statement $statement): View
    {
        $country = $statement->country;
        return view('accounting::statements.country.show', compact('statement', 'country'));
    }

    /**
     * Display a listing of statement lines for a specific statement.
     * @param Statement $statement
     * @return View
     */
    public function getStatementLines(Statement $statement): View
    {
        $statementLines = $statement->statementLines;
        $statementExportColumns = self::statementExportColumnLabels();

        return view('accounting::statements.statement_lines.index', compact('statement', 'statementLines', 'statementExportColumns'));
    }

    /**
     * Export statement and its lines to Excel (column selection + order via POST selected_columns).
     */
    // public function exportExcel(Request $request, Statement $statement): Response|JsonResponse
    // {
    //     try {
    //         $columns = $this->parseStatementExportColumns(
    //             $request->input('selected_columns'),
    //             self::STATEMENT_EXPORT_DEFAULT_SIMPLE
    //         );
    //         $headerMap = $this->statementExportHeadersForStyle('simple');
    //         $numCols = count($columns);

    //         $statement->load(['client', 'country', 'statementLines.invoice']);

    //         $spreadsheet = new Spreadsheet();
    //         $sheet = $spreadsheet->getActiveSheet();
    //         $clientName = (string) ($statement->client?->name ?? '');
    //         $sheetTitle = $this->excelSafeTitle($clientName, 'ATB');
    //         $sheet->setTitle($sheetTitle);

    //         $lastColLetter = Coordinate::stringFromColumnIndex($numCols);
    //         $sheet->setCellValue('A1', $sheetTitle);
    //         $sheet->mergeCells('A1:' . $lastColLetter . '1');
    //         $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    //         $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    //         $headerRow = 2;
    //         $dataStartRow = 3;
    //         foreach ($columns as $i => $key) {
    //             $colLetter = Coordinate::stringFromColumnIndex($i + 1);
    //             $sheet->setCellValue($colLetter . $headerRow, $headerMap[$key] ?? $key);
    //             $sheet->getStyle($colLetter . $headerRow)->getFont()->setBold(true);
    //             $sheet->getStyle($colLetter . $headerRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    //         }

    //         $colIndexByKey = [];
    //         foreach ($columns as $i => $key) {
    //             $colIndexByKey[$key] = $i + 1;
    //         }

    //         $row = $dataStartRow;
    //         $lineNumber = 1;
    //         $runningBalanceUsd = 0;
    //         $runningBalanceSar = 0;

    //         foreach ($statement->statementLines as $line) {
    //             $built = $this->buildStatementLineExportRow($line, $statement, 'simple');
    //             $vals = $built['values'];
    //             $vals['line_no'] = $lineNumber;
                
    //             // Calculate running USD balance
    //             $debitUsd = (float) ($vals['debit_usd'] ?? 0);
    //             $creditUsd = (float) ($vals['credit_usd'] ?? 0);
    //             $runningBalanceUsd = ($debitUsd - $creditUsd);
    //             $vals['balance_usd'] = round($runningBalanceUsd, 2);
                
    //             // Calculate running SAR balance
    //             $debitSar = (float) ($vals['debit'] ?? 0);
    //             $creditSar = (float) ($vals['credit'] ?? 0);
    //             $runningBalanceSar = ($debitSar - $creditSar);
    //             $vals['balance_sar'] = round($runningBalanceSar, 2);

    //             foreach ($columns as $i => $key) {
    //                 $colLetter = Coordinate::stringFromColumnIndex($i + 1);
    //                 $sheet->setCellValue($colLetter . $row, $vals[$key] ?? '');
    //             }

    //             $firstCol = Coordinate::stringFromColumnIndex(1);
    //             $remarksOriginal = $built['remarks_original'];
    //             if ($remarksOriginal !== '') {
    //                 $sheet->getStyle($firstCol . $row . ':' . $lastColLetter . $row)->getFill()
    //                     ->setFillType(Fill::FILL_SOLID)
    //                     ->getStartColor()->setRGB('D9EAF7');
    //             }

    //             $bgColor = $built['bg_color'];
    //             if ($bgColor) {
    //                 $sheet->getStyle($firstCol . $row)->getFill()
    //                     ->setFillType(Fill::FILL_SOLID)
    //                     ->getStartColor()->setRGB($bgColor);
    //                 $sheet->getStyle($firstCol . $row)->getFont()->getColor()->setRGB(
    //                     $bgColor === 'FFFF00' ? '000000' : 'FFFFFF'
    //                 );
    //             }

    //             $row++;
    //             $lineNumber++;
    //         }

    //         $lastDataRow = $row - 1;
    //         $totalRow1 = $row + 1;
    //         $totalRow2 = $row + 2;
    //         $totalRow3 = $row + 3;
    //         $totalRowUsd1 = $row + 5;
    //         $totalRowUsd2 = $row + 6;
    //         $totalRowUsd3 = $row + 7;

    //         $debitIdx = $colIndexByKey['debit'] ?? 6;
    //         if ($debitIdx > 1) {
    //             $labelCol = Coordinate::stringFromColumnIndex($debitIdx - 1);
    //             $totDisplayCol = Coordinate::stringFromColumnIndex($debitIdx);
    //         } else {
    //             $labelCol = 'A';
    //             $totDisplayCol = 'B';
    //         }
    //         $debitCol = isset($colIndexByKey['debit']) ? Coordinate::stringFromColumnIndex($colIndexByKey['debit']) : 'F';
    //         $creditCol = isset($colIndexByKey['credit']) ? Coordinate::stringFromColumnIndex($colIndexByKey['credit']) : 'G';
    //         $balanceCol = isset($colIndexByKey['balance']) ? Coordinate::stringFromColumnIndex($colIndexByKey['balance']) : 'H';

    //         $sheet->setCellValue($labelCol . $totalRow1, 'Total Debit (SAR)');
    //         $sheet->setCellValue($totDisplayCol . $totalRow1, "=SUM({$debitCol}{$dataStartRow}:{$debitCol}{$lastDataRow})");

    //         $sheet->setCellValue($labelCol . $totalRow2, 'Total Credit (SAR)');
    //         $sheet->setCellValue($totDisplayCol . $totalRow2, "=SUM({$creditCol}{$dataStartRow}:{$creditCol}{$lastDataRow})");

    //         $sheet->setCellValue($labelCol . $totalRow3, 'Balance (SAR) (Debit - Credit)');
    //         $sheet->setCellValue($totDisplayCol . $totalRow3, "=SUM({$balanceCol}{$dataStartRow}:{$balanceCol}{$lastDataRow})");

    //         $usdTotals = $statement->statementLines->reduce(function (array $carry, $line) {
    //             $rate = (float) ($line->exchange_rate ?? 0);
    //             $debitSar = (float) ($line->total_fees ?? 0);
    //             $creditSar = (float) ($line->payment_sar ?? 0);

    //             $debitUsd = (float) ($line->debit_usd ?? 0);
    //             if ($debitUsd == 0.0 && $rate > 0) {
    //                 $debitUsd = $debitSar / $rate;
    //             }

    //             $creditUsd = (float) ($line->credit_usd ?? 0);
    //             if ($creditUsd == 0.0 && $rate > 0 && $creditSar > 0) {
    //                 $creditUsd = $creditSar / $rate;
    //             }

    //             $carry['debit_usd'] += $debitUsd;
    //             $carry['credit_usd'] += $creditUsd;
    //             $carry['balance_usd'] += ($debitUsd - $creditUsd);

    //             return $carry;
    //         }, ['debit_usd' => 0.0, 'credit_usd' => 0.0, 'balance_usd' => 0.0]);

    //         $sheet->setCellValue($labelCol . $totalRowUsd1, 'Total Debit (USD)');
    //         $sheet->setCellValue($totDisplayCol . $totalRowUsd1, round($usdTotals['debit_usd'], 2));

    //         $sheet->setCellValue($labelCol . $totalRowUsd2, 'Total Credit (USD)');
    //         $sheet->setCellValue($totDisplayCol . $totalRowUsd2, round($usdTotals['credit_usd'], 2));

    //         $sheet->setCellValue($labelCol . $totalRowUsd3, 'Balance (USD) (Debit - Credit)');
    //         $sheet->setCellValue($totDisplayCol . $totalRowUsd3, round($usdTotals['balance_usd'], 2));

    //         for ($c = 1; $c <= $numCols; $c++) {
    //             $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
    //         }

    //         if ($lastDataRow >= $dataStartRow) {
    //             $sheet->getStyle($firstCol . $headerRow . ':' . $lastColLetter . $lastDataRow)
    //                 ->getBorders()->getAllBorders()
    //                 ->setBorderStyle(Border::BORDER_THIN);
    //         }

    //         $writer = new Xlsx($spreadsheet);
    //         $base = $this->safeDownloadBasename($clientName, 'ATB');
    //         $filename = $base . '_' . $statement->id . '_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

    //         ob_start();
    //         $writer->save('php://output');
    //         $content = ob_get_clean();

    //         return response($content, 200, [
    //             'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    //             'Content-Disposition' => "attachment; filename=\"$filename\"",
    //         ]);
    //     } catch (\Exception $e) {
    //         \Log::error('Excel export failed: ' . $e->getMessage());

    //         return response()->json([
    //             'error' => 'Failed to export Excel',
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

public function exportExcel(Request $request, Statement $statement): Response|JsonResponse
{
    try {
        $columns = $this->parseStatementExportColumns(
            $request->input('selected_columns'),
            self::STATEMENT_EXPORT_DEFAULT_SIMPLE
        );
        $headerMap = $this->statementExportHeadersForStyle('simple');
        $numCols = count($columns);

        $statement->load(['client', 'country', 'statementLines.invoice']);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $clientName = (string) ($statement->client?->name ?? '');
        $clientRef  = (string) ($statement->client?->id ?? '');
        $clientAddr = (string) ($statement->client->country?->country_name ?? '');
        $sheetTitle = $this->excelSafeTitle($clientName, 'ATB');
        $sheet->setTitle($sheetTitle);

        $lastColLetter = Coordinate::stringFromColumnIndex($numCols);

        // ─── Row 1: STATEMENT OF ACCOUNT ─────────────────────────────────────────
        $sheet->setCellValue('A1', 'STATEMENT OF ACCOUNT');
        $sheet->mergeCells('A1:' . $lastColLetter . '1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(6);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4A7C3F');
        $sheet->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getRowDimension(1)->setRowHeight(20);

        // ─── Row 2: Client Info Headers ───────────────────────────────────────────
        $midCol  = Coordinate::stringFromColumnIndex((int) ceil($numCols / 2));
        $midCol2 = Coordinate::stringFromColumnIndex((int) ceil($numCols / 2) + 1);

        $sheet->setCellValue('A2', "Client's Reference");
        $sheet->mergeCells('A2:B2');

        $sheet->setCellValue('C2', "Client's Name");
        $sheet->mergeCells('C2:' . $midCol . '2');

        $sheet->setCellValue($midCol2 . '2', "Client's Address");
        $sheet->mergeCells($midCol2 . '2:' . $lastColLetter . '2');

        $sheet->getStyle('A2:' . $lastColLetter . '2')->getFont()->setBold(true);
        $sheet->getStyle('A2:' . $lastColLetter . '2')->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A2:' . $lastColLetter . '2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1F1F1F');
        $sheet->getStyle('A2:' . $lastColLetter . '2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2:' . $lastColLetter . '2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(2)->setRowHeight(18);

        // ─── Row 3: Client Info Values ────────────────────────────────────────────
        $sheet->setCellValue('A3', $clientRef);
        $sheet->mergeCells('A3:B3');

        $sheet->setCellValue('C3', $clientName);
        $sheet->mergeCells('C3:' . $midCol . '3');

        $sheet->setCellValue($midCol2 . '3', $clientAddr);
        $sheet->mergeCells($midCol2 . '3:' . $lastColLetter . '3');

        $sheet->getStyle('A3:' . $lastColLetter . '3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A3:' . $lastColLetter . '3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(3)->setRowHeight(18);

        // ─── Borders on rows 1-3 ─────────────────────────────────────────────────
        $sheet->getStyle('A1:' . $lastColLetter . '3')
            ->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        // ─── Row 4: Empty spacer ─────────────────────────────────────────────────
        $sheet->getRowDimension(4)->setRowHeight(8);

        // ─── Row 5: Column Headers, Row 6+: Data ─────────────────────────────────
        $headerRow    = 5;
        $dataStartRow = 6;

        foreach ($columns as $i => $key) {
            $colLetter = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($colLetter . $headerRow, $headerMap[$key] ?? $key);
            $sheet->getStyle($colLetter . $headerRow)->getFont()->setBold(true);
            $sheet->getStyle($colLetter . $headerRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $colIndexByKey = [];
        foreach ($columns as $i => $key) {
            $colIndexByKey[$key] = $i + 1;
        }

        $row = $dataStartRow;
        $lineNumber = 1;
        $runningBalanceUsd = 0;
        $runningBalanceSar = 0;

        foreach ($statement->statementLines as $line) {
            $built = $this->buildStatementLineExportRow($line, $statement, 'simple');
            $vals  = $built['values'];
            $vals['line_no'] = $lineNumber;

            // Calculate running USD balance
            $debitUsd  = (float) ($vals['debit_usd'] ?? 0);
            $creditUsd = (float) ($vals['credit_usd'] ?? 0);
            $runningBalanceUsd  = ($debitUsd - $creditUsd);
            $vals['balance_usd'] = round($runningBalanceUsd, 2);

            // Calculate running SAR balance
            $debitSar  = (float) ($vals['debit'] ?? 0);
            $creditSar = (float) ($vals['credit'] ?? 0);
            $runningBalanceSar  = ($debitSar - $creditSar);
            $vals['balance_sar'] = round($runningBalanceSar, 2);

            foreach ($columns as $i => $key) {
                $colLetter = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue($colLetter . $row, $vals[$key] ?? '');
            }

            $firstCol        = Coordinate::stringFromColumnIndex(1);
            $remarksOriginal = $built['remarks_original'];
            if ($remarksOriginal !== '') {
                $sheet->getStyle($firstCol . $row . ':' . $lastColLetter . $row)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('D9EAF7');
            }

            $bgColor = $built['bg_color'];
            if ($bgColor) {
                $sheet->getStyle($firstCol . $row)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB($bgColor);
                $sheet->getStyle($firstCol . $row)->getFont()->getColor()->setRGB(
                    $bgColor === 'FFFF00' ? '000000' : 'FFFFFF'
                );
            }

            $row++;
            $lineNumber++;
        }

        $lastDataRow  = $row - 1;
        $totalRow1    = $row + 1;
        $totalRow2    = $row + 2;
        $totalRow3    = $row + 3;
        $totalRowUsd1 = $row + 5;
        $totalRowUsd2 = $row + 6;
        $totalRowUsd3 = $row + 7;

        $debitIdx = $colIndexByKey['debit'] ?? 6;
        if ($debitIdx > 1) {
            $labelCol      = Coordinate::stringFromColumnIndex($debitIdx - 1);
            $totDisplayCol = Coordinate::stringFromColumnIndex($debitIdx);
        } else {
            $labelCol      = 'A';
            $totDisplayCol = 'B';
        }

        $debitCol   = isset($colIndexByKey['debit'])    ? Coordinate::stringFromColumnIndex($colIndexByKey['debit'])   : 'F';
        $creditCol  = isset($colIndexByKey['credit'])   ? Coordinate::stringFromColumnIndex($colIndexByKey['credit'])  : 'G';
        $balanceCol = isset($colIndexByKey['balance'])  ? Coordinate::stringFromColumnIndex($colIndexByKey['balance']) : 'H';

        $sheet->setCellValue($labelCol . $totalRow1, 'Total Debit (SAR)');
        $sheet->setCellValue($totDisplayCol . $totalRow1, "=SUM({$debitCol}{$dataStartRow}:{$debitCol}{$lastDataRow})");

        $sheet->setCellValue($labelCol . $totalRow2, 'Total Credit (SAR)');
        $sheet->setCellValue($totDisplayCol . $totalRow2, "=SUM({$creditCol}{$dataStartRow}:{$creditCol}{$lastDataRow})");

        $sheet->setCellValue($labelCol . $totalRow3, 'Balance (SAR) (Debit - Credit)');
        $sheet->setCellValue($totDisplayCol . $totalRow3, "=SUM({$balanceCol}{$dataStartRow}:{$balanceCol}{$lastDataRow})");

        $usdTotals = $statement->statementLines->reduce(function (array $carry, $line) {
            $rate      = (float) ($line->exchange_rate ?? 0);
            $debitSar  = (float) ($line->total_fees ?? 0);
            $creditSar = (float) ($line->payment_sar ?? 0);

            $debitUsd = (float) ($line->debit_usd ?? 0);
            if ($debitUsd == 0.0 && $rate > 0) {
                $debitUsd = $debitSar / $rate;
            }

            $creditUsd = (float) ($line->credit_usd ?? 0);
            if ($creditUsd == 0.0 && $rate > 0 && $creditSar > 0) {
                $creditUsd = $creditSar / $rate;
            }

            $carry['debit_usd']   += $debitUsd;
            $carry['credit_usd']  += $creditUsd;
            $carry['balance_usd'] += ($debitUsd - $creditUsd);

            return $carry;
        }, ['debit_usd' => 0.0, 'credit_usd' => 0.0, 'balance_usd' => 0.0]);

        $sheet->setCellValue($labelCol . $totalRowUsd1, 'Total Debit (USD)');
        $sheet->setCellValue($totDisplayCol . $totalRowUsd1, round($usdTotals['debit_usd'], 2));

        $sheet->setCellValue($labelCol . $totalRowUsd2, 'Total Credit (USD)');
        $sheet->setCellValue($totDisplayCol . $totalRowUsd2, round($usdTotals['credit_usd'], 2));

        $sheet->setCellValue($labelCol . $totalRowUsd3, 'Balance (USD) (Debit - Credit)');
        $sheet->setCellValue($totDisplayCol . $totalRowUsd3, round($usdTotals['balance_usd'], 2));

        for ($c = 1; $c <= $numCols; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        if ($lastDataRow >= $dataStartRow) {
            $firstCol = Coordinate::stringFromColumnIndex(1);
            $sheet->getStyle($firstCol . $headerRow . ':' . $lastColLetter . $lastDataRow)
                ->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN);
        }

        $writer   = new Xlsx($spreadsheet);
        $base     = $this->safeDownloadBasename($clientName, 'ATB');
        $filename = $base . '_' . $statement->id . '_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return response($content, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    } catch (\Exception $e) {
        \Log::error('Excel export failed: ' . $e->getMessage());

        return response()->json([
            'error'   => 'Failed to export Excel',
            'message' => $e->getMessage(),
        ], 500);
    }
}
    /**
     * Export statement to ATB (Client Format) Excel — respects selected_columns order.
     */
    public function exportATB(Request $request, Statement $statement): Response|JsonResponse
    {
       try {
        $columns = $this->parseStatementExportColumns(
            $request->input('selected_columns'),
            self::STATEMENT_EXPORT_DEFAULT_SIMPLE
        );
        $headerMap = $this->statementExportHeadersForStyle('simple');
        $numCols = count($columns);

        $statement->load(['client', 'country', 'statementLines.invoice']);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $clientName = (string) ($statement->client?->name ?? '');
        $clientRef  = (string) ($statement->client?->reference ?? '');
        $clientAddr = (string) ($statement->client->country?->country_name ?? '');
        $sheetTitle = $this->excelSafeTitle($clientName, 'ATB');
        $sheet->setTitle($sheetTitle);

        $lastColLetter = Coordinate::stringFromColumnIndex($numCols);

        // ─── Row 1: STATEMENT OF ACCOUNT ─────────────────────────────────────────
        $sheet->setCellValue('A1', 'STATEMENT OF ACCOUNT');
        $sheet->mergeCells('A1:' . $lastColLetter . '1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(6);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('4A7C3F');
        $sheet->getStyle('A1')->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getRowDimension(1)->setRowHeight(20);

        // ─── Row 2: Client Info Headers ───────────────────────────────────────────
        $midCol  = Coordinate::stringFromColumnIndex((int) ceil($numCols / 2));
        $midCol2 = Coordinate::stringFromColumnIndex((int) ceil($numCols / 2) + 1);

        $sheet->setCellValue('A2', "Client's Reference");
        $sheet->mergeCells('A2:B2');

        $sheet->setCellValue('C2', "Client's Name");
        $sheet->mergeCells('C2:' . $midCol . '2');

        $sheet->setCellValue($midCol2 . '2', "Client's Address");
        $sheet->mergeCells($midCol2 . '2:' . $lastColLetter . '2');

        $sheet->getStyle('A2:' . $lastColLetter . '2')->getFont()->setBold(true);
        $sheet->getStyle('A2:' . $lastColLetter . '2')->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A2:' . $lastColLetter . '2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1F1F1F');
        $sheet->getStyle('A2:' . $lastColLetter . '2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2:' . $lastColLetter . '2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(2)->setRowHeight(18);

        // ─── Row 3: Client Info Values ────────────────────────────────────────────
        $sheet->setCellValue('A3', $clientRef);
        $sheet->mergeCells('A3:B3');

        $sheet->setCellValue('C3', $clientName);
        $sheet->mergeCells('C3:' . $midCol . '3');

        $sheet->setCellValue($midCol2 . '3', $clientAddr);
        $sheet->mergeCells($midCol2 . '3:' . $lastColLetter . '3');

        $sheet->getStyle('A3:' . $lastColLetter . '3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A3:' . $lastColLetter . '3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(3)->setRowHeight(18);

        // ─── Borders on rows 1-3 ─────────────────────────────────────────────────
        $sheet->getStyle('A1:' . $lastColLetter . '3')
            ->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        // ─── Row 4: Empty spacer ─────────────────────────────────────────────────
        $sheet->getRowDimension(4)->setRowHeight(8);

        // ─── Row 5: Column Headers, Row 6+: Data ─────────────────────────────────
        $headerRow    = 5;
        $dataStartRow = 6;

        foreach ($columns as $i => $key) {
            $colLetter = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($colLetter . $headerRow, $headerMap[$key] ?? $key);
            $sheet->getStyle($colLetter . $headerRow)->getFont()->setBold(true);
            $sheet->getStyle($colLetter . $headerRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $colIndexByKey = [];
        foreach ($columns as $i => $key) {
            $colIndexByKey[$key] = $i + 1;
        }

        $row = $dataStartRow;
        $lineNumber = 1;
        $runningBalanceUsd = 0;
        $runningBalanceSar = 0;

        foreach ($statement->statementLines as $line) {
            $built = $this->buildStatementLineExportRow($line, $statement, 'simple');
            $vals  = $built['values'];
            $vals['line_no'] = $lineNumber;

            // Calculate running USD balance
            $debitUsd  = (float) ($vals['debit_usd'] ?? 0);
            $creditUsd = (float) ($vals['credit_usd'] ?? 0);
            $runningBalanceUsd  = ($debitUsd - $creditUsd);
            $vals['balance_usd'] = round($runningBalanceUsd, 2);

            // Calculate running SAR balance
            $debitSar  = (float) ($vals['debit'] ?? 0);
            $creditSar = (float) ($vals['credit'] ?? 0);
            $runningBalanceSar  = ($debitSar - $creditSar);
            $vals['balance_sar'] = round($runningBalanceSar, 2);

            foreach ($columns as $i => $key) {
                $colLetter = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue($colLetter . $row, $vals[$key] ?? '');
            }

            $firstCol        = Coordinate::stringFromColumnIndex(1);
            $remarksOriginal = $built['remarks_original'];
            if ($remarksOriginal !== '') {
                $sheet->getStyle($firstCol . $row . ':' . $lastColLetter . $row)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('D9EAF7');
            }

            $bgColor = $built['bg_color'];
            if ($bgColor) {
                $sheet->getStyle($firstCol . $row)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB($bgColor);
                $sheet->getStyle($firstCol . $row)->getFont()->getColor()->setRGB(
                    $bgColor === 'FFFF00' ? '000000' : 'FFFFFF'
                );
            }

            $row++;
            $lineNumber++;
        }

        $lastDataRow  = $row - 1;
        $totalRow1    = $row + 1;
        $totalRow2    = $row + 2;
        $totalRow3    = $row + 3;
        $totalRowUsd1 = $row + 5;
        $totalRowUsd2 = $row + 6;
        $totalRowUsd3 = $row + 7;

        $debitIdx = $colIndexByKey['debit'] ?? 6;
        if ($debitIdx > 1) {
            $labelCol      = Coordinate::stringFromColumnIndex($debitIdx - 1);
            $totDisplayCol = Coordinate::stringFromColumnIndex($debitIdx);
        } else {
            $labelCol      = 'A';
            $totDisplayCol = 'B';
        }

        $debitCol   = isset($colIndexByKey['debit'])    ? Coordinate::stringFromColumnIndex($colIndexByKey['debit'])   : 'F';
        $creditCol  = isset($colIndexByKey['credit'])   ? Coordinate::stringFromColumnIndex($colIndexByKey['credit'])  : 'G';
        $balanceCol = isset($colIndexByKey['balance'])  ? Coordinate::stringFromColumnIndex($colIndexByKey['balance']) : 'H';

        $sheet->setCellValue($labelCol . $totalRow1, 'Total Debit (SAR)');
        $sheet->setCellValue($totDisplayCol . $totalRow1, "=SUM({$debitCol}{$dataStartRow}:{$debitCol}{$lastDataRow})");

        $sheet->setCellValue($labelCol . $totalRow2, 'Total Credit (SAR)');
        $sheet->setCellValue($totDisplayCol . $totalRow2, "=SUM({$creditCol}{$dataStartRow}:{$creditCol}{$lastDataRow})");

        $sheet->setCellValue($labelCol . $totalRow3, 'Balance (SAR) (Debit - Credit)');
        $sheet->setCellValue($totDisplayCol . $totalRow3, "=SUM({$balanceCol}{$dataStartRow}:{$balanceCol}{$lastDataRow})");

        $usdTotals = $statement->statementLines->reduce(function (array $carry, $line) {
            $rate      = (float) ($line->exchange_rate ?? 0);
            $debitSar  = (float) ($line->total_fees ?? 0);
            $creditSar = (float) ($line->payment_sar ?? 0);

            $debitUsd = (float) ($line->debit_usd ?? 0);
            if ($debitUsd == 0.0 && $rate > 0) {
                $debitUsd = $debitSar / $rate;
            }

            $creditUsd = (float) ($line->credit_usd ?? 0);
            if ($creditUsd == 0.0 && $rate > 0 && $creditSar > 0) {
                $creditUsd = $creditSar / $rate;
            }

            $carry['debit_usd']   += $debitUsd;
            $carry['credit_usd']  += $creditUsd;
            $carry['balance_usd'] += ($debitUsd - $creditUsd);

            return $carry;
        }, ['debit_usd' => 0.0, 'credit_usd' => 0.0, 'balance_usd' => 0.0]);

        $sheet->setCellValue($labelCol . $totalRowUsd1, 'Total Debit (USD)');
        $sheet->setCellValue($totDisplayCol . $totalRowUsd1, round($usdTotals['debit_usd'], 2));

        $sheet->setCellValue($labelCol . $totalRowUsd2, 'Total Credit (USD)');
        $sheet->setCellValue($totDisplayCol . $totalRowUsd2, round($usdTotals['credit_usd'], 2));

        $sheet->setCellValue($labelCol . $totalRowUsd3, 'Balance (USD) (Debit - Credit)');
        $sheet->setCellValue($totDisplayCol . $totalRowUsd3, round($usdTotals['balance_usd'], 2));

        for ($c = 1; $c <= $numCols; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        if ($lastDataRow >= $dataStartRow) {
            $firstCol = Coordinate::stringFromColumnIndex(1);
            $sheet->getStyle($firstCol . $headerRow . ':' . $lastColLetter . $lastDataRow)
                ->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN);
        }

        $writer   = new Xlsx($spreadsheet);
        $base     = $this->safeDownloadBasename($clientName, 'ATB');
        $filename = $base . '_' . $statement->id . '_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return response($content, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    } catch (\Exception $e) {
        \Log::error('Excel export failed: ' . $e->getMessage());

        return response()->json([
            'error'   => 'Failed to export Excel',
            'message' => $e->getMessage(),
        ], 500);
    }
    }
    /**
     * Export statement to PDF in ATB format.
     * @param Statement $statement
     * @return Response
     */
public function exportATB_PDF(Statement $statement): Response|JsonResponse
{
    try {
        // Load statement with relations + filters
        $statement->load([
            'client',
            'country',
            'statementLines' => function ($q) {
                $q->with('invoice.client')
                  ->whereHas('invoice', function ($invoice) {
                    //   $invoice->whereIn('status', ['paid_partial', 'issued']);
                  })
                  ->whereColumn('balance_usd', '<=', 'debit_usd');
            }
        ]);

        // Generate PDF
        $pdf = Pdf::loadView('accounting::statements.export-atb-pdf', [
            'statement' => $statement
        ]);

        $pdf->setPaper('A4', 'portrait');

        // Filename
        $clientName = (string) ($statement->client?->name ?? '');
        $base = $this->safeDownloadBasename($clientName, 'ATB');
        $filename = $base . '_' . $statement->id . '_' . now()->format('Y-m-d_H-i-s') . '.pdf';

        return $pdf->download($filename);

    } catch (\Exception $e) {

        \Log::error('ATB PDF export failed for statement ' . $statement->id . ': ' . $e->getMessage());

        return response()->json([
            'error' => 'Failed to export statement to ATB PDF format',
            'message' => $e->getMessage()
        ], 500);
    }
}
    /**
     * Attach an attachment to the specified statement.
     * @param Request $request
     * @param Statement $statement
     * @return RedirectResponse
     */
    public function attachAttachment(Request $request, Statement $statement): RedirectResponse
    {
        $validatedData = $request->validate([
            'file' => ['required', 'file', 'mimes:jpeg,png,pdf,doc,docx,xls,xlsx', 'max:10240'], // Max 10MB
        ]);

        $file = $validatedData['file'];
        $path = $file->store('attachments/statements');
        $statement->attachments()->create();
        return back()->with('success', 'Attachment uploaded successfully.');
    }

    /**
     * Get attachments for the specified statement.
     * @param Statement $statement
     * @return View
     */
    public function getAttachments(Statement $statement): View
    {
        $attachments = $statement->attachments()->paginate(10);
        return view('accounting::statements.attachments.index', compact('statement', 'attachments'));
    }
}
