@extends('hr::layouts.app')

@section('title', 'My Leave Balance Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">My Leave Balance</h1>
                    <p class="text-muted mb-0">Your leave balances for {{ date('Y') }}</p>
                </div>
                <div>
                    <a href="{{ route('hr.leave-balances.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-list me-2"></i>View All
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
                            <h3 class="stats-number text-primary">{{ $stats['total_leave_types'] }}</h3>
                            <p class="stats-label mb-0">Leave Types</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-calendar-alt fa-2x text-primary opacity-75"></i>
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
                            <h3 class="stats-number text-success">{{ number_format($stats['total_available_days'], 2) }}</h3>
                            <p class="stats-label mb-0">Available Days</p>
                            <small class="text-muted">Remaining balance</small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle fa-2x text-success opacity-75"></i>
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
                            <h3 class="stats-number text-info">{{ number_format($stats['total_used_days'], 2) }}</h3>
                            <p class="stats-label mb-0">Used Days</p>
                            <small class="text-muted">This year</small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-calendar-check fa-2x text-info opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- My Leave Balances -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-balance-scale me-2"></i>My Leave Balances
                    </h5>
                </div>
                <div class="card-body">
                    @if($myBalances->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Leave Type</th>
                                        <th class="text-end">Total Days</th>
                                        <th class="text-end">Used Days</th>
                                        <th class="text-end">Carried Over</th>
                                        <th class="text-end">Remaining Days</th>
                                        <th class="text-end">Utilization</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($myBalances as $balance)
                                        @php
                                            $remaining = (float)$balance->computed_remaining_days;
                                            $utilization = $balance->total_days > 0 ? round((($balance->used_days / $balance->total_days) * 100), 2) : 0;
                                        @endphp
                                        <tr>
                                            <td>
                                                <span class="badge bg-info fs-6">{{ ucfirst(str_replace('_', ' ', $balance->leave_type)) }}</span>
                                            </td>
                                            <td class="text-end">{{ number_format((float)$balance->total_days, 2) }}</td>
                                            <td class="text-end">{{ number_format((float)$balance->used_days, 2) }}</td>
                                            <td class="text-end">{{ number_format((float)($balance->carried_over_days ?? 0), 2) }}</td>
                                            <td class="text-end">
                                                <span class="badge {{ $remaining <= 3 ? 'bg-warning text-dark' : 'bg-success' }} fs-6">
                                                    {{ number_format($remaining, 2) }}
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="progress" style="height: 25px; width: 120px; margin-left: auto;">
                                                    <div class="progress-bar {{ $utilization > 80 ? 'bg-danger' : ($utilization > 50 ? 'bg-warning' : 'bg-success') }}" 
                                                         role="progressbar" 
                                                         style="width: {{ $utilization }}%"
                                                         aria-valuenow="{{ $utilization }}" 
                                                         aria-valuemin="0" 
                                                         aria-valuemax="100">
                                                        <strong>{{ $utilization }}%</strong>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                @if($balance->is_active)
                                                    <span class="badge bg-success">Active</span>
                                                @else
                                                    <span class="badge bg-secondary">Inactive</span>
                                                @endif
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
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-balance-scale fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No leave balances found</h5>
                            <p class="text-muted">You don't have any leave balances for {{ date('Y') }}.</p>
                            <p class="text-muted">Contact HR to set up your leave balances.</p>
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
