<?php

namespace Modules\Accounting\Services;

/**
 * DTO for client statement Excel import result.
 */
final class StatementExcelImportResult
{
    public bool $success;
    public string $message;
    public bool $preview;
    /** @var array{client_ref: string, client_name: string, client_address: string, country_id: int|null} */
    public ?array $client_info;
    public ?int $client_id;
    public ?int $statement_id;
    public int $invoices_created;
    public int $invoices_updated;
    public int $lines_created;
    /** @var array<int, string> row index (1-based) => error message */
    public array $errors;
    /** @var array<int, string> */
    public array $warnings;

    public function __construct(
        bool $success = true,
        string $message = '',
        bool $preview = false,
        ?array $client_info = null,
        ?int $client_id = null,
        ?int $statement_id = null,
        int $invoices_created = 0,
        int $invoices_updated = 0,
        int $lines_created = 0,
        array $errors = [],
        array $warnings = []
    ) {
        $this->success = $success;
        $this->message = $message;
        $this->preview = $preview;
        $this->client_info = $client_info;
        $this->client_id = $client_id;
        $this->statement_id = $statement_id;
        $this->invoices_created = $invoices_created;
        $this->invoices_updated = $invoices_updated;
        $this->lines_created = $lines_created;
        $this->errors = $errors;
        $this->warnings = $warnings;
    }

    public function hasErrors(): bool
    {
        return count($this->errors) > 0;
    }

    public function totalProcessed(): int
    {
        return $this->invoices_created + $this->invoices_updated;
    }
}
