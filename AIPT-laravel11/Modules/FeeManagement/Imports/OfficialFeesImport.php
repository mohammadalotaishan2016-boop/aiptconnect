<?php

namespace Modules\FeeManagement\Imports;

use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\FeeType;
use Modules\Patent\Entities\Country;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Validators\Failure;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class OfficialFeesImport implements 
    ToModel, 
    WithHeadingRow, 
    WithValidation, 
    WithBatchInserts, 
    WithChunkReading,
    SkipsEmptyRows,
    SkipsOnError,
    SkipsOnFailure
{
    use Importable;

    protected $errors = [];
    protected $failures = [];
    protected $successCount = 0;

    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        try {
            // Find fee type by code
            $feeType = FeeType::where('code', $row['fee_type_code'])
                ->first();

            if (!$feeType) {
                $this->errors[] = "Row: Fee type code '{$row['fee_type_code']}' not found.";
                return null;
            }

            // Find country by code or ID
            $country = null;
            if (!empty($row['country_code'])) {
                $country = Country::where('code', $row['country_code'])->first();
            } elseif (!empty($row['country_id'])) {
                $country = Country::find($row['country_id']);
            }

            if (!$country && !empty($row['country_code'])) {
                $this->errors[] = "Row: Country code '{$row['country_code']}' not found.";
                return null;
            }

            // Parse dates
            $effectiveFrom = $this->parseDate($row['effective_from'] ?? now());
            $effectiveTo = !empty($row['effective_to']) ? $this->parseDate($row['effective_to']) : null;
            $approvedAt = !empty($row['approved_at']) ? $this->parseDate($row['approved_at']) : null;

            // Determine status
            $status = strtolower($row['status'] ?? 'draft');
            if (!in_array($status, ['draft', 'active', 'archived', 'superseded'])) {
                $status = 'draft';
            }

            $officialFee = new OfficialFee([
                'fee_type_id' => $feeType->id,
                'country_id' => $country ? $country->id : null,
                'jurisdiction' => $row['jurisdiction'] ?? null,
                'official_body' => $row['official_body'] ?? null,
                'base_amount' => $row['base_amount'],
                'currency' => strtoupper($row['currency'] ?? 'SAR'),
                'exchange_rate' => $row['exchange_rate'] ?? 1.0,
                'effective_from' => $effectiveFrom,
                'effective_to' => $effectiveTo,
                'status' => $status,
                'notes' => $row['notes'] ?? null,
                'reference_number' => $row['reference_number'] ?? null,
                'source_url' => $row['source_url'] ?? null,
                'approved_by' => ($status === 'active' && $approvedAt) ? (auth()->id() ?? 1) : null,
                'approved_at' => ($status === 'active') ? $approvedAt : null,
                'created_by' => auth()->id() ?? 1,
                'updated_by' => auth()->id() ?? 1,
            ]);

            $this->successCount++;
            
            return $officialFee;

        } catch (\Exception $e) {
            $this->errors[] = "Row error: " . $e->getMessage();
            Log::error('OfficialFee Import Error: ' . $e->getMessage(), ['row' => $row]);
            return null;
        }
    }

    /**
     * Parse date from various formats
     */
    protected function parseDate($date)
    {
        if ($date instanceof \DateTime) {
            return Carbon::instance($date);
        }

        if (is_numeric($date)) {
            // Excel date serial number
            return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($date));
        }

        return Carbon::parse($date);
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            'fee_type_code' => 'required|string',
            'base_amount' => 'required|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'exchange_rate' => 'nullable|numeric|min:0',
            'official_body' => 'nullable|string|max:255',
            'status' => 'nullable|in:draft,active,archived,superseded',
        ];
    }

    /**
     * @return array
     */
    public function customValidationMessages(): array
    {
        return [
            'fee_type_code.required' => 'Fee type code is required',
            'base_amount.required' => 'Base amount is required',
            'base_amount.numeric' => 'Base amount must be a number',
            'currency.size' => 'Currency must be 3 characters (e.g., SAR, USD)',
        ];
    }

    /**
     * @return int
     */
    public function batchSize(): int
    {
        return 100;
    }

    /**
     * @return int
     */
    public function chunkSize(): int
    {
        return 100;
    }

    /**
     * @param \Throwable $e
     */
    public function onError(\Throwable $e)
    {
        $this->errors[] = $e->getMessage();
        Log::error('OfficialFee Import Error: ' . $e->getMessage());
    }

    /**
     * @param Failure ...$failures
     */
    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            $this->failures[] = [
                'row' => $failure->row(),
                'attribute' => $failure->attribute(),
                'errors' => $failure->errors(),
                'values' => $failure->values(),
            ];
        }
    }

    /**
     * Get all errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get all failures
     */
    public function getFailures(): array
    {
        return $this->failures;
    }

    /**
     * Get success count
     */
    public function getSuccessCount(): int
    {
        return $this->successCount;
    }
}

