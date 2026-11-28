@extends('hr::layouts.app')

@section('title', 'Leave Balance Dashboard - Manager')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">Department Leave Balance Dashboard</h1>
                    <p class="text-muted mb-0">Overview of leave balances for your department ({{ date('Y') }})</p>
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
        <div class="col-xl-4 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $stats['department_employees_with_balances'] }}</h3>
                            <p class="stats-label mb-0">Employees with Balances</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-users fa-2x text-primary opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-info">{{ number_format($stats['department_vacation_days'], 0) }}</h3>
                            <p class="stats-label mb-0">Total Vacation Days</p>
                            <small class="text-muted">Used: {{ number_format($stats['department_used_vacation_days'], 0) }}</small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-calendar-check fa-2x text-info opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-success">
                                {{ number_format($stats['department_vacation_days'] - $stats['department_used_vacation_days'], 0) }}
                            </h3>
                            <p class="stats-label mb-0">Remaining Vacation Days</p>
                            <small class="text-muted">
                                {{ $stats['department_vacation_days'] > 0 ? number_format((($stats['department_vacation_days'] - $stats['department_used_vacation_days']) / $stats['department_vacation_days']) * 100, 1) : 0 }}% available
                            </small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clock fa-2x text-success opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Department Balances -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>Department Leave Balances
                    </h5>
                </div>
                <div class="card-body">
                    @if($departmentBalances->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Leave Type</th>
                                        <th class="text-end">Total Days</th>
                                        <th class="text-end">Used Days</th>
                                        <th class="text-end">Remaining Days</th>
                                        <th class="text-end">Utilization</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($departmentBalances as $balance)
                                        @php
                                            $remaining = (float)$balance->computed_remaining_days;
                                            $utilization = $balance->total_days > 0 ? round((($balance->used_days / $balance->total_days) * 100), 2) : 0;
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $balance->employee?->first_name }} {{ $balance->employee?->last_name }}</div>
                                                <div class="text-muted small">{{ $balance->employee?->employee_id }}</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">{{ ucfirst(str_replace('_', ' ', $balance->leave_type)) }}</span>
                                            </td>
                                            <td class="text-end">{{ number_format((float)$balance->total_days, 2) }}</td>
                                            <td class="text-end">{{ number_format((float)$balance->used_days, 2) }}</td>
                                            <td class="text-end">
                                                <span class="badge {{ $remaining <= 3 ? 'bg-warning text-dark' : 'bg-success' }}">
                                                    {{ number_format($remaining, 2) }}
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="progress" style="height: 20px; width: 100px; margin-left: auto;">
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
                                            <td>
                                                <a href="{{ route('hr.leave-balances.show', $balance->id) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-balance-scale fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No leave balances found</h5>
                            <p class="text-muted">No employees in your department have leave balances for {{ date('Y') }}.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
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
