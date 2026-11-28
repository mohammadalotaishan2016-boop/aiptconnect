<?php

namespace Modules\FeeManagement\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use Illuminate\Support\Collection;

class OfficialFeesTemplateExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        // Return sample rows with example data
        return collect([
            [
                'TM-FILING',          // fee_type_code
                'SA',                 // country_code
                192,                  // country_id
                null,                 // jurisdiction
                'SAIP',               // official_body
                1000.00,              // base_amount
                'SAR',                // currency
                1.00,                 // exchange_rate
                now()->format('Y-m-d'), // effective_from
                null,                 // effective_to
                'active',             // status
                'Trademark filing fee for Saudi Arabia', // notes
                'SAIP-TM-2025-001',   // reference_number
                'https://saip.gov.sa', // source_url
                now()->format('Y-m-d H:i:s'), // approved_at (if status is active)
            ],
            [
                'PT-FILING',
                'US',
                233,
                'Federal',
                'USPTO',
                1820.00,
                'USD',
                3.75,
                now()->format('Y-m-d'),
                null,
                'draft',
                'Patent filing fee for USPTO',
                'USPTO-PT-2025-001',
                'https://www.uspto.gov',
                null,
            ],
        ]);
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'fee_type_code',      // Required: e.g., TM-FILING, PT-FILING
            'country_code',       // Optional: e.g., SA, US, GB
            'country_id',         // Optional: Database ID of country
            'jurisdiction',       // Optional: e.g., Federal, State name
            'official_body',      // Optional: e.g., SAIP, USPTO
            'base_amount',        // Required: e.g., 1000.00
            'currency',           // Optional: e.g., SAR, USD (default: SAR)
            'exchange_rate',      // Optional: e.g., 1.00, 3.75 (default: 1.00)
            'effective_from',     // Optional: e.g., 2025-01-01 (default: today)
            'effective_to',       // Optional: e.g., 2025-12-31
            'status',             // Optional: draft, active, archived, superseded (default: draft)
            'notes',              // Optional: Any additional notes
            'reference_number',   // Optional: Official reference number
            'source_url',         // Optional: Link to official source
            'approved_at',        // Optional: Approval timestamp (for active fees)
        ];
    }

    /**
     * @return array
     */
    public function columnWidths(): array
    {
        return [
            'A' => 20,  // fee_type_code
            'B' => 15,  // country_code
            'C' => 12,  // country_id
            'D' => 15,  // jurisdiction
            'E' => 25,  // official_body
            'F' => 15,  // base_amount
            'G' => 10,  // currency
            'H' => 15,  // exchange_rate
            'I' => 15,  // effective_from
            'J' => 15,  // effective_to
            'K' => 12,  // status
            'L' => 40,  // notes
            'M' => 20,  // reference_number
            'N' => 30,  // source_url
            'O' => 20,  // approved_at
        ];
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Style the header row
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 12,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
            ],
            // Style sample data rows
            2 => ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]],
            3 => ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7E6E6']]],
        ];
    }
}

