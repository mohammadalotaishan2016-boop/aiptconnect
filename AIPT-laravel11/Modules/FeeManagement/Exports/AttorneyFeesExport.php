<?php

namespace Modules\FeeManagement\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Illuminate\Support\Collection;

class AttorneyFeesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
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
            'Service Tier',
            'Pricing Model',
            'Base Amount',
            'Currency',
            'Exchange Rate',
            'Amount in SAR',
            'Minimum Amount',
            'Maximum Amount',
            'Hourly Rate',
            'Estimated Hours',
            'Percentage Rate',
            'Effective From',
            'Effective To',
            'Status',
            'Description',
            'Terms & Conditions',
            'Requires Client Approval',
            'Is Negotiable',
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
            $fee->service_tier,
            $fee->pricing_model,
            $fee->base_amount,
            $fee->currency,
            $fee->exchange_rate,
            $fee->amount_in_sar,
            $fee->minimum_amount,
            $fee->maximum_amount,
            $fee->hourly_rate,
            $fee->estimated_hours,
            $fee->percentage_rate,
            $fee->effective_from ? $fee->effective_from->format('Y-m-d') : '',
            $fee->effective_to ? $fee->effective_to->format('Y-m-d') : '',
            $fee->status,
            $fee->description,
            $fee->terms_and_conditions,
            $fee->requires_client_approval ? 'Yes' : 'No',
            $fee->is_negotiable ? 'Yes' : 'No',
            $fee->approver->name ?? '',
            $fee->approved_at ? $fee->approved_at->format('Y-m-d H:i:s') : '',
            $fee->created_at->format('Y-m-d H:i:s'),
            $fee->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}

