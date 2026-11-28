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

class AttorneyFeesTemplateExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        // Return sample rows with example data
        return collect([
            [
                'TM-SEARCH',          // fee_type_code
                'SA',                 // country_code
                null,                 // country_id (optional for attorney fees)
                'Standard',           // service_tier
                'fixed',              // pricing_model
                2000.00,              // base_amount
                'SAR',                // currency
                1.00,                 // exchange_rate
                null,                 // minimum_amount
                null,                 // maximum_amount
                null,                 // hourly_rate
                null,                 // estimated_hours
                null,                 // percentage_rate
                now()->format('Y-m-d'), // effective_from
                null,                 // effective_to
                'active',             // status
                'Basic trademark search service', // description
                null,                 // terms_and_conditions
                'no',                 // requires_client_approval
                'yes',                // is_negotiable
                now()->format('Y-m-d H:i:s'), // approved_at
            ],
            [
                'LS-CONSULT',
                null,
                null,
                'Premium',
                'hourly',
                800.00,
                'SAR',
                1.00,
                null,
                null,
                800.00,   // hourly_rate
                1,        // estimated_hours
                null,
                now()->format('Y-m-d'),
                null,
                'active',
                'Senior attorney legal consultation',
                'Hourly rate consultation service',
                'no',
                'yes',
                now()->format('Y-m-d H:i:s'),
            ],
            [
                'TS-DOCUMENT',
                null,
                null,
                'Standard',
                'percentage',
                0.25,     // base_amount (per word rate)
                'SAR',
                1.00,
                200,      // minimum_amount
                10000,    // maximum_amount
                null,
                null,
                0.25,     // percentage_rate
                now()->format('Y-m-d'),
                null,
                'draft',
                'Document translation per word',
                'Minimum 200 SAR, Maximum 10,000 SAR',
                'no',
                'no',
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
            'fee_type_code',          // Required: e.g., TM-SEARCH, PT-DRAFTING
            'country_code',           // Optional: e.g., SA, US (usually null for global services)
            'country_id',             // Optional: Database ID of country
            'service_tier',           // Optional: Standard, Premium, Express (default: Standard)
            'pricing_model',          // Optional: fixed, hourly, percentage, tiered, custom (default: fixed)
            'base_amount',            // Required: Base amount or rate
            'currency',               // Optional: e.g., SAR, USD (default: SAR)
            'exchange_rate',          // Optional: e.g., 1.00, 3.75 (default: 1.00)
            'minimum_amount',         // Optional: Minimum charge (for percentage/tiered)
            'maximum_amount',         // Optional: Maximum charge (for percentage/tiered)
            'hourly_rate',            // Optional: Rate per hour (for hourly model)
            'estimated_hours',        // Optional: Estimated hours (for hourly model)
            'percentage_rate',        // Optional: Percentage rate (for percentage model)
            'effective_from',         // Optional: e.g., 2025-01-01 (default: today)
            'effective_to',           // Optional: e.g., 2025-12-31
            'status',                 // Optional: draft, active, archived, superseded (default: draft)
            'description',            // Optional: Service description
            'terms_and_conditions',   // Optional: T&C text
            'requires_client_approval', // Optional: yes/no, true/false, 1/0
            'is_negotiable',          // Optional: yes/no, true/false, 1/0
            'approved_at',            // Optional: Approval timestamp (for active fees)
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
            'D' => 15,  // service_tier
            'E' => 15,  // pricing_model
            'F' => 15,  // base_amount
            'G' => 10,  // currency
            'H' => 15,  // exchange_rate
            'I' => 15,  // minimum_amount
            'J' => 15,  // maximum_amount
            'K' => 12,  // hourly_rate
            'L' => 15,  // estimated_hours
            'M' => 15,  // percentage_rate
            'N' => 15,  // effective_from
            'O' => 15,  // effective_to
            'P' => 12,  // status
            'Q' => 40,  // description
            'R' => 40,  // terms_and_conditions
            'S' => 20,  // requires_client_approval
            'T' => 15,  // is_negotiable
            'U' => 20,  // approved_at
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
                    'startColor' => ['rgb' => '70AD47'],
                ],
            ],
            // Style sample data rows
            2 => ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']]],
            3 => ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']]],
            4 => ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']]],
        ];
    }
}

