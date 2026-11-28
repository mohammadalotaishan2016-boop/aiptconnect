@extends('hr::layouts.app')

@section('title', 'Team Member Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-user text-primary me-2"></i>
                        Team Member Details
                    </h1>
                    <p class="text-muted mb-0">View detailed information about {{ $employee->first_name }} {{ $employee->last_name }}</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hr.manager.employees.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Team
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Employee Information -->
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle me-2"></i>
                        Employee Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Full Name:</strong></td>
                                    <td>{{ $employee->first_name }} {{ $employee->last_name }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Employee ID:</strong></td>
                                    <td>{{ $employee->employee_id ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Email:</strong></td>
                                    <td>{{ $employee->email }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Phone:</strong></td>
                                    <td>{{ $employee->phone ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Position:</strong></td>
                                    <td>{{ $employee->position->title ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Department:</strong></td>
                                    <td>{{ $employee->department->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Hire Date:</strong></td>
                                    <td>{{ $employee->hire_date ? $employee->hire_date->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Employment Type:</strong></td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $employee->employment_type ?? 'N/A')) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Base Salary:</strong></td>
                                    <td>${{ number_format($employee->base_salary ?? 0, 2) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        @if($employee->employment_status === 'active')
                                            <span class="badge bg-success text-white">Active</span>
                                        @elseif($employee->employment_status === 'on_leave')
                                            <span class="badge bg-warning text-dark">On Leave</span>
                                        @else
                                            <span class="badge bg-secondary text-white">{{ ucfirst($employee->employment_status ?? 'N/A') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Leaves -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-calendar-alt me-2"></i>
                        Recent Leave Requests
                    </h6>
                    <a href="{{ route('hr.manager.employees.leaves', $employee) }}" class="btn btn-sm btn-outline-primary">
                        View All
                    </a>
                </div>
                <div class="card-body">
                    @if($recentLeaves->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Dates</th>
                                        <th>Status</th>
                                        <th>Applied</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentLeaves as $leave)
                                        <tr>
                                            <td>
                                                <span class="badge bg-info text-white">
                                                    {{ ucfirst(str_replace('_', ' ', $leave->leave_type)) }}
                                                </span>
                                            </td>
                                            <td>
                                                {{ $leave->start_date->format('M d') }} - {{ $leave->end_date->format('M d, Y') }}
                                                <br><small class="text-muted">{{ $leave->total_days }} days</small>
                                            </td>
                                            <td>
                                                @if($leave->status === 'pending')
                                                    <span class="badge bg-warning text-dark">Pending</span>
                                                @elseif($leave->status === 'approved')
                                                    <span class="badge bg-success text-white">Approved</span>
                                                @elseif($leave->status === 'rejected')
                                                    <span class="badge bg-danger text-white">Rejected</span>
                                                @endif
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $leave->created_at->format('M d, Y') }}</small>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted text-center mb-0">No recent leave requests</p>
                    @endif
                </div>
            </div>

            <!-- Recent Attendance -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-clock me-2"></i>
                        Recent Attendance
                    </h6>
                    <a href="{{ route('hr.manager.employees.attendance', $employee) }}" class="btn btn-sm btn-outline-primary">
                        View All
                    </a>
                </div>
                <div class="card-body">
                    @if($recentAttendances->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Check In</th>
                                        <th>Check Out</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentAttendances as $attendance)
                                        <tr>
                                            <td>{{ $attendance->date->format('M d, Y') }}</td>
                                            <td>
                                                @if($attendance->check_in_time)
                                                    {{ \Carbon\Carbon::parse($attendance->check_in_time)->format('H:i') }}
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($attendance->check_out_time)
                                                    {{ \Carbon\Carbon::parse($attendance->check_out_time)->format('H:i') }}
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($attendance->status === 'present')
                                                    <span class="badge bg-success text-white">Present</span>
                                                @elseif($attendance->status === 'absent')
                                                    <span class="badge bg-danger text-white">Absent</span>
                                                @elseif($attendance->status === 'late')
                                                    <span class="badge bg-warning text-dark">Late</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted text-center mb-0">No recent attendance records</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Quick Actions -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-bolt me-2"></i>
                        Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('hr.manager.employees.performance', $employee) }}" class="btn btn-outline-warning">
                            <i class="fas fa-star me-2"></i>
                            View Performance
                        </a>
                        <a href="{{ route('hr.manager.employees.attendance', $employee) }}" class="btn btn-outline-info">
                            <i class="fas fa-clock me-2"></i>
                            View Attendance
                        </a>
                        <a href="{{ route('hr.manager.employees.leaves', $employee) }}" class="btn btn-outline-success">
                            <i class="fas fa-calendar me-2"></i>
                            View Leaves
                        </a>
                    </div>
                </div>
            </div>

            <!-- Employee Stats -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-chart-bar me-2"></i>
                        Quick Stats
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-primary">{{ $recentLeaves->count() }}</h4>
                            <small class="text-muted">Recent Leaves</small>
                        </div>
                        <div class="col-6">
                            <h4 class="text-success">{{ $recentAttendances->where('status', 'present')->count() }}</h4>
                            <small class="text-muted">Present Days</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Manager employee show view loaded successfully');
});
</script>
@endpush
































