<?php
namespace Modules\Accounting\Http\Imports;

use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithReadFilter;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Accounting\Services\StatementExcelImportService;
use Modules\Accounting\Services\StatementExcelImportResult;

class ChunkReadFilter implements IReadFilter
{
    public function readCell($columnAddress, $row, $worksheetName = ''): bool
    {
        return true;
    }
}

class StatementImport implements ToCollection, WithChunkReading, WithEvents, WithReadFilter
{
    private bool $preview;
    private bool $updateExistingInvoices;
    private ?StatementExcelImportResult $result = null;
    
    private $service;
    private $client = null;
    private $statement = null;
    private array $columnMap = [];
    private int $dataStartRow = 5;
    private bool $headerParsed = false;
    private int $currentRowNumber = 0;
    
    private int $invoicesCreated = 0;
    private int $invoicesUpdated = 0;
    private int $linesCreated = 0;
    private array $errors = [];
    private array $warnings = [];
    private $clientInfo = null;

    public function __construct(bool $preview = false, bool $updateExistingInvoices = true)
    {
        $this->preview = $preview;
        $this->updateExistingInvoices = $updateExistingInvoices;
        $this->service = new StatementExcelImportService(auth()->id(), $preview, $updateExistingInvoices);
    }

    public function readFilter(): IReadFilter
    {
        return new ChunkReadFilter();
    }

    public function collection(Collection $rows)
    {
        $chunkRows = $rows->toArray();

        if (!$this->headerParsed) {
            $parsed = $this->service->parseClientHeader($chunkRows);
            $clientRef = $parsed['ref'];
            $clientName = $parsed['name'];
            $clientAddr = $parsed['addr'];

            if ($clientRef === '' && $clientName === '') {
                $this->errors[0] = 'Client info not found in the first rows.';
                $this->headerParsed = true;
                return;
            }

            $countryId = $this->service->resolveCountryId($clientAddr);
            $this->clientInfo = [
                'client_ref' => $clientRef,
                'client_name' => $clientName,
                'client_address' => $clientAddr,
                'country_id' => $countryId,
            ];

            if ($this->preview) {
                $this->headerParsed = true;
                return;
            }

            $headerRowIndex = $this->service->findHeaderRow($chunkRows);
            if ($headerRowIndex !== null) {
                $this->columnMap = $this->service->buildColumnMapFromHeader($chunkRows[$headerRowIndex]);
                $this->dataStartRow = $headerRowIndex + 1;
            } else {
                $this->columnMap = StatementExcelImportService::DEFAULT_COLUMNS;
                $this->dataStartRow = 4;
            }

            DB::beginTransaction();
            try {
                $reference = $clientRef ?: $clientName;
                $this->client = \Modules\Accounting\Entities\Client::withTrashed()->where('reference', $reference)->first();

                if ($this->client) {
                    if ($this->client->trashed()) $this->client->restore();
                    $this->client->name = $clientName ?: $this->client->name;
                    $this->client->billing_address = $clientAddr ?: $this->client->billing_address;
                    $this->client->country_id = $countryId ?? $this->client->country_id;
                    $this->client->save();
                } else {
                    $this->client = \Modules\Accounting\Entities\Client::create([
                        'reference' => $reference,
                        'name' => $clientName ?: $clientRef,
                        'billing_address' => $clientAddr,
                        'country_id' => $countryId,
                        'client_type' => 'corporate',
                        'added_by' => auth()->id(),
                    ]);
                }

                $this->statement = \Modules\Accounting\Entities\Statement::create([
                    'client_id' => $this->client->id,
                    'country_id' => $countryId,
                    'added_by' => auth()->id(),
                    'period_start' => \Carbon\Carbon::now()->startOfMonth(),
                    'opening_balance_usd' => 0,
                    'opening_balance_sar' => 0,
                ]);

                $this->headerParsed = true;
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->errors[0] = 'DB Init Error: ' . $e->getMessage();
                $this->headerParsed = true;
                return;
            }
        }

        if ($this->headerParsed && !$this->preview && $this->client) {
            foreach ($chunkRows as $row) {
                $this->currentRowNumber++;
                if ($this->currentRowNumber <= $this->dataStartRow) {
                    continue;
                }

                $this->service->processSingleRow(
                    $row,
                    $this->currentRowNumber,
                    $this->client,
                    $this->statement,
                    $this->columnMap,
                    $this->invoicesCreated,
                    $this->invoicesUpdated,
                    $this->linesCreated,
                    $this->errors,
                    $this->warnings
                );
            }
        }
    }

    public function getResult(): ?StatementExcelImportResult
    {
        if ($this->preview) {
             return new StatementExcelImportResult(true, 'Preview done', true, $this->clientInfo, null, null, 0, 0, 0, $this->errors, $this->warnings);
        }

        if (isset($this->errors[0]) && !$this->client) {
            return new StatementExcelImportResult(false, $this->errors[0], false, $this->clientInfo, null, null, 0, 0, 0, $this->errors, $this->warnings);
        }

        if (!$this->client) {
             return new StatementExcelImportResult(false, 'Failed to identify client', false, null, null, null, 0, 0, 0, $this->errors, $this->warnings);
        }

        if (DB::transactionLevel() > 0) {
            DB::commit();
        }

        if ($this->statement) {
            \Modules\Accounting\Services\AuditLogService::log(
                'import', 'Statement',
                "Imported: {$this->invoicesCreated} created, {$this->linesCreated} lines",
                'Statement', $this->statement->id, null, ['client_ref' => $this->client->reference ?? '']
            );
        }

        $msg = sprintf('Imported: %d created, %d updated, %d lines', $this->invoicesCreated, $this->invoicesUpdated, $this->linesCreated);
        return new StatementExcelImportResult(
            true, $msg, false, $this->clientInfo,
            $this->client->id ?? null, $this->statement->id ?? null,
            $this->invoicesCreated, $this->invoicesUpdated, $this->linesCreated,
            $this->errors, $this->warnings
        );
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function registerEvents(): array
    {
        return [
            BeforeImport::class => function (BeforeImport $event) {
                $reader = $event->reader->getDelegate();
                if ($reader instanceof Xlsx) {
                    $reader->setReadDataOnly(true);
                    $reader->setReadEmptyCells(false);
                }
            },
        ];
    }
}
