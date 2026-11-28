<?php

namespace Modules\Accounting\Imports;

use Modules\Accounting\Entities\Client;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithReadFilter;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use App\Models\Country;


class ClientsImport implements ToCollection, WithHeadingRow, WithChunkReading, SkipsOnFailure

{
    use SkipsFailures;

    /** Loaded once on first chunk, reused for all subsequent chunks. */
    private ?array $countriesMap = null;

    public function chunkSize(): int
    {
        return 1000;
    }

    private const COUNTRY_ALIASES = [
        'usa'           => 'United States of America',
        'us'            => 'United States of America',
        'u.s.a'         => 'United States of America',
        'uk'            => 'United Kingdom',
        'uae'           => 'United Arab Emirates',
    ];

    private const ALLOWED_CLIENT_TYPES = ['individual', 'company', 'government'];

    /**
     * Hard ceiling on rows the reader is allowed to load.
     * The file declares a dimension of A1:R1037889 because of a phantom
     * styled cell at the bottom of the sheet. This filter makes
     * PhpSpreadsheet skip every cell past MAX_ROW, so it never
     * materializes the ~1,000,000 empty rows that exhaust memory.
     * Real data is ~820 rows; 10000 leaves generous headroom.
     */
    private const MAX_ROW = 10000;

    public function readFilter(): IReadFilter
    {
        return new class implements IReadFilter {
            public function readCell($column, $row, $worksheetName = ''): bool
            {
                return $row <= ClientsImport::MAX_ROW;
            }
        };
    }

    public function collection(Collection $rows)
    {
        $data         = [];
        $now          = now();
        $this->countriesMap ??= $this->loadCountriesMap();
        $countriesMap = $this->countriesMap;

        foreach ($rows as $row) {

            if (empty($row['clientid'])) {
                continue;
            }

            $raw         = trim($row['country'] ?? '');
            $fullAddress = $raw ?: null;
            $countryId   = $this->resolveCountryId($raw, $countriesMap);
            $clientType  = $this->resolveClientType($row['client_type'] ?? null);
            $email       = $this->sanitizeEmail($row['email'] ?? null);
            $phone       = $this->sanitizePhone($row['phone'] ?? null);

            $data[] = [
                'reference'       => trim($row['clientid']),
                'name'            => isset($row['name'])  ? trim($row['name'])  : null,
                'email'           => $email,
                'phone'           => $phone,
                'billing_address' => $fullAddress,
                'country_id'      => $countryId,
                'client_type'     => $clientType,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        if (!empty($data)) {
            foreach (array_chunk($data, 500) as $chunk) {
                Client::upsert(
                    $chunk,
                    ['reference'],
                    ['name', 'email', 'phone', 'billing_address', 'country_id', 'client_type', 'updated_at']
                );
            }
        }
    }

    // ---------------------------------------------------------------
    // Private helpers
    // ---------------------------------------------------------------

    private function loadCountriesMap(): array
    {
        return Country::all()
            ->mapWithKeys(fn($c) => [strtolower($c->country_name) => $c->id])
            ->toArray();
    }

    /**
     * "Chicago, USA" → يستخرج "USA" → alias → "united states of america" → يجيب الـ id
     */
    private function resolveCountryId(string $raw, array $countriesMap): ?int
    {
        if (str_contains($raw, ',')) {
            $parts   = array_map('trim', explode(',', $raw));
            $segment = end($parts);
        } else {
            $segment = $raw;
        }

        $key = strtolower($segment);

        if (isset(self::COUNTRY_ALIASES[$key])) {
            $key = strtolower(self::COUNTRY_ALIASES[$key]);
        }

        return $countriesMap[$key] ?? null;
    }

    private function resolveClientType(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalised = strtolower(trim($value));

        return in_array($normalised, self::ALLOWED_CLIENT_TYPES, true)
            ? $normalised
            : null;
    }

    private function sanitizeEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        $cleaned = strtolower(trim($email));

        return filter_var($cleaned, FILTER_VALIDATE_EMAIL) !== false
            ? $cleaned
            : null;
    }

    private function sanitizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $cleaned = preg_replace('/[^\d+]/', '', trim($phone));

        return $cleaned !== '' ? $cleaned : null;
    }
}