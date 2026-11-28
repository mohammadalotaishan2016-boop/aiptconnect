@extends('accounting::layouts.app')

@section('title', 'Invoice Item Details')

@section('header-buttons')
    <a href="{{ route('accounting.invoice_items.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Items
    </a>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-4">
                    <div>
                        <h4>Invoice Item Details</h4>
                        <p class="text-muted">Item ID: {{ $invoiceItem->id }}</p>
                    </div>
                    <div class="text-end">
                        <h3>{{ money($invoiceItem->line_gross, $invoiceItem->currency) }}</h3>
                        <p class="text-muted">Total Amount</p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6>Item Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Description:</strong></td>
                                <td>{{ $invoiceItem->description }}</td>
                            </tr>
                            <tr>
                                <td><strong>Quantity:</strong></td>
                                <td>{{ $invoiceItem->quantity }}</td>
                            </tr>
                            <tr>
                                <td><strong>Unit Price:</strong></td>
                                <td>{{ money($invoiceItem->from_amount, $invoiceItem->from_currency) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Tax Percentage:</strong></td>
                                <td>{{ $invoiceItem->tax_percentage }}%</td>
                            </tr>
                            <tr>
                                <td><strong>Tax Value:</strong></td>
                                <td>{{ money($invoiceItem->tax_value, $invoiceItem->currency) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Line Net:</strong></td>
                                <td>{{ money($invoiceItem->line_net, $invoiceItem->currency) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Line Gross:</strong></td>
                                <td>{{ money($invoiceItem->line_gross, $invoiceItem->currency) }}</td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h6>Currency & Exchange</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Currency:</strong></td>
                                <td>{{ $invoiceItem->currency }}</td>
                            </tr>
                            <tr>
                                <td><strong>From Currency:</strong></td>
                                <td>{{ $invoiceItem->from_currency }}</td>
                            </tr>
                            <tr>
                                <td><strong>Exchange Rate:</strong></td>
                                <td>{{ $invoiceItem->exchange_rate }}</td>
                            </tr>
                            <tr>
                                <td><strong>To Amount:</strong></td>
                                <td>{{ money($invoiceItem->to_amount, $invoiceItem->to_currency) }}</td>
                            </tr>
                            <tr>
                                <td><strong>To Currency:</strong></td>
                                <td>{{ $invoiceItem->to_currency }}</td>
                            </tr>
                            <tr>
                                <td><strong>Created:</strong></td>
                                <td>{{ $invoiceItem->created_at->format('F j, Y g:i A') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Updated:</strong></td>
                                <td>{{ $invoiceItem->updated_at->format('F j, Y g:i A') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                @if($invoiceItem->section)
                <div class="row mt-4">
                    <div class="col-md-6">
                        <h6>Section Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Section:</strong></td>
                                <td>
                                    <a href="{{ route('accounting.sections.show', $invoiceItem->section) }}">
                                        {{ $invoiceItem->section->section_name }}
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </div>
                    @endif
                    
                    @if($invoiceItem->service)
                    <div class="col-md-6">
                        <h6>Service Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Service:</strong></td>
                                <td>
                                    <a href="{{ route('accounting.services.show', $invoiceItem->service) }}">
                                        {{ $invoiceItem->service->service_name }}
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Quick Actions</h5>
                <div class="d-grid gap-2">
                    <a href="{{ route('accounting.invoice_items.edit', $invoiceItem) }}" class="btn btn-outline-primary text-start">
                        <i class="fas fa-edit me-2"></i> Edit Item
                    </a>
                    <a href="{{ route('accounting.invoices.show', $invoiceItem->invoice) }}" class="btn btn-outline-info text-start">
                        <i class="fas fa-file-invoice me-2"></i> View Invoice
                    </a>
                    @if($invoiceItem->section)
                    <a href="{{ route('accounting.sections.show', $invoiceItem->section) }}" class="btn btn-outline-secondary text-start">
                        <i class="fas fa-folder me-2"></i> View Section
                    </a>
                    @endif
                    @if($invoiceItem->service)
                    <a href="{{ route('accounting.services.show', $invoiceItem->service) }}" class="btn btn-outline-secondary text-start">
                        <i class="fas fa-cogs me-2"></i> View Service
                    </a>
                    @endif
                </div>
            </div>
        </div>
        
        <div class="card shadow-sm mt-3">
            <div class="card-body">
                <h5 class="card-title">Invoice Information</h5>
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Invoice:</strong></td>
                        <td>
                            <a href="{{ route('accounting.invoices.show', $invoiceItem->invoice) }}">
                                #{{ $invoiceItem->invoice->invoice_number }}
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Client:</strong></td>
                        <td>
                            <a href="{{ route('accounting.clients.show', $invoiceItem->invoice->client) }}">
                                {{ $invoiceItem->invoice->client->name }}
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Invoice Date:</strong></td>
                        <td>{{ $invoiceItem->invoice->invoice_date->format('F j, Y') }}</td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>
                            <span class="badge bg-{{ $invoiceItem->invoice->status === 'paid' ? 'success' : ($invoiceItem->invoice->status === 'issued' ? 'warning' : 'secondary') }}">
                                {{ ucfirst($invoiceItem->invoice->status) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
