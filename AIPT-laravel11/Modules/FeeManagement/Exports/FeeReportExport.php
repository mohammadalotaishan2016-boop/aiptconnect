<?php

namespace Modules\FeeManagement\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class FeeReportExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle, ShouldAutoSize
{
    protected $data;
    protected $type;

    public function __construct($data, $type = 'official')
    {
        $this->data = $data;
        $this->type = $type;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        if ($this->type === 'combined') {
            // Merge both collections
            $official = collect($this->data['official'] ?? [])->map(function($fee) {
                $fee->fee_classification = 'Official';
                return $fee;
            });
            
            $attorney = collect($this->data['attorney'] ?? [])->map(function($fee) {
                $fee->fee_classification = 'Attorney';
                return $fee;
            });
            
            return $official->merge($attorney);
        }
        
        return collect($this->data);
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        if ($this->type === 'official' || $this->type === 'combined') {
            return [
                'ID',
                'Fee Classification',
                'Fee Category',
                'Fee Type',
                'Country',
                'Jurisdiction',
                'Official Body',
                'Base Amount',
                'Currency',
                'Amount (USD)',
                'Effective From',
                'Effective To',
                'Status',
                'Reference Number',
                'Source URL',
                'Approved By',
                'Approved Date',
            ];
        } elseif ($this->type === 'attorney') {
            return [
                'ID',
                'Fee Category',
                'Fee Type',
                'Country',
                'Service Tier',
                'Pricing Model',
                'Base Amount',
                'Currency',
                'Amount (USD)',
                'Hourly Rate',
                'Min Hours',
                'Max Hours',
                'Effective From',
                'Effective To',
                'Status',
                'Description',
                'Is Negotiable',
                'Approved By',
                'Approved Date',
            ];
        }
        
        return [];
    }

    /**
     * @param mixed $fee
     * @return array
     */
    public function map($fee): array
    {
        if ($this->type === 'official' || ($this->type === 'combined' && isset($fee->official_body))) {
            return [
                $fee->id,
                $fee->fee_classification ?? 'Official',
                $fee->feeType->category->name ?? 'N/A',
                $fee->feeType->name ?? 'N/A',
                $fee->country->name ?? 'Global',
                $fee->jurisdiction ?? 'N/A',
                $fee->official_body ?? 'N/A',
                number_format($fee->base_amount, 2),
                $fee->currency,
                number_format($fee->base_amount * $fee->exchange_rate, 2),
                $fee->effective_from ? $fee->effective_from->format('Y-m-d') : 'N/A',
                $fee->effective_to ? $fee->effective_to->format('Y-m-d') : 'No Expiry',
                ucfirst($fee->status),
                $fee->reference_number ?? 'N/A',
                $fee->source_url ?? 'N/A',
                $fee->approver->name ?? 'N/A',
                $fee->approved_at ? $fee->approved_at->format('Y-m-d H:i') : 'N/A',
            ];
        } elseif ($this->type === 'attorney' || ($this->type === 'combined' && isset($fee->service_tier))) {
            return [
                $fee->id,
                $fee->fee_classification ?? 'Attorney',
                $fee->feeType->category->name ?? 'N/A',
                $fee->feeType->name ?? 'N/A',
                $fee->country->name ?? 'Global',
                $fee->service_tier ?? 'N/A',
                ucfirst($fee->pricing_model),
                number_format($fee->base_amount, 2),
                $fee->currency,
                number_format($fee->base_amount * $fee->exchange_rate, 2),
                $fee->hourly_rate ? number_format($fee->hourly_rate, 2) : 'N/A',
                $fee->minimum_hours ?? 'N/A',
                $fee->maximum_hours ?? 'N/A',
                $fee->effective_from ? $fee->effective_from->format('Y-m-d') : 'N/A',
                $fee->effective_to ? $fee->effective_to->format('Y-m-d') : 'No Expiry',
                ucfirst($fee->status),
                $fee->description ?? 'N/A',
                $fee->is_negotiable ? 'Yes' : 'No',
                $fee->approver->name ?? 'N/A',
                $fee->approved_at ? $fee->approved_at->format('Y-m-d H:i') : 'N/A',
            ];
        }

        return [];
    }

    /**
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row as bold text
            1 => [
                'font' => ['bold' => true, 'size' => 12],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4']
                ],
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    /**
     * @return string
     */
    public function title(): string
    {
        if ($this->type === 'official') {
            return 'Official Fees Report';
        } elseif ($this->type === 'attorney') {
            return 'Attorney Fees Report';
        } elseif ($this->type === 'combined') {
            return 'Combined Fees Report';
        }
        
        return 'Fee Report';
    }
}

