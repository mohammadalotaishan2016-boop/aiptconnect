@extends('hr::layouts.app')

@section('title', 'Payroll Reports')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.reports.index') }}">Reports</a></li>
                        <li class="breadcrumb-item active">Payroll Reports</li>
                    </ol>
                </div>
                <h4 class="page-title">Payroll Reports</h4>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Filters</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.reports.payroll') }}" class="row g-3">
                        <div class="col-md-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="{{ $startDate }}">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="{{ $endDate }}">
                        </div>
                        <div class="col-md-3">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select" id="department_id" name="department_id">
                                <option value="">All Departments</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" {{ $departmentId == $department->id ? 'selected' : 'selected' }}>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="processed" {{ request('status') == 'processed' ? 'selected' : '' }}>Processed</option>
                                <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-1"></i> Apply Filters
                            </button>
                            <a href="{{ route('hr.reports.payroll') }}" class="btn btn-secondary">
                                <i class="fas fa-undo me-1"></i> Reset
                            </a>
                            <a href="{{ route('hr.reports.export', 'payroll') }}?start_date={{ $startDate }}&end_date={{ $endDate }}&department_id={{ $departmentId }}" class="btn btn-success">
                                <i class="fas fa-download me-1"></i> Export Report
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ number_format($report['total_payrolls']) }}</h3>
                            <p class="stats-label mb-0">Total Payrolls</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-file-invoice-dollar fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-success">{{ number_format($report['total_gross_pay'], 2) }}</h3>
                            <p class="stats-label mb-0">Total Gross Pay</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-money-bill-wave fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-info">{{ number_format($report['total_net_pay'], 2) }}</h3>
                            <p class="stats-label mb-0">Total Net Pay</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-hand-holding-usd fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-warning">{{ number_format($report['total_taxes'], 2) }}</h3>
                            <p class="stats-label mb-0">Total Taxes</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-percentage fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
        <!-- Department Breakdown -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payroll by Department</h5>
                </div>
                <div class="card-body">
                    @if(count($report['by_department']) > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Count</th>
                                        <th>Gross Pay</th>
                                        <th>Net Pay</th>
                                        <th>Avg Net Pay</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['by_department'] as $deptName => $deptData)
                                        <tr>
                                            <td><strong>{{ $deptName ?: 'Unassigned' }}</strong></td>
                                            <td>{{ $deptData['count'] }}</td>
                                            <td>{{ number_format($deptData['gross_pay'], 2) }}</td>
                                            <td>{{ number_format($deptData['net_pay'], 2) }}</td>
                                            <td>{{ number_format($deptData['average_net_pay'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-chart-pie fa-3x mb-3"></i>
                            <p>No department data available for the selected period.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Status Breakdown -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payroll by Status</h5>
                </div>
                <div class="card-body">
                    @if(count($report['by_status']) > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Status</th>
                                        <th>Count</th>
                                        <th>Total Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['by_status'] as $status => $statusData)
                                        <tr>
                                            <td>
                                                <span class="badge bg-{{ $status == 'paid' ? 'success' : ($status == 'processed' ? 'info' : ($status == 'draft' ? 'warning' : 'danger')) }}">
                                                    {{ ucfirst($status) }}
                                                </span>
                                            </td>
                                            <td>{{ $statusData['count'] }}</td>
                                            <td>{{ number_format($statusData['total_amount'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-chart-bar fa-3x mb-3"></i>
                            <p>No status data available for the selected period.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Trends -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Monthly Payroll Trends</h5>
                </div>
                <div class="card-body">
                    @if(count($report['monthly_trends']) > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Total Gross Pay</th>
                                        <th>Total Net Pay</th>
                                        <th>Payroll Count</th>
                                        <th>Average Net Pay</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['monthly_trends'] as $trend)
                                        <tr>
                                            <td><strong>{{ $trend['month'] }}</strong></td>
                                            <td>{{ number_format($trend['total_gross'], 2) }}</td>
                                            <td>{{ number_format($trend['total_net'], 2) }}</td>
                                            <td>{{ $trend['count'] }}</td>
                                            <td>{{ number_format($trend['total_net'] / max($trend['count'], 1), 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-chart-line fa-3x mb-3"></i>
                            <p>No monthly trend data available for the selected period.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Insights -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payroll Insights</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Key Metrics</h6>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-calculator text-primary me-2"></i> <strong>Tax Rate:</strong> {{ $report['total_payrolls'] > 0 ? number_format(($report['total_taxes'] / $report['total_gross_pay']) * 100, 2) : 0 }}%</li>
                                <li><i class="fas fa-percentage text-success me-2"></i> <strong>Deduction Rate:</strong> {{ $report['total_gross_pay'] > 0 ? number_format(($report['total_deductions'] / $report['total_gross_pay']) * 100, 2) : 0 }}%</li>
                                <li><i class="fas fa-chart-line text-info me-2"></i> <strong>Average Gross Pay:</strong> {{ $report['total_payrolls'] > 0 ? number_format($report['total_gross_pay'] / $report['total_payrolls'], 2) : 0 }}</li>
                                <li><i class="fas fa-chart-line text-warning me-2"></i> <strong>Average Net Pay:</strong> {{ $report['total_payrolls'] > 0 ? number_format($report['total_net_pay'] / $report['total_payrolls'], 2) : 0 }}</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Period Summary</h6>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-calendar text-primary me-2"></i> <strong>Period:</strong> {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}</li>
                                <li><i class="fas fa-filter text-success me-2"></i> <strong>Department:</strong> {{ $departmentId ? $departments->find($departmentId)->name : 'All Departments' }}</li>
                                <li><i class="fas fa-clock text-info me-2"></i> <strong>Generated:</strong> {{ now()->format('M d, Y H:i') }}</li>
                                <li><i class="fas fa-user text-warning me-2"></i> <strong>Generated By:</strong> {{ auth()->user()->name ?? 'System' }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize any charts or additional functionality here
    console.log('Payroll report loaded successfully');
});
</script>
@endpush

@push('styles')
<style>
.stats-card {
    transition: transform 0.2s ease-in-out;
}

.stats-card:hover {
    transform: translateY(-2px);
}

.stats-number {
    font-size: 1.8rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.stats-label {
    color: #6c757d;
    font-size: 0.875rem;
}

.table th {
    font-weight: 600;
    background-color: #f8f9fa;
}

.badge {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
}
</style>
@endpush
@endsection
