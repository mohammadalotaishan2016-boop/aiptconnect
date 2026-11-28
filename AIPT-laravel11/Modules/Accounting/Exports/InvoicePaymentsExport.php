<?php

namespace Modules\Accounting\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Modules\Accounting\Enums\PaymentMethod;

class InvoicePaymentsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $payments;

    public function __construct($payments)
    {
        $this->payments = $payments;
    }

    public function collection()
    {
        return $this->payments;
    }

    public function headings(): array
    {
        return [
            'Invoice #',
            'Client',
            'Date',
            'Method',
            'Amount',
            'Currency',
            'Exchange Rate',
            'USD Equivalent',
            'Transaction Reference',
        ];
    }

    public function map($payment): array
    {
        $usdEquiv = $payment->exchange_rate ? (float) $payment->amount / (float) $payment->exchange_rate : (float) $payment->amount;
        $invoice = $payment->invoice ?? null;
        $clientName = $invoice && $invoice->client ? $invoice->client->name : '';
        return [
            $invoice ? $invoice->invoice_number : $payment->invoice_id,
            $clientName,
            $payment->paid_on ? $payment->paid_on->format('Y-m-d') : '',
            PaymentMethod::label($payment->method),
            $payment->amount,
            $payment->currency ?? 'USD',
            $payment->exchange_rate ?? 1,
            round($usdEquiv, 2),
            $payment->transaction_ref ?? '',
        ];
    }
}
