<?php

namespace Modules\FeeManagement\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AttorneyFeesAdvancedExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected Collection $fees;
    protected array $columns;

    public function __construct(Collection $fees, array $columns)
    {
        $this->fees = $fees;
        $this->columns = $columns;
    }

    public function collection()
    {
        return $this->fees;
    }

    public function headings(): array
    {
        $availableColumns = [
            'procedure'        => 'Procedure',
            'country'          => 'Country',
            'service_tier'     => 'Service Tier',
            'pricing_model'    => 'Pricing Model',
            'base_amount'      => 'Base Amount',
            'currency'         => 'Currency',
            'exchange_rate'    => 'Exchange Rate',
            'amount_in_sar'    => 'Amount (SAR)',
            'minimum_amount'   => 'Minimum Amount',
            'maximum_amount'   => 'Maximum Amount',
            'hourly_rate'      => 'Hourly Rate',
            'estimated_hours'  => 'Estimated Hours',
            'percentage_rate'  => 'Percentage Rate',
            'effective_from'   => 'Effective From',
            'effective_to'     => 'Effective To',
            'status'           => 'Status',
            'description'      => 'Description',
            'created_at'       => 'Created At',
            'updated_at'       => 'Updated At',
        ];

        return collect($this->columns)
            ->map(fn($column) => $availableColumns[$column] ?? $column)
            ->toArray();
    }
    public function map($fee): array
    {
        $row = [];

        foreach ($this->columns as $column) {

            switch ($column) {

                case 'procedure':
                    $row[] = optional($fee->feeType)->name;
                    break;

                case 'country':
                    $row[] = optional($fee->country)->name;
                    break;

                default:
                    $row[] = $fee->{$column};
                    break;
            }
        }

        return $row;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0D6EFD'],
                ],
            ],
        ];
    }
}
