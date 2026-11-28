@extends('accounting::layouts.app')

@section('title', 'Accounting Dashboard')

@section('content')
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title text-muted">TOTAL CLIENTS</h5>
                        <h3 class="mb-0">{{ $stats['total_clients'] }}</h3>
                    </div>
                    <div class="icon-shape bg-primary text-white rounded-circle">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title text-muted">TOTAL INVOICES</h5>
                        <h3 class="mb-0">{{ $stats['total_invoices'] }}</h3>
                    </div>
                    <div class="icon-shape bg-success text-white rounded-circle">
                        <i class="fas fa-file-invoice fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title text-muted">PENDING</h5>
                        <h3 class="mb-0">{{ $stats['pending_invoices'] }}</h3>
                    </div>
                    <div class="icon-shape bg-warning text-white rounded-circle">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="card-title text-muted">TOTAL REVENUE</h5>
                        <h3 class="mb-0">${{ number_format($stats['total_revenue'], 2) }}</h3>
                    </div>
                    <div class="icon-shape bg-info text-white rounded-circle">
                        <i class="fas fa-dollar-sign fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Invoices</h5>
                <a href="{{ route('accounting.invoices.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice #</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recent_invoices as $invoice)
                            <tr>
                                <td><a href="{{ route('accounting.invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a></td>
                                <td>{{ $invoice->client->name }}</td>
                                <td>{{ $invoice->invoice_date ? $invoice->invoice_date->format('M d, Y') : 'N/A' }}</td>
                                <td>${{ number_format($invoice->gross_amount, 2) }}</td>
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
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">Recent Payments</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    @foreach($recent_payments as $payment)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <h6 class="mb-0">Payment #{{ $payment->id }}</h6>
                            <small class="text-muted">
                                {{ $payment->invoice->client->name }} · 
                                {{ $payment->paid_on ? $payment->paid_on->format('M d, Y') : 'N/A' }}
                            </small>
                        </div>
                        <div class="text-end">
                            <span class="d-block text-success fw-bold">${{ number_format($payment->amount, 2) }}</span>
                            <small class="text-muted">{{ $payment->invoice->invoice_number ?? 'N/A' }}</small>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection