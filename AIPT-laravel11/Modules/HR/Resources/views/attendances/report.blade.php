@extends('hr::layouts.app')

@section('title', 'Attendance Report')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Attendance Report</h1>
            <p class="text-muted mb-0">{{ $startDate }} — {{ $endDate }}</p>
        </div>
        <a href="{{ route('hr.attendances.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('hr.attendances.report') }}" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">From</label>
                    <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">To</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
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
            ['Records', $report['total_days'], 'primary'],
            ['Present', $report['present_days'], 'success'],
            ['Absent', $report['absent_days'], 'danger'],
            ['Late', $report['late_days'], 'warning'],
            ['Working Hours', round($report['total_working_hours'], 1), 'info'],
            ['Overtime Hours', round($report['overtime_hours'], 1), 'secondary'],
        ] as [$label, $value, $color])
            <div class="col-6 col-md-2 mb-3">
                <div class="card border-{{ $color }}">
                    <div class="card-body text-center">
                        <h4 class="text-{{ $color }} mb-0">{{ $value }}</h4>
                        <small class="text-muted">{{ $label }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h6 class="mb-0">By Employee</h6></div>
        <div class="card-body p-0">
            <table class="table table-sm table-striped mb-0">
                <thead>
                    <tr><th>Employee</th><th>Department</th><th>Records</th><th>Present</th><th>Absent</th><th>Late</th><th>Hours</th><th>Overtime</th></tr>
                </thead>
                <tbody>
                    @forelse($report['attendance_by_employee'] as $row)
                        <tr>
                            <td>{{ $row['employee']?->full_name ?? '-' }}</td>
                            <td>{{ $row['employee']?->department?->name ?? '-' }}</td>
                            <td>{{ $row['total_days'] }}</td>
                            <td>{{ $row['present_days'] }}</td>
                            <td>{{ $row['absent_days'] }}</td>
                            <td>{{ $row['late_days'] }}</td>
                            <td>{{ round($row['total_hours'], 1) }}</td>
                            <td>{{ round($row['overtime_hours'], 1) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">No attendance records in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
