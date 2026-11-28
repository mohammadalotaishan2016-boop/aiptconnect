<?php

namespace Modules\FeeManagement\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Illuminate\Support\Collection;

class OfficialFeesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $fees;

    public function __construct($fees)
    {
        $this->fees = $fees;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return $this->fees;
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'ID',
            'Fee Type Code',
            'Fee Type Name',
            'Category',
            'Country Code',
            'Country Name',
            'Jurisdiction',
            'Official Body',
            'Base Amount',
            'Currency',
            'Exchange Rate',
            'Amount in SAR',
            'Effective From',
            'Effective To',
            'Status',
            'Notes',
            'Reference Number',
            'Source URL',
            'Approved By',
            'Approved At',
            'Created At',
            'Updated At',
        ];
    }

    /**
     * @param $fee
     * @return array
     */
    public function map($fee): array
    {
        return [
            $fee->id,
            $fee->feeType->code ?? '',
            $fee->feeType->name ?? '',
            $fee->feeType->category->name ?? '',
            $fee->country->code ?? '',
            $fee->country->name ?? '',
            $fee->jurisdiction,
            $fee->official_body,
            $fee->base_amount,
            $fee->currency,
            $fee->exchange_rate,
            $fee->amount_in_sar,
            $fee->effective_from ? $fee->effective_from->format('Y-m-d') : '',
            $fee->effective_to ? $fee->effective_to->format('Y-m-d') : '',
            $fee->status,
            $fee->notes,
            $fee->reference_number,
            $fee->source_url,
            $fee->approver->name ?? '',
            $fee->approved_at ? $fee->approved_at->format('Y-m-d H:i:s') : '',
            $fee->created_at->format('Y-m-d H:i:s'),
            $fee->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}

