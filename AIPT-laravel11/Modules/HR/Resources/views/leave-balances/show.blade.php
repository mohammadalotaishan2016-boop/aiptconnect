@extends('hr::layouts.app')

@section('title', 'Leave Balance Details')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Leave Balance</h1>
            <p class="text-muted mb-0">
                {{ $leaveBalance->employee?->first_name }} {{ $leaveBalance->employee?->last_name }} •
                {{ ucfirst($leaveBalance->leave_type) }} • {{ $leaveBalance->year }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('hr.leave-balances.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back
            </a>
            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                <a href="{{ route('hr.leave-balances.edit', $leaveBalance->id) }}" class="btn btn-warning">
                    <i class="fas fa-edit me-2"></i>Edit
                </a>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="stats-label">Total Days</div>
                    <div class="stats-number">{{ number_format((float)$leaveBalance->total_days, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="stats-label">Used Days</div>
                    <div class="stats-number">{{ number_format((float)$leaveBalance->used_days, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="stats-label">Remaining Days</div>
                    <div class="stats-number">{{ number_format((float)$leaveBalance->remaining_days, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="stats-label">Utilization</div>
                    <div class="stats-number">{{ $leaveBalance->utilization_percentage }}%</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">Details</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><strong>Employee:</strong> {{ $leaveBalance->employee?->employee_id }} - {{ $leaveBalance->employee?->first_name }} {{ $leaveBalance->employee?->last_name }}</div>
                <div class="col-md-4"><strong>Department:</strong> {{ $leaveBalance->employee?->department?->name ?? 'N/A' }}</div>
                <div class="col-md-4"><strong>Status:</strong>
                    @if($leaveBalance->is_active)
                        <span class="badge bg-success">Active</span>
                    @else
                        <span class="badge bg-secondary">Inactive</span>
                    @endif
                </div>
                <div class="col-md-4"><strong>Carried Over:</strong> {{ number_format((float)($leaveBalance->carried_over_days ?? 0), 2) }}</div>
                <div class="col-md-4"><strong>Expired:</strong> {{ number_format((float)($leaveBalance->expired_days ?? 0), 2) }}</div>
                <div class="col-md-12"><strong>Notes:</strong> {{ $leaveBalance->notes ?? '—' }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Leave History ({{ ucfirst($leaveBalance->leave_type) }} • {{ $leaveBalance->year }})</div>
        <div class="card-body">
            @if($leaveHistory->count() === 0)
                <div class="text-center py-4">
                    <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                    <div class="text-muted">No leave records found for this balance.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                        <tr>
                            <th>Dates</th>
                            <th class="text-end">Days</th>
                            <th>Status</th>
                            <th>Reason</th>
                            <th class="text-end">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($leaveHistory as $leave)
                            <tr>
                                <td>
                                    {{ $leave->start_date?->format('M d, Y') }} – {{ $leave->end_date?->format('M d, Y') }}
                                </td>
                                <td class="text-end">{{ number_format((float)$leave->total_days, 2) }}</td>
                                <td>{!! $leave->status_badge !!}</td>
                                <td class="text-truncate" style="max-width: 420px;">{{ $leave->reason }}</td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('hr.leaves.show', $leave->id) }}">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
