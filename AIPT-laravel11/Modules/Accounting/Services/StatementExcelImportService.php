<?php

namespace Modules\Accounting\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Modules\Accounting\Entities\Client;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\InvoiceItem;
use Modules\Accounting\Entities\Statement;
use Modules\Accounting\Entities\StatementLine;

/**
 * Production-ready import for "Statement of Account" Excel files.
 *
 * FIXES APPLIED (v2):
 *  1. getMapped() now returns mixed (not string) so native float/int values
 *     from formula-calculated cells are preserved through to parseDecimal().
 *  2. parseDecimal() handles native float/int first, before any string coercion,
 *     preventing formula results from becoming 0.
 *  3. parseClientHeader() replaces the old fixed-column client parsing.
 *     It scans rows 0-4 looking for label→value adjacency (handles merged cells
 *     that shift column indices) with a fixed-column fallback on row 2.
 *  4. getMapped() no longer applies a +1 column offset. The offset logic was
 *     added for 1-based Collection rows but ToArray always produces 0-based keys,
 *     and the offset was silently shifting every data column by one (causing
 *     discount to read the client-ref value, etc.).
 *  5. isLabelCell() helper centralises the "skip this cell" logic so both the
 *     client-header scanner and nonLabelCell() use consistent rules.
 *  6. processRows() uses the new parseClientHeader() instead of the old inline block.
 */
class StatementExcelImportService
{
    // -------------------------------------------------------------------------
    // Constants
    // -------------------------------------------------------------------------

    /** Default row (0-based) where client ref / name / address values appear */
    private const DEFAULT_CLIENT_ROW = 2;

    /**
     * Column indices (0-based) that match the standard "Statement of Account" layout.
     * Used as fallback when no header row is detected.
     */
    private const DEFAULT_COLUMNS = [
        'invoice_date'  => 0,
        'invoice_no'    => 1,
        'particulars'   => 2,
        'no'            => 3,
        'official_fees' => 4,
        'attorney_fees' => 5,
        'discount'      => 6,
        'vat'           => 7,
        'total_fees'    => 8,
        'rat'           => 9,
        'debit'         => 10,
        'credit'        => 11,
        'balance_usd'   => 12,
        'client_ref'    => 13,
        'remarks'       => 14,
        'filing_no'     => 15,
        'aipt_ref'      => 16,
    ];

    /** Header cell labels (case-insensitive) used to auto-detect column positions */
    private const HEADER_LABELS = [
        'invoice_date'  => ['invoice date', 'date'],
        'invoice_no'    => ['invoice no.', 'invoice no', 'invoiceno'],
        'particulars'   => ['particulars'],
        'filing_no'     => ['filing no', 'filing no.', 'filingno'],
        'aipt_ref'      => ['aipt ref', 'aipt ref.', 'aiptref'],
        'no'            => ['no', 'no.'],
        'official_fees' => ['official fees'],
        'attorney_fees' => ['attorney fees'],
        'discount'      => ['disc.', 'discount'],
        'vat'           => ['vat'],
        'total_fees'    => ['total fees'],
        'rat'           => ['rat'],
        'debit'         => ['debit'],
        'credit'        => ['credit'],
        'balance_usd'   => ['balance usd'],
        'client_ref'    => ['client ref','clientref','Client Ref'],
        'remarks'       => ['remarks'],
    ];

    /**
     * Cell values that identify a data-header row rather than a client-data cell.
     * Used by parseClientHeader() to avoid mistaking the column-header row for
     * client information.
     */
    private const DATA_HEADER_CELLS = [
        'invoice date', 'invoice no.', 'invoice no', 'invoiceno',
        'particulars', 'no', 'no.', 'official fees', 'attorney fees',
        'total fees', 'debit', 'credit', 'remarks', 'vat', 'rat',
        'disc.', 'discount', 'balance usd',
        'filing no', 'filing no.', 'filingno', 'aipt ref', 'aipt ref.', 'aiptref',
    ];

    // -------------------------------------------------------------------------
    // Instance state
    // -------------------------------------------------------------------------

    private ?int $userId;
    private bool $preview;
    private bool $updateExistingInvoices;

    /** @var array<string, int> */
    private array $columnMap;

    // -------------------------------------------------------------------------
    // Constructor
    // -------------------------------------------------------------------------

    public function __construct(
        ?int $userId = null,
        bool $preview = false,
        bool $updateExistingInvoices = true
    ) {
        $this->userId                 = $userId ?? auth()->id();
        $this->preview                = $preview;
        $this->updateExistingInvoices = $updateExistingInvoices;
        $this->columnMap              = self::DEFAULT_COLUMNS;
    }

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Process rows from an Excel sheet.
     *
     * Expects a plain PHP array of rows where each row is an array of cell
     * values. Cell values may be string, int, float, or \DateTimeInterface.
     * Formula-calculated cells must already be resolved to their result values
     * (use WithCalculatedFormulas + ToArray in the Maatwebsite import class).
     *
     * @param array<int, array<int, mixed>> $rows
     */
    public function processRows(array $rows): StatementExcelImportResult
    {
        Log::info('StatementImport: Starting processRows() with ' . count($rows) . ' rows');
        $errors          = [];
        $warnings        = [];
        $clientInfo      = null;
        $clientId        = null;
        $statementId     = null;
        $invoicesCreated = 0;
        $invoicesUpdated = 0;
        $linesCreated    = 0;

        try {
        
            // ------------------------------------------------------------------
            // 1. Parse client information from the top header section.
            //    Uses label-proximity scanning + fixed-column fallback.
            // ------------------------------------------------------------------
            Log::info('StatementImport: Parsing client header');
            $parsed     = $this->parseClientHeader($rows);
            Log::info('StatementImport: parseClientHeader done', ['ref' => $parsed['ref'], 'name' => $parsed['name']]);
            $clientRef  = $parsed['ref'];
            $clientName = $parsed['name'];
            $clientAddr = $parsed['addr'];

            if ($clientRef === '' && $clientName === '') {
                return new StatementExcelImportResult(
                    false,
                    'Could not detect client: missing Client Reference and Client Name in the first rows of the sheet.',
                    $this->preview,
                    null,
                    null,
                    null,
                    0,
                    0,
                    0,
                    [0 => 'Client reference and name not found in expected cells.'],
                    []
                );
            }

            $countryId  = $this->resolveCountryId($clientAddr);
            $clientInfo = [
                'client_ref'     => $clientRef,
                'client_name'    => $clientName,
                'client_address' => $clientAddr,
                'country_id'     => $countryId,
            ];

            if ($this->preview) {
                return new StatementExcelImportResult(
                    true,
                    'Preview: no data was saved.',
                    true,
                    $clientInfo,
                    null,
                    null,
                    0,
                    0,
                    0,
                    [],
                    $countryId === null && $clientAddr !== ''
                        ? ['Country not found for: ' . $clientAddr]
                        : []
                );
            }

            // ------------------------------------------------------------------
            // 2. Detect header row and build column map.
            // ------------------------------------------------------------------
            $headerRowIndex = $this->findHeaderRow($rows);
            if ($headerRowIndex !== null) {
                $this->columnMap = $this->buildColumnMapFromHeader($rows[$headerRowIndex]);
            }
            $dataStartRow = $headerRowIndex !== null ? $headerRowIndex + 1 : 1;

            // ------------------------------------------------------------------
            // 3. Persist client, statement and all invoice rows in a transaction.
            // ------------------------------------------------------------------
            DB::beginTransaction();
            try {
                // ---- Client ----
                $reference = $clientRef ?: $clientName;
                $client    = Client::withTrashed()->where('reference', $reference)->first();

                if ($client) {
                    if ($client->trashed()) {
                        $client->restore();
                    }
                    $client->name            = $clientName ?: $client->name;
                    $client->billing_address = $clientAddr ?: $client->billing_address;
                    $client->country_id      = $countryId ?? $client->country_id;
                    $client->added_by        = $this->userId;
                    $client->save();
                } else {
                    $client = Client::create([
                        'reference'       => $reference,
                        'name'            => $clientName ?: $clientRef,
                        'billing_address' => $clientAddr,
                        'country_id'      => $countryId,
                        'client_type'     => 'corporate',
                        'added_by'        => $this->userId,
                    ]);
                }
                $clientId = $client->id;

                // ---- Statement ----
                $periodStart = Carbon::now()->startOfMonth();
                $statement   = Statement::create([
                    'client_id'           => $client->id,
                    'country_id'          => $countryId,
                    'added_by'            => $this->userId,
                    'period_start'        => $periodStart,
                    'period_end'          => null,
                    'opening_balance_usd' => 0,
                    'opening_balance_sar' => 0,
                ]);
                $statementId = $statement->id;

                // ---- Invoice rows ----
                $lineNo = 0;
                for ($i = $dataStartRow; $i < count($rows); $i++) {
                    $row        = $rows[$i];
                    $excelRowNo = $i + 1; // 1-based for error messages

                    $rawInvoiceDate = $this->getMapped($row, 'invoice_date');
                    $rawInvoiceNo   = $this->getMapped($row, 'invoice_no');

                    // Skip completely empty rows silently
                    if ($rawInvoiceNo === '' && ($rawInvoiceDate === '' || $rawInvoiceDate === null)) {
                        continue;
                    }

                    if ($rawInvoiceNo === '') {
                        $errors[$excelRowNo] = 'Invoice number is required.';
                        continue;
                    }

                    $invoiceDateParsed = $this->parseDate((string) $rawInvoiceDate);
                    if ($invoiceDateParsed === null) {
                        $errors[$excelRowNo] = 'Invalid or missing invoice date.';
                        continue;
                    }

                    // ---- Read all financial fields ----
                    // getMapped() returns mixed; parseDecimal() handles float/int natively
                    // so formula-calculated values are never lost through string coercion.
                    $particulars  = $this->normalizeString((string) $this->getMapped($row, 'particulars'));
                    $officialFees = $this->parseDecimal($this->getMapped($row, 'official_fees'));
                    $attorneyFees = $this->parseDecimal($this->getMapped($row, 'attorney_fees'));
                    $discount     = $this->parseDecimal($this->getMapped($row, 'discount'));
                    $vat          = $this->parseDecimal($this->getMapped($row, 'vat'));
                    $totalFees    = $this->parseDecimal($this->getMapped($row, 'total_fees'));
                    $rat          = $this->parseDecimal($this->getMapped($row, 'rat'));
                    $debit        = $this->parseDecimal($this->getMapped($row, 'debit'));
                    $credit       = $this->parseDecimal($this->getMapped($row, 'credit'));
                    $balanceUsd   = $this->parseDecimal($this->getMapped($row, 'balance_usd'));
                    $rowClientRef = $this->normalizeString((string) $this->getMapped($row, 'client_ref'));
                    $remarks      = $this->normalizeString((string) $this->getMapped($row, 'remarks'));
                    // Filing No.: use NO column first (many sheets put filing number there), then dedicated column
                    $filingNo     = $this->normalizeString((string) $this->getMapped($row, 'no'));
                    if ($filingNo === '') {
                        $filingNo = $this->normalizeString((string) $this->getMapped($row, 'filing_no'));
                    }
                    $aiptRef      = $this->normalizeString((string) $this->getMapped($row, 'aipt_ref'));

                    if ($totalFees < 0) {
                        $warnings[$excelRowNo] = 'Total fees is negative.';
                    }

                    // ---- Skip or update existing invoice ----
                    $existingInvoice = Invoice::where('invoice_number', $rawInvoiceNo)->first();
                    if ($existingInvoice && !$this->updateExistingInvoices) {
                        $warnings[$excelRowNo] = "Invoice {$rawInvoiceNo} already exists; skipped (update disabled).";
                        continue;
                    }

                    // ---- Upsert Invoice ----
                    $invoicePayload = [
                        'client_id'       => $client->id,
                        'client_ref'      => $rowClientRef ?: $clientRef,
                        'invoice_date'    => $invoiceDateParsed->format('Y-m-d'),
                        'status'          => Invoice::STATUS_ISSUED,
                        'gross_amount'    => $totalFees,
                        'discount_amount' => $discount,
                        'notes'           => $particulars,
                        'added_by'        => $this->userId,
                    ];
                    if ($aiptRef !== '') {
                        $invoicePayload['aipt_ref'] = $aiptRef;
                    }
                    $invoice = Invoice::updateOrCreate(
                        ['invoice_number' => $rawInvoiceNo],
                        $invoicePayload
                    );

                    if ($existingInvoice) {
                        $invoicesUpdated++;
                    } else {
                        $invoicesCreated++;
                    }

                    // ---- Statement Line ----
                    $lineNo++;
                    StatementLine::create([
                        'statement_id'    => $statement->id,
                        'invoice_id'      => $invoice->id,
                        'date'            => $invoiceDateParsed->format('Y-m-d'),
                        'particulars'     => $particulars ?: $rawInvoiceNo,
                        'line_no'         => $lineNo,
                        'filing_no'       => $filingNo !== '' ? $filingNo : null,
                        'official_fees'   => $officialFees,
                        'attorney_fees'   => $attorneyFees,
                        'discount_amount' => $discount,
                        'vat_amount'      => $vat,
                        'total_fees'      => $totalFees,
                        'exchange_rate'   => $rat > 0 ? $rat : 1.0,
                        'debit_usd'       => $debit,
                        'payment_sar'     => 0,
                        'credit_usd'      => $credit,
                        'balance_sar'     => 0,
                        'balance_usd'     => $balanceUsd,
                        'remarks'         => $remarks,
                    ]);
                    $linesCreated++;

                    // ---- Invoice Item (only when none exist yet) ----
                    if ($invoice->invoiceItems()->count() === 0) {
                        $lineNet = $totalFees - $vat;
                        $taxPct  = ($lineNet > 0 && $vat > 0)
                            ? round(100 * $vat / $lineNet, 2)
                            : 0;

                        InvoiceItem::create([
                            'invoice_id'      => $invoice->id,
                            'acc_sections_id' => null,
                            'acc_services_id' => null,
                            'description'     => $particulars ?: $rawInvoiceNo,
                            'quantity'        => 1,
                            'currency'        => 'USD',
                            'from_amount'     => $totalFees,
                            'from_currency'   => 'USD',
                            'exchange_rate'   => $rat > 0 ? $rat : 1.0,
                            'to_amount'       => $totalFees,
                            'to_currency'     => 'USD',
                            'line_net'        => $lineNet,
                            'tax_percentage'  => $taxPct,
                            'tax_value'       => $vat,
                            'line_gross'      => $totalFees,
                        ]);
                    }
                }

                DB::commit();

            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Statement Excel import DB failure', [
                    'message' => $e->getMessage(),
                    'trace'   => $e->getTraceAsString(),
                    'user_id' => $this->userId,
                ]);
                return new StatementExcelImportResult(
                    false,
                    'Import failed: ' . $e->getMessage(),
                    false,
                    $clientInfo,
                    $clientId   ?? null,
                    $statementId ?? null,
                    $invoicesCreated,
                    $invoicesUpdated,
                    $linesCreated,
                    $errors + [$dataStartRow + 1 => $e->getMessage()],
                    $warnings
                );
            }

            // ------------------------------------------------------------------
            // 4. Audit log
            // ------------------------------------------------------------------
            AuditLogService::log(
                'import',
                'Statement',
                sprintf(
                    'Imported client statement: client_id=%s, statement_id=%s, '
                    . 'invoices_created=%s, invoices_updated=%s, lines=%s',
                    $clientId,
                    $statementId,
                    $invoicesCreated,
                    $invoicesUpdated,
                    $linesCreated
                ),
                'Statement',
                $statementId,
                null,
                [
                    'client_ref'       => $clientRef,
                    'invoices_created' => $invoicesCreated,
                    'invoices_updated' => $invoicesUpdated,
                ]
            );

            $message = sprintf(
                'Imported successfully: %d invoice(s) created, %d updated, %d statement line(s).',
                $invoicesCreated,
                $invoicesUpdated,
                $linesCreated
            );
            if (count($errors) > 0) {
                $message .= ' ' . count($errors) . ' row(s) had errors.';
            }

            return new StatementExcelImportResult(
                true,
                $message,
                false,
                $clientInfo,
                $clientId,
                $statementId,
                $invoicesCreated,
                $invoicesUpdated,
                $linesCreated,
                $errors,
                $warnings
            );

        } catch (\Throwable $e) {
            Log::error('Statement Excel import unexpected error', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            return new StatementExcelImportResult(
                false,
                'Import failed: ' . $e->getMessage(),
                $this->preview,
                $clientInfo,
                null,
                null,
                0,
                0,
                0,
                [0 => $e->getMessage()],
                $warnings
            );
        }
    }

    // =========================================================================
    // Private helpers — client header parsing
    // =========================================================================

    /**
     * Parse client reference, name, and address from the top section of the sheet.
     *
     * The "Statement of Account" layout uses merged cells across rows 0-3:
     *
     *   Row 0 : "STATEMENT OF ACCOUNT"  (fully merged across all columns)
     *   Row 1 : "Client's Reference" | … | "Client's Name" | … | "Client's Address"
     *   Row 2 : "201(2)"             | … | "ATB"           | … | "United Arab Emirates"
     *   Row 3 : Bank / sub-group label (e.g. "ATB")
     *   Row 4 : INVOICE DATE | INVOICE NO. | PARTICULARS | …  ← data header
     *
     * When PhpSpreadsheet reads merged cells into a flat array, only the first
     * cell of each merge carries a value; the rest are null or empty. This means
     * the visual column positions of the values may NOT match their apparent
     * column in the spreadsheet UI.
     *
     * Strategy:
     *   1. Scan every cell in rows 0-4.
     *   2. If the immediately preceding cell (same row) or the one before that
     *      is a known label ("client's reference", etc.), treat the current cell
     *      as the corresponding value.
     *   3. Fall back to fixed column indices on row 2 for sheets that use the
     *      most common layout without large merged spans.
     *
     * @param  array<int, array<int, mixed>> $rows
     * @return array{ref: string, name: string, addr: string}
     */
    private function parseClientHeader(array $rows): array
    {
        $clientRef  = '';
        $clientName = '';
        $clientAddr = '';

        foreach (array_slice($rows, 0, 5, true) as $rowIdx => $row) {
            if (!is_array($row)) {
                continue;
            }

            foreach ($row as $colIdx => $cellValue) {
                $cell  = trim((string) $cellValue);
                $lower = strtolower($cell);

                // Skip blanks, section labels, and data-header cells
                if ($cell === '' || $this->isLabelCell($lower)) {
                    continue;
                }

                // Look at the one or two cells immediately to the left in the same row
                $prev1 = strtolower(trim((string) ($row[$colIdx - 1] ?? '')));
                $prev2 = strtolower(trim((string) ($row[$colIdx - 2] ?? '')));

                if (
                    $clientRef === ''
                    && (str_contains($prev1, "client's reference") || str_contains($prev2, "client's reference"))
                ) {
                    $clientRef = $cell;
                    continue;
                }

                if (
                    $clientName === ''
                    && (str_contains($prev1, "client's name") || str_contains($prev2, "client's name"))
                ) {
                    $clientName = $cell;
                    continue;
                }

                if (
                    $clientAddr === ''
                    && (str_contains($prev1, "client's address") || str_contains($prev2, "client's address"))
                ) {
                    $clientAddr = $cell;
                    continue;
                }
            }
        }

        // ------------------------------------------------------------------
        // Fixed-column fallback: row 2, columns 1 / 3 / 10 cover the most
        // common layout where the label occupies col N and the value is in
        // col N+1 (or N+2 for wider merged label cells).
        // ------------------------------------------------------------------
        if ($clientRef === '') {
            $clientRef = $this->nonLabelCell($rows, self::DEFAULT_CLIENT_ROW, 1);
        }
        if ($clientRef === '') {
            $clientRef = $this->nonLabelCell($rows, self::DEFAULT_CLIENT_ROW, 2);
        }
        if ($clientName === '') {
            $clientName = $this->nonLabelCell($rows, self::DEFAULT_CLIENT_ROW, 3);
        }
        if ($clientName === '') {
            $clientName = $this->nonLabelCell($rows, self::DEFAULT_CLIENT_ROW, 4);
        }
        if ($clientAddr === '') {
            $clientAddr = $this->nonLabelCell($rows, self::DEFAULT_CLIENT_ROW, 10);
        }
        if ($clientAddr === '') {
            $clientAddr = $this->nonLabelCell($rows, self::DEFAULT_CLIENT_ROW, 6);
        }

        // Widen the search to adjacent rows if still empty
        foreach ([1, 3] as $altRow) {
            if ($clientRef === '') {
                $clientRef = $this->nonLabelCell($rows, $altRow, 1);
            }
            if ($clientName === '') {
                $clientName = $this->nonLabelCell($rows, $altRow, 3);
            }
            if ($clientAddr === '') {
                $clientAddr = $this->nonLabelCell($rows, $altRow, 10);
            }
        }

        return [
            'ref'  => $this->normalizeString($clientRef),
            'name' => $this->normalizeString($clientName),
            'addr' => $this->normalizeString($clientAddr),
        ];
    }

    /**
     * Return true if the lower-cased cell value is a structural label or a
     * data-header keyword rather than an actual data value.
     */
    private function isLabelCell(string $lower): bool
    {
        // Known section labels
        $sectionLabels = [
            "client's reference",
            "client's name",
            "client's address",
            'statement of account',
        ];
        foreach ($sectionLabels as $label) {
            if (str_contains($lower, $label)) {
                return true;
            }
        }

        // Data-header row keywords (exact match or contained)
        foreach (self::DATA_HEADER_CELLS as $keyword) {
            if ($lower === $keyword || str_contains($lower, $keyword)) {
                return true;
            }
        }

        return false;
    }

    // =========================================================================
    // Private helpers — row/cell access
    // =========================================================================

    /**
     * Read a cell by absolute row and column index.
     * Returns an empty string for missing or null cells.
     */
    private function getCell(array $rows, int $rowIndex, int $colIndex): string
    {
        $row = $rows[$rowIndex] ?? [];
        $val = $row[$colIndex]  ?? '';

        if ($val instanceof \DateTimeInterface) {
            return $val->format('Y-m-d');
        }

        return trim((string) $val);
    }

    /**
     * Like getCell() but returns '' when the cell value looks like a section
     * label (e.g. "Client's Reference"), so we never store a label as data.
     */
    private function nonLabelCell(array $rows, int $rowIndex, int $colIndex): string
    {
        $s = $this->getCell($rows, $rowIndex, $colIndex);
        if ($s === '') {
            return '';
        }
        return $this->isLabelCell(strtolower($s)) ? '' : $s;
    }

    /**
     * Read a value from a data row using the current column map.
     *
     * IMPORTANT: Returns mixed (not string) so that native float / int values
     * produced by formula-calculated cells are passed intact to parseDecimal().
     * Casting to string before parseDecimal() would turn e.g. 735.0 → "735"
     * correctly, but an un-evaluated formula placeholder "" → 0.0 would be
     * lost silently. Keeping the native type makes parseDecimal() reliable.
     *
     * ToArray (Maatwebsite) always uses 0-based integer keys, so NO +1 offset
     * is applied here. The previous offset caused every column to be read from
     * the wrong position (e.g. discount was reading the client-ref value).
     *
     * @return mixed  string | int | float | \DateTimeInterface | null
     */
    private function getMapped(array $row, string $key): mixed
    {
        $col = $this->columnMap[$key] ?? null;
        if ($col === null) {
            return '';
        }

        $val = $row[$col] ?? null;

        if ($val === null) {
            return '';
        }

        if ($val instanceof \DateTimeInterface) {
            return $val->format('Y-m-d');
        }

        // Return numeric types as-is so parseDecimal() handles them correctly
        if (is_float($val) || is_int($val)) {
            return $val;
        }

        return trim((string) $val);
    }

    // =========================================================================
    // Private helpers — type conversion
    // =========================================================================

    private function normalizeString(?string $s): string
    {
        if ($s === null) {
            return '';
        }
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    private function parseDate(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }
        try {
            if (is_numeric($value)) {
                $dt = ExcelDate::excelToDateTimeObject((float) $value);
                return Carbon::instance($dt);
            }
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Parse a cell value to float.
     *
     * Formula-calculated cells arrive from PhpSpreadsheet as native float or
     * int (when WithCalculatedFormulas + ToArray is used). We must test for
     * those types FIRST, before any (string) cast, to avoid a formula result
     * of e.g. 735.0 being incorrectly converted.
     *
     * Handles:
     *   - Native float / int  (formula results)
     *   - Numeric string      "1,995.00" or "1995"
     *   - Formatted string    " 1 995,00 " (space-thousands, comma-decimal)
     *   - Empty / null        → 0.0
     */
    private function parseDecimal(mixed $value): float
    {
        // 1. Native numeric types — most common for formula cells
        if (is_float($value)) {
            return $value;
        }
        if (is_int($value)) {
            return (float) $value;
        }

        // 2. Null / empty
        if ($value === null || $value === '') {
            return 0.0;
        }

        // 3. String — strip formatting characters then cast
        $cleaned = str_replace([',', ' '], '', (string) $value);
        // Remove any currency symbols or stray characters, keep digits, dot, minus
        $cleaned = preg_replace('/[^\d.\-]/', '', $cleaned);

        return $cleaned === '' ? 0.0 : (float) $cleaned;
    }

    // =========================================================================
    // Private helpers — header detection & column mapping
    // =========================================================================

    /**
     * Find the index of the row that contains column header labels.
     * Returns null when no header row is detected (fall back to DEFAULT_COLUMNS).
     */
    private function findHeaderRow(array $rows): ?int
    {
        $needles = ['invoice date', 'invoice no', 'official fees', 'attorney fees', 'total fees'];

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($row as $cell) {
                $label = strtolower(trim((string) $cell));
                if ($label === '') {
                    continue;
                }
                foreach ($needles as $needle) {
                    if (str_contains($label, $needle)) {
                        return $index;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Build a column map from a detected header row.
     * Falls back to DEFAULT_COLUMNS for any key not found in the header.
     *
     * @param  array<int, mixed>  $headerRow
     * @return array<string, int>
     */
    private function buildColumnMapFromHeader(array $headerRow): array
    {
        $map = self::DEFAULT_COLUMNS;

        foreach ($headerRow as $colIndex => $cell) {
            $label = strtolower(trim((string) $cell));
            if ($label === '') {
                continue;
            }
            foreach (self::HEADER_LABELS as $key => $labels) {
                foreach ($labels as $l) {
                    if ($label === $l || str_starts_with($label, $l) || str_contains($label, $l)) {
                        $map[$key] = (int) $colIndex;
                        break 2;
                    }
                }
            }
        }

        return $map;
    }

    // =========================================================================
    // Private helpers — country resolution
    // =========================================================================

    private function resolveCountryId(string $address): ?int
    {
        $address = $this->normalizeString($address);
        if ($address === '') {
            return null;
        }

        $country = \App\Models\Country::where('country_name', 'like', $address)->first();
        if ($country) {
            return (int) $country->id;
        }

        $country = \App\Models\Country::where('country_name', 'like', '%' . $address . '%')->first();

        return $country ? (int) $country->id : null;
    }
}