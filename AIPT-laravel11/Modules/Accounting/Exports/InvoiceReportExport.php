<?php

namespace Modules\Accounting\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class InvoiceReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $invoices;

    public function __construct($invoices)
    {
        $this->invoices = $invoices;
    }

    public function collection()
    {
        return $this->invoices;
    }

    public function headings(): array
    {
        return [
            'Invoice #',
            'Client',
            'Client Reference',
            'Date',
            'Gross Amount',
            'Currency',
            'Status',
            'Payment Status',
            'Balance',
        ];
    }

    public function map($invoice): array
    {
        $paymentStatus = $invoice->balance <= 0 ? 'Fully Paid' : ($invoice->payments->count() > 0 ? 'Partially Paid' : 'Unpaid');
        return [
            $invoice->invoice_number,
            $invoice->client ? $invoice->client->name : '',
            $invoice->client ? $invoice->client->reference : '',
            $invoice->invoice_date ? $invoice->invoice_date->format('Y-m-d') : '',
            $invoice->gross_amount,
            $invoice->currency ?? 'USD',
            $invoice->status,
            $paymentStatus,
            $invoice->balance ?? ($invoice->gross_amount - $invoice->payments->sum('amount')),
        ];
    }
}
