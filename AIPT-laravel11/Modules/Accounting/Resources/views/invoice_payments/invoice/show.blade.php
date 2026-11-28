@extends('accounting::layouts.app')

@php
use Modules\Accounting\Enums\PaymentMethod;
@endphp

@section('title', 'Payment Invoice Details')

@section('header-buttons')
    <a href="{{ route('accounting.invoice_payments.show', $invoicePayment) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Payment
    </a>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-file-invoice me-2"></i>
                    Invoice Details for Payment #{{ $invoicePayment->id }}
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Invoice Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Invoice Number:</strong></td>
                                <td>
                                    <a href="{{ route('accounting.invoices.show', $invoice) }}">
                                        #{{ $invoice->invoice_number }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Client:</strong></td>
                                <td>
                                    <a href="{{ route('accounting.clients.show', $invoice->client) }}">
                                        {{ $invoice->client->name }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Invoice Date:</strong></td>
                                <td>{{ $invoice->invoice_date->format('M d, Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <span class="badge bg-{{ $invoice->status_color }}">
                                        {{ ucfirst($invoice->status) }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Financial Summary</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Gross Amount:</strong></td>
                                <td>{{ money($invoice->gross_amount, $invoice->currency) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Tax Amount:</strong></td>
                                <td>{{ money($invoice->tax_amount, $invoice->currency) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Discount:</strong></td>
                                <td>{{ money($invoice->discount_amount, $invoice->currency) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Balance Due:</strong></td>
                                <td>
                                    <span class="text-{{ $invoice->balance > 0 ? 'danger' : 'success' }}">
                                        {{ money($invoice->balance, $invoice->currency) }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if($invoice->notes)
                <div class="mt-4">
                    <h6 class="text-muted">Notes</h6>
                    <div class="alert alert-light">
                        {{ $invoice->notes }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-credit-card me-2"></i>
                    Payment Summary
                </h6>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <h3 class="text-success">{{ money($invoicePayment->amount, $invoicePayment->currency) }}</h3>
                    <p class="text-muted mb-0">Payment Amount</p>
                </div>
                
                <table class="table table-sm">
                    <tr>
                        <td><strong>Method:</strong></td>
                        <td>{{ PaymentMethod::label($invoicePayment->method) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Date:</strong></td>
                        <td>{{ $invoicePayment->paid_on ? $invoicePayment->paid_on->format('M d, Y') : 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Currency:</strong></td>
                        <td>{{ $invoicePayment->currency }}</td>
                    </tr>
                    <tr>
                        <td><strong>Exchange Rate:</strong></td>
                        <td>{{ number_format($invoicePayment->exchange_rate, 8) }}</td>
                    </tr>
                    @if($invoicePayment->transaction_ref)
                    <tr>
                        <td><strong>Reference:</strong></td>
                        <td>{{ $invoicePayment->transaction_ref }}</td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>
        
        <div class="card shadow-sm mt-3">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-list me-2"></i>
                    All Payments
                </h6>
            </div>
            <div class="card-body">
                @if($invoice->payments->count() > 0)
                    <div class="list-group list-group-flush">
                        @foreach($invoice->payments as $payment)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted">{{ $payment->paid_on ? $payment->paid_on->format('M d, Y') : 'N/A' }}</small><br>
                                    {{ PaymentMethod::label($payment->method) }}
                                </div>
                                <div class="text-end">
                                    <strong>{{ money($payment->amount, $payment->currency) }}</strong>
                                    @if($payment->id == $invoicePayment->id)
                                        <span class="badge bg-primary ms-1">Current</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted text-center mb-0">No payments recorded</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
