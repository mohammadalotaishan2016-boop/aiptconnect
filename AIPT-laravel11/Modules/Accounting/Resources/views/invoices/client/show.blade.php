@extends('accounting::layouts.app')

@section('title', 'Invoice #' . $invoice->invoice_number . ' - Client')

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Client for Invoice #{{ $invoice->invoice_number }}</h5>
            <div>
                <a href="{{ route('accounting.invoices.show', $invoice) }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Invoice
                </a>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">{{ $invoice->client->name }}</h5>
                <p class="card-text">
                    <strong>Reference:</strong> {{ $invoice->client->reference }}<br>
                    <strong>Email:</strong> {{ $invoice->client->email }}<br>
                    <strong>Phone:</strong> {{ $invoice->client->phone }}
                </p>
                
                <div class="mb-3">
                    <strong>Billing Address:</strong>
                    <p>{{ $invoice->client->billing_address }}</p>
                </div>
                
                <div class="d-flex justify-content-between">
                    <span>Total Invoices</span>
                    <span class="badge bg-primary">{{ $invoice->client->invoices_count }}</span>
                </div>
                
                <div class="mt-3">
                    <a href="{{ route('accounting.clients.show', $invoice->client) }}" 
                       class="btn btn-sm btn-primary">
                        <i class="fas fa-eye me-2"></i>View Client
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection