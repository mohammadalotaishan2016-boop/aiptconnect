@extends('accounting::layouts.app')

@section('title', 'Invoice Details')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0">
                            <i class="fas fa-file-invoice me-2"></i>
                            Invoice Details
                        </h5>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="{{ route('accounting.invoices.show', $invoice->id) }}" class="btn btn-primary">
                            <i class="fas fa-eye me-2"></i>View Full Invoice
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Invoice Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Invoice Number:</strong></td>
                                <td>INV-{{ str_pad($invoice->id, 6, '0', STR_PAD_LEFT) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Date:</strong></td>
                                <td>{{ $invoice->invoice_date ? $invoice->invoice_date->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Due Date:</strong></td>
                                <td>{{ $invoice->due_date ? $invoice->due_date->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <span class="badge 
                                        @if($invoice->status == 'paid') bg-success 
                                        @elseif($invoice->status == 'issued') bg-warning 
                                        @elseif($invoice->status == 'draft') bg-secondary 
                                        @else bg-danger @endif">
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
                                <td>${{ number_format($invoice->gross_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Tax Amount:</strong></td>
                                <td>${{ number_format($invoice->tax_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Net Amount:</strong></td>
                                <td>${{ number_format($invoice->net_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Paid Amount:</strong></td>
                                <td>${{ number_format($invoice->paid_amount, 2) }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
