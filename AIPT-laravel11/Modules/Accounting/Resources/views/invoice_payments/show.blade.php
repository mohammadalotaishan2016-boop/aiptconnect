@extends('accounting::layouts.app')

@section('title', 'Payment Details')

@section('header-buttons')
    <a href="{{ route('accounting.invoice_payments.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Payments
    </a>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-4">
                    <div>
                        <h4>Payment Details</h4>
                        <p class="text-muted">Payment ID: {{ $invoicePayment->id }}</p>
                    </div>
                    <div class="text-end">
                        <h3>{{ money($invoicePayment->amount, $invoicePayment->currency) }}</h3>
                        <p class="text-muted">{{ $invoicePayment->method }}</p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6>Payment Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Amount:</strong></td>
                                <td>{{ money($invoicePayment->amount, $invoicePayment->currency) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Currency:</strong></td>
                                <td>{{ $invoicePayment->currency }}</td>
                            </tr>
                            <tr>
                                <td><strong>Exchange Rate:</strong></td>
                                <td>{{ $invoicePayment->exchange_rate }}</td>
                            </tr>
                            <tr>
                                <td><strong>Payment Method:</strong></td>
                                <td>{{ $invoicePayment->method }}</td>
                            </tr>
                            <tr>
                                <td><strong>Payment Date:</strong></td>
                                <td>{{ $invoicePayment->paid_on ? $invoicePayment->paid_on->format('F j, Y') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Transaction Reference:</strong></td>
                                <td>{{ $invoicePayment->transaction_ref ?? 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h6>Invoice Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Invoice Number:</strong></td>
                                <td>
                                    <a href="{{ route('accounting.invoices.show', $invoicePayment->invoice) }}">
                                        #{{ $invoicePayment->invoice->invoice_number }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Client:</strong></td>
                                <td>
                                    <a href="{{ route('accounting.clients.show', $invoicePayment->invoice->client) }}">
                                        {{ $invoicePayment->invoice->client->name }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Invoice Date:</strong></td>
                                <td>{{ $invoicePayment->invoice->invoice_date->format('F j, Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Invoice Amount:</strong></td>
                                <td>{{ money($invoicePayment->invoice->gross_amount, $invoicePayment->invoice->currency) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Invoice Status:</strong></td>
                                <td>
                                    <span class="badge bg-{{ $invoicePayment->invoice->status === 'paid' ? 'success' : ($invoicePayment->invoice->status === 'issued' ? 'warning' : 'secondary') }}">
                                        {{ ucfirst($invoicePayment->invoice->status) }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Quick Actions</h5>
                <div class="d-grid gap-2">
                    <a href="{{ route('accounting.invoice_payments.edit', $invoicePayment) }}" class="btn btn-outline-primary text-start">
                        <i class="fas fa-edit me-2"></i> Edit Payment
                    </a>
                    <a href="{{ route('accounting.invoices.show', $invoicePayment->invoice) }}" class="btn btn-outline-info text-start">
                        <i class="fas fa-file-invoice me-2"></i> View Invoice
                    </a>
                    <a href="{{ route('accounting.clients.show', $invoicePayment->invoice->client) }}" class="btn btn-outline-secondary text-start">
                        <i class="fas fa-user me-2"></i> View Client
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
