@extends('accounting::layouts.app')

@section('title', 'Invoice Reports')

@section('header-buttons')
    <div class="d-flex gap-2">
        <a href="{{ route('accounting.reports.invoices.export', request()->only(['start_date', 'end_date', 'client_id', 'issuer_branch_id', 'status', 'payment_status'])) }}" class="btn btn-success">
            <i class="fas fa-file-excel me-2"></i>Export Excel
        </a>
        <button type="button" class="btn btn-info" onclick="printReport()">
            <i class="fas fa-print me-2"></i>Print
        </button>
    </div>
@endsection

@section('content')
<div class="row">
    <!-- Filters -->
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-filter me-2"></i>Filters
                </h6>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('accounting.reports.invoices') }}" id="filterForm">
                    <div class="row">
                        <div class="col-md-2">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" 
                                   class="form-control" 
                                   id="start_date" 
                                   name="start_date" 
                                   value="{{ request('start_date') }}">
                        </div>
                        <div class="col-md-2">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" 
                                   class="form-control" 
                                   id="end_date" 
                                   name="end_date" 
                                   value="{{ request('end_date') }}">
                        </div>
                        <div class="col-md-2">
                            <label for="client_id" class="form-label">Client</label>
                            <select class="form-select select2" id="client_id" name="client_id" style="width:100%">
                                <option value="">All Clients</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" 
                                            {{ request('client_id') == $client->id ? 'selected' : '' }}>
                                        {{ $client->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="issuer_branch_id" class="form-label">Issuer Branch</label>
                            <select class="form-select select2" id="issuer_branch_id" name="issuer_branch_id" style="width:100%">
                                <option value="">All Branches</option>
                                @foreach($issuerBranches as $branch)
                                    <option value="{{ $branch->id }}" 
                                            {{ request('issuer_branch_id') == $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select select2" id="status" name="status" style="width:100%">
                                <option value="">All Statuses</option>
                                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="issued" {{ request('status') == 'issued' ? 'selected' : '' }}>Issued</option>
                                <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                <option value="paid_partial" {{ request('status') == 'paid_partial' ? 'selected' : '' }}>Partially Paid</option>
                                <option value="non_paid" {{ request('status') == 'non_paid' ? 'selected' : '' }}>Non Paid</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="payment_status" class="form-label">Payment Status</label>
                            <select class="form-select select2" id="payment_status" name="payment_status" style="width:100%">
                                <option value="">All</option>
                                <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="unpaid" {{ request('payment_status') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                                <option value="partial" {{ request('payment_status') == 'partial' ? 'selected' : '' }}>Partial</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Apply Filters
                            </button>
                            <a href="{{ route('accounting.reports.invoices') }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>Clear Filters
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="col-md-12 mb-4">
        <div class="row">
            <div class="col-md-2">
                <div class="card border-left-primary">
                    <div class="card-body text-center">
                        <h4 class="text-primary mb-1">{{ number_format($summary['total_invoices']) }}</h4>
                        <small class="text-muted">Total Invoices</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card border-left-success">
                    <div class="card-body text-center">
                        <h4 class="text-success mb-1">{{ money($summary['total_amount']) }}</h4>
                        <small class="text-muted">Total Amount</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card border-left-info">
                    <div class="card-body text-center">
                        <h4 class="text-info mb-1">{{ money($summary['paid_amount']) }}</h4>
                        <small class="text-muted">Paid Amount</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card border-left-warning">
                    <div class="card-body text-center">
                        <h4 class="text-warning mb-1">{{ money($summary['pending_amount']) }}</h4>
                        <small class="text-muted">Pending Amount</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card border-left-danger">
                    <div class="card-body text-center">
                        <h4 class="text-danger mb-1">{{ money($summary['overdue_amount']) }}</h4>
                        <small class="text-muted">Overdue Amount</small>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card border-left-secondary">
                    <div class="card-body text-center">
                        <h4 class="text-secondary mb-1">{{ money($summary['total_tax']) }}</h4>
                        <small class="text-muted">Total Tax</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>Status Distribution
                </h6>
            </div>
            <div class="card-body">
                <canvas id="statusChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-chart-line me-2"></i>Monthly Revenue
                </h6>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Invoices Table -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-list me-2"></i>Invoice Details
                </h6>
            </div>
            <div class="card-body">
                @if($invoices->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Client</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invoices as $invoice)
                                    <tr>
                                        <td>
                                            <strong>{{ $invoice->invoice_number }}</strong>
                                        </td>
                                        <td>
                                            <a href="{{ route('accounting.clients.show', $invoice->client) }}" 
                                               class="text-decoration-none">
                                                {{ $invoice->client->name }}
                                            </a>
                                        </td>
                                        <td>{{ $invoice->invoice_date ? $invoice->invoice_date->format('M d, Y') : 'N/A' }}</td>
                                        <td>
                                            <strong>{{ money($invoice->gross_amount, $invoice->currency) }}</strong>
                                            @if($invoice->discount_amount > 0)
                                                <br><small class="text-muted">Discount: {{ money($invoice->discount_amount, $invoice->currency) }}</small>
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
                                            @if($invoice->balance <= 0)
                                                <span class="badge bg-success">Fully Paid</span>
                                            @elseif($invoice->payments->count() > 0)
                                                <span class="badge bg-warning">Partially Paid</span>
                                            @else
                                                <span class="badge bg-danger">Unpaid</span>
                                            @endif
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
                        {{ $invoices->appends(request()->query())->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No invoices found</h5>
                        <p class="text-muted">Try adjusting your filters to see more results.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Status Distribution Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
const statusChart = new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: {!! json_encode(array_keys($statusDistribution->toArray())) !!},
        datasets: [{
            data: {!! json_encode(array_values($statusDistribution->toArray())) !!},
            backgroundColor: [
                '#6c757d', // Draft
                '#ffc107', // Issued
                '#28a745', // Paid
                '#17a2b8', // Partially Paid
                '#dc3545', // Cancelled
                '#6f42c1'  // Non Paid
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Monthly Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
const revenueChart = new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: {!! json_encode(array_keys($monthlyRevenue)) !!},
        datasets: [{
            label: 'Monthly Revenue',
            data: {!! json_encode(array_values($monthlyRevenue)) !!},
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

function printReport() {
    window.print();
}
</script>
@endsection 