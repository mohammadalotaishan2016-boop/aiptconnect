@extends('hr::layouts.app')

@section('title', 'Attendance Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-clock text-primary me-2"></i>
                        Attendance Management
                    </h1>
                                                    <p class="text-muted mb-0">
                                    @if(auth()->user()->hrEmployee)
                                        @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                            Monitor and manage all employee attendance records
                                        @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                            Monitor and manage your team's attendance records
                                        @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                            View your attendance records
                                        @endif
                                    @else
                                        Monitor and manage employee attendance records
                                    @endif
                                </p>
                </div>
                                            <div class="d-flex gap-2">
                                @if(auth()->user()->hrEmployee)
                                    @if(auth()->user()->hrEmployee->hr_role === 'manager')
                                        <a href="{{ route('hr.dashboard.manager') }}" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>
                                            Back to Dashboard
                                        </a>
                                    @elseif(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                        <a href="{{ route('hr.dashboard.hr-team') }}" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>
                                            Back to Dashboard
                                        </a>
                                    @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                        <a href="{{ route('hr.dashboard.employee') }}" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-2"></i>
                                            Back to Dashboard
                                        </a>
                                    @endif
                                @endif
                                
                                @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                                    <a href="{{ route('hr.attendances.import') }}" class="btn btn-success">
                                        <i class="fas fa-file-upload me-2"></i>
                                        Import Attendance
                                    </a>
                                    <a href="{{ route('hr.attendances.create') }}" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>
                                        New Attendance
                                    </a>
                                @endif
                            </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Employees
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['total_employees'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Present Today
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['present_today'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Late Today
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['late_today'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Absent Today
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['absent_today'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.attendances.index') }}" class="row g-3">
                        <div class="col-md-3">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="{{ request('date', date('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <label for="employee" class="form-label">Employee</label>
                            <input type="text" class="form-control" id="employee" name="employee" 
                                   value="{{ request('employee') }}" placeholder="Search by name">
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="present" {{ request('status') === 'present' ? 'selected' : '' }}>Present</option>
                                <option value="absent" {{ request('status') === 'absent' ? 'selected' : '' }}>Absent</option>
                                <option value="late" {{ request('status') === 'late' ? 'selected' : '' }}>Late</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-2"></i>Filter
                                </button>
                                <a href="{{ route('hr.attendances.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-list me-2"></i>
                        Attendance Records
                    </h4>
                </div>
                <div class="card-body">
                    @if($attendances->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Date</th>
                                        <th>Check In</th>
                                        <th>Check Out</th>
                                        <th>Working Hours</th>
                                        <th>Status</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($attendances as $attendance)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-2">
                                                    <div class="avatar-title bg-primary rounded-circle">
                                                        {{ substr($attendance->employee->first_name ?? 'N', 0, 1) }}{{ substr($attendance->employee->last_name ?? 'A', 0, 1) }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $attendance->employee->first_name ?? 'N/A' }} {{ $attendance->employee->last_name ?? 'N/A' }}</h6>
                                                    <small class="text-muted">{{ $attendance->employee->position->title ?? 'N/A' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-muted">{{ $attendance->date ? $attendance->date->format('M d, Y') : 'N/A' }}</div>
                                            <div class="text-muted small">{{ $attendance->date ? $attendance->date->format('D') : 'N/A' }}</div>
                                        </td>
                                        <td>
                                            @if($attendance->check_in_time)
                                                <span class="text-success">{{ \Carbon\Carbon::parse($attendance->check_in_time)->format('H:i') }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($attendance->check_out_time)
                                                <span class="text-info">{{ \Carbon\Carbon::parse($attendance->check_out_time)->format('H:i') }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($attendance->total_working_hours > 0)
                                                <span class="badge bg-info">{{ $attendance->total_working_hours }}h</span>
                                                @if($attendance->overtime_hours > 0)
                                                    <span class="badge bg-warning ms-1">+{{ $attendance->overtime_hours }}h OT</span>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @switch($attendance->status)
                                                @case('present')
                                                    <span class="badge bg-success">Present</span>
                                                    @break
                                                @case('absent')
                                                    <span class="badge bg-danger">Absent</span>
                                                    @break
                                                @case('late')
                                                    <span class="badge bg-warning">Late</span>
                                                    @break
                                                @default
                                                    <span class="badge bg-secondary">{{ ucfirst($attendance->status ?? 'Unknown') }}</span>
                                            @endswitch
                                        </td>
                                        <td>
                                            @if($attendance->notes)
                                                <span class="text-muted small">{{ Str::limit($attendance->notes, 50) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('hr.attendances.show', $attendance->id) }}" 
                                                   class="btn btn-sm btn-outline-primary" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('hr.attendances.edit', $attendance->id) }}" 
                                                   class="btn btn-sm btn-outline-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $attendances->appends(request()->query())->links() }}
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5>No Attendance Records Found</h5>
                            <p class="text-muted">No attendance records match your current filters.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-sm {
    width: 32px;
    height: 32px;
}

.avatar-title {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 600;
    color: white;
}

.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}

.border-left-success {
    border-left: 0.25rem solid #1cc88a !important;
}

.border-left-warning {
    border-left: 0.25rem solid #f6c23e !important;
}

.border-left-danger {
    border-left: 0.25rem solid #e74a3b !important;
}
</style>
@endsection
