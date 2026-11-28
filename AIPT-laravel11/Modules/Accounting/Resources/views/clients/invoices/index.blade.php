@extends('accounting::layouts.app')

@section('title', 'Client Invoices')

@section('header-buttons')
    <a href="{{ route('accounting.invoices.create') }}?client_id={{ $client->id }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Create Invoice
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0">
                    <i class="fas fa-file-invoice me-2"></i>
                    Invoices for {{ $client->name }}
                </h5>
                <small class="text-muted">Client Reference: {{ $client->reference }}</small>
            </div>
            <div class="col-md-6">
                <form method="GET" action="{{ route('accounting.clients.invoices.index', $client) }}">
                    <div class="input-group">
                        <input type="text"
                               class="form-control"
                               name="search"
                               value="{{ $search ?? '' }}"
                               placeholder="Search invoices (number, AIPT ref, client ref, notes)...">
                        <button class="btn btn-outline-secondary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                        @if(!empty($search))
                            <a class="btn btn-outline-danger" href="{{ route('accounting.clients.invoices.index', $client) }}">
                                <i class="fas fa-times"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="card-body">
        @if($invoices->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover" id="invoicesTable">
                    <thead class="table-light">
                        <tr>
                            <th>Invoice #</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Tax</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $invoice)
                            <tr>
                                <td>
                                    <strong>{{ $invoice->invoice_number }}</strong>
                                </td>
                                <td>{{ $invoice->invoice_date->format('M d, Y') }}</td>
                                <td>
                                    <span class="fw-bold">${{ number_format($invoice->gross_amount, 2) }}</span>
                                    @if($invoice->discount_amount > 0)
                                        <br><small class="text-muted">Discount: ${{ number_format($invoice->discount_amount, 2) }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($invoice->tax_amount > 0)
                                        <span class="text-muted">${{ number_format($invoice->tax_amount, 2) }}</span>
                                        <br><small class="text-muted">{{ $invoice->tax_percentage }}%</small>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @switch($invoice->status)
                                        @case('draft')
                                            <span class="badge bg-secondary">Draft</span>
                                            @break
                                        @case('issued')
                                            <span class="badge bg-warning">Issued</span>
                                            @break
                                        @case('paid')
                                            <span class="badge bg-success">Paid</span>
                                            @break
                                        @case('paid_partial')
                                            <span class="badge bg-info">Partially Paid</span>
                                            @break
                                        @case('cancelled')
                                            <span class="badge bg-danger">Cancelled</span>
                                            @break
                                        @default
                                            <span class="badge bg-secondary">{{ ucfirst($invoice->status) }}</span>
                                    @endswitch
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('accounting.invoices.show', $invoice) }}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('accounting.invoices.edit', $invoice) }}" 
                                           class="btn btn-sm btn-outline-warning" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if($invoice->status === 'draft')
                                            <form action="{{ route('accounting.invoices.mark-as-issued', $invoice) }}" 
                                                  method="POST" 
                                                  class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Mark as Issued">
                                                    <i class="fas fa-paper-plane"></i>
                                                </button>
                                            </form>
                                        @endif
                                        @if($invoice->status === 'issued')
                                            <form action="{{ route('accounting.invoices.mark-as-paid', $invoice) }}" 
                                                  method="POST" 
                                                  class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Mark as Paid">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                        @endif
                                        @if($invoice->status === 'draft')
                                            <form action="{{ route('accounting.invoices.mark-as-cancelled', $invoice) }}" 
                                                  method="POST" 
                                                  class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancel">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">
                    Showing {{ $invoices->count() }} of {{ $invoices->total() }} invoices
                </div>
                @if($invoices->hasPages())
                    {{ $invoices->links() }}
                @endif
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No invoices found</h5>
                <p class="text-muted">This client doesn't have any invoices yet.</p>
                <a href="{{ route('accounting.invoices.create') }}?client_id={{ $client->id }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Create First Invoice
                </a>
            </div>
        @endif
    </div>
</div>

<!-- Summary Card -->
<div class="row mt-4">
    <div class="col-md-3">
        <div class="card border-left-primary">
            <div class="card-body text-center">
                <h4 class="text-primary mb-1">{{ $totalInvoices ?? $invoices->total() }}</h4>
                <small class="text-muted">Total Invoices</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-success">
            <div class="card-body text-center">
                <h4 class="text-success mb-1">${{ number_format($totalAmount ?? 0, 2) }}</h4>
                <small class="text-muted">Total Amount</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-warning">
            <div class="card-body text-center">
                <h4 class="text-warning mb-1">{{ $pendingCount ?? 0 }}</h4>
                <small class="text-muted">Pending Payment</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-info">
            <div class="card-body text-center">
                <h4 class="text-info mb-1">{{ $paidCount ?? 0 }}</h4>
                <small class="text-muted">Paid Invoices</small>
            </div>
        </div>
    </div>
</div>
@endsection