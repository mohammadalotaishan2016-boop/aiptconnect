@extends('hr::layouts.app')

@section('title', 'Leave Balance Dashboard - HR Team')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Leave Balance Dashboard</h1>
                    <p class="text-muted mb-0">Overview of all leave balances for {{ date('Y') }}</p>
                </div>
                <div>
                    <a href="{{ route('hr.leave-balances.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-list me-2"></i>View All Balances
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $stats['total_employees_with_balances'] }}</h3>
                            <p class="stats-label mb-0">Employees with Balances</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-users fa-2x text-primary opacity-75"></i>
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
                            <h3 class="stats-number text-info">{{ number_format($stats['total_vacation_days'], 0) }}</h3>
                            <p class="stats-label mb-0">Total Vacation Days</p>
                            <small class="text-muted">Used: {{ number_format($stats['total_used_vacation_days'], 0) }}</small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-calendar-check fa-2x text-info opacity-75"></i>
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
                            <h3 class="stats-number text-warning">{{ number_format($stats['total_sick_days'], 0) }}</h3>
                            <p class="stats-label mb-0">Total Sick Days</p>
                            <small class="text-muted">Used: {{ number_format($stats['total_used_sick_days'], 0) }}</small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-heartbeat fa-2x text-warning opacity-75"></i>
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
                            <h3 class="stats-number text-danger">{{ $lowBalances->count() }}</h3>
                            <p class="stats-label mb-0">Low Balances (≤3 days)</p>
                            <small class="text-muted">Needs attention</small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle fa-2x text-danger opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Balances by Type -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Balances by Leave Type
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Leave Type</th>
                                    <th class="text-end">Count</th>
                                    <th class="text-end">Total Days</th>
                                    <th class="text-end">Used Days</th>
                                    <th class="text-end">Remaining Days</th>
                                    <th class="text-end">Utilization %</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($stats['balances_by_type'] as $balance)
                                    @php
                                        $remaining = (float)$balance->total_days - (float)$balance->used_days;
                                        $utilization = $balance->total_days > 0 ? round((($balance->used_days / $balance->total_days) * 100), 2) : 0;
                                    @endphp
                                    <tr>
                                        <td>
                                            <span class="badge bg-info">{{ ucfirst(str_replace('_', ' ', $balance->leave_type)) }}</span>
                                        </td>
                                        <td class="text-end">{{ $balance->count }}</td>
                                        <td class="text-end">{{ number_format((float)$balance->total_days, 2) }}</td>
                                        <td class="text-end">{{ number_format((float)$balance->used_days, 2) }}</td>
                                        <td class="text-end">
                                            <span class="badge {{ $remaining <= 3 ? 'bg-warning text-dark' : 'bg-success' }}">
                                                {{ number_format($remaining, 2) }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar {{ $utilization > 80 ? 'bg-danger' : ($utilization > 50 ? 'bg-warning' : 'bg-success') }}" 
                                                     role="progressbar" 
                                                     style="width: {{ $utilization }}%"
                                                     aria-valuenow="{{ $utilization }}" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="100">
                                                    {{ $utilization }}%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Low Balances Alert -->
    @if($lowBalances->count() > 0)
    <div class="row">
        <div class="col-12">
            <div class="card border-warning">
                <div class="card-header bg-warning text-dark">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>Low Vacation Balances (≤3 days remaining)
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Department</th>
                                    <th class="text-end">Total Days</th>
                                    <th class="text-end">Used Days</th>
                                    <th class="text-end">Remaining Days</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lowBalances as $balance)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $balance->employee?->first_name }} {{ $balance->employee?->last_name }}</div>
                                            <div class="text-muted small">{{ $balance->employee?->employee_id }}</div>
                                        </td>
                                        <td>{{ $balance->employee?->department?->name ?? 'N/A' }}</td>
                                        <td class="text-end">{{ number_format((float)$balance->total_days, 2) }}</td>
                                        <td class="text-end">{{ number_format((float)$balance->used_days, 2) }}</td>
                                        <td class="text-end">
                                            <span class="badge bg-danger">
                                                {{ number_format((float)$balance->computed_remaining_days, 2) }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('hr.leave-balances.show', $balance->id) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@push('styles')
<style>
.stats-card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    transition: all 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.stats-number {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0;
}

.stats-label {
    font-size: 0.875rem;
    color: #6c757d;
}
</style>
@endpush
@endsection
