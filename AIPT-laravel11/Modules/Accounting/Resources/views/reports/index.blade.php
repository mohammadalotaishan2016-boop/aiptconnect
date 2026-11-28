@extends('accounting::layouts.app')

@section('title', 'Financial Reports')

@section('header-buttons')
    <div class="btn-group">
        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="fas fa-download me-2"></i>Export
        </button>
        <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="#">CSV</a></li>
            <li><a class="dropdown-item" href="#">Excel</a></li>
            <li><a class="dropdown-item" href="#">PDF</a></li>
        </ul>
    </div>
@endsection

@section('content')
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Report Filters</h5>
    </div>
    <div class="card-body">
        <form action="{{ route('accounting.reports.index') }}" method="GET">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select select2" style="width:100%">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="issued" {{ request('status') == 'issued' ? 'selected' : '' }}>Issued</option>
                        <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-12 d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                    <a href="{{ route('accounting.reports.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h5 class="mb-0">Report Summary</h5>
    </div>
    <div class="card-body">
        <div class="row text-center">
            <div class="col-md-3 border-end">
                <h2 class="text-primary">${{ number_format($summary['total_amount'], 2) }}</h2>
                <p class="text-muted mb-0">Total Amount</p>
            </div>
            <div class="col-md-3 border-end">
                <h2 class="text-success">${{ number_format($summary['tax_amount'], 2) }}</h2>
                <p class="text-muted mb-0">Tax Amount</p>
            </div>
            <div class="col-md-3 border-end">
                <h2 class="text-danger">${{ number_format($summary['discount_amount'], 2) }}</h2>
                <p class="text-muted mb-0">Discounts</p>
            </div>
            <div class="col-md-3">
                <h2 class="text-info">{{ $summary['invoice_count'] }}</h2>
                <p class="text-muted mb-0">Total Invoices</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Invoices Report</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Invoice #</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Due Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $invoice)
                    <tr>
                        <td><a href="{{ route('accounting.invoices.show', $invoice->id) }}">INV-{{ str_pad($invoice->id, 6, '0', STR_PAD_LEFT) }}</a></td>
                        <td>{{ $invoice->client->name }}</td>
                        <td>{{ $invoice->invoice_date->format('M d, Y') }}</td>
                        <td>{{ $invoice->due_date->format('M d, Y') }}</td>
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
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4">No invoices found matching your criteria</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
   
    <div class="card-footer bg-white">
        {{ $invoices->links() }}
    </div>
 
</div>
@endsection