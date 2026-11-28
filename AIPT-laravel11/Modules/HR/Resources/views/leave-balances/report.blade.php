@extends('hr::layouts.app')

@section('title', 'Leave Balance Report')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Leave Balance Report {{ $year }}</h1>
            <p class="text-muted mb-0">Totals, usage by leave type and department</p>
        </div>
        <a href="{{ route('hr.leave-balances.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('hr.leave-balances.report') }}" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select">
                        @foreach($years->isEmpty() ? collect([$year]) : $years as $y)
                            <option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Leave Type</label>
                    <select name="leave_type" class="form-select">
                        <option value="">All</option>
                        @foreach($leaveTypes as $code)
                            <option value="{{ $code }}" @selected($leaveType === $code)>{{ \Modules\HR\Entities\LeaveType::labelFor($code) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="">All</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected($departmentId == $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-2"></i>Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        @foreach([
            ['Balances', $report['total_balances'], 'primary'],
            ['Total Days', $report['total_days'], 'info'],
            ['Used Days', $report['total_used_days'], 'warning'],
            ['Remaining Days', $report['total_remaining_days'], 'success'],
        ] as [$label, $value, $color])
            <div class="col-6 col-md-3 mb-3">
                <div class="card border-{{ $color }}">
                    <div class="card-body text-center">
                        <h4 class="text-{{ $color }} mb-0">{{ $value }}</h4>
                        <small class="text-muted">{{ $label }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row">
        @foreach(['by_type' => 'By Leave Type', 'by_department' => 'By Department'] as $key => $title)
            <div class="col-lg-6 mb-4">
                <div class="card h-100">
                    <div class="card-header"><h6 class="mb-0">{{ $title }}</h6></div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr><th></th><th>Balances</th><th>Total</th><th>Used</th><th>Remaining</th><th>Used %</th></tr>
                            </thead>
                            <tbody>
                                @forelse($report[$key] as $name => $row)
                                    <tr>
                                        <td>{{ $key === 'by_type' ? \Modules\HR\Entities\LeaveType::labelFor($name) : ($name ?: '-') }}</td>
                                        <td>{{ $row['count'] }}</td>
                                        <td>{{ $row['total_days'] }}</td>
                                        <td>{{ $row['used_days'] }}</td>
                                        <td>{{ $row['remaining_days'] }}</td>
                                        <td>{{ $row['utilization_rate'] }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-3">No balances.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">Per Employee (highest usage first)</h6></div>
        <div class="card-body p-0">
            <table class="table table-sm table-striped mb-0">
                <thead>
                    <tr><th>Employee</th><th>Department</th><th>Leave Type</th><th>Total</th><th>Used</th><th>Remaining</th><th>Used %</th></tr>
                </thead>
                <tbody>
                    @forelse($report['utilization_analysis'] as $row)
                        <tr>
                            <td>{{ $row['employee']?->full_name ?? '-' }}</td>
                            <td>{{ $row['employee']?->department?->name ?? '-' }}</td>
                            <td>{{ \Modules\HR\Entities\LeaveType::labelFor($row['leave_type']) }}</td>
                            <td>{{ $row['total_days'] }}</td>
                            <td>{{ $row['used_days'] }}</td>
                            <td>{{ $row['remaining_days'] }}</td>
                            <td>{{ $row['utilization_percentage'] }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">No balances.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
