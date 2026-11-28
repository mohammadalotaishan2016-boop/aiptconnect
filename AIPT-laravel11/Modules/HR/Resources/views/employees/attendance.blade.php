@extends('hr::layouts.app')

@section('title', 'My Attendance')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-clock text-primary me-2"></i>
                        My Attendance
                    </h1>
                                                    <p class="text-muted mb-0">
                                    @if(auth()->user()->hrEmployee)
                                        @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                            View employee attendance details
                                        @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                            View team member attendance details
                                        @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                            Track your daily attendance and working hours
                                        @endif
                                    @else
                                        Track your daily attendance and working hours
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
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Overview Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                This Month
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['days_worked'] ?? 0 }} days
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Total Hours
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    {{ $stats['total_hours'] ?? 0 }} hrs
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-hourglass-half fa-2x text-gray-300"></i>
                            </div>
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
                                Overtime
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['overtime_hours'] ?? 0 }} hrs
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-plus-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Attendance Rate
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['attendance_rate'] ?? 0 }}%
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-percentage fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Month Chart -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-chart-bar me-2"></i>
                        This Month's Attendance
                    </h4>
                </div>
                <div class="card-body">
                    <div class="attendance-calendar">
                        @php
                            $currentMonth = now()->startOfMonth();
                            $daysInMonth = $currentMonth->daysInMonth;
                            $currentDay = now()->day;
                        @endphp
                        
                        <div class="calendar-grid">
                            @for($day = 1; $day <= $daysInMonth; $day++)
                                @php
                                    $date = $currentMonth->copy()->setDay($day);
                                    $attendance = $attendances->firstWhere('date', $date->format('Y-m-d'));
                                    $isToday = $day === $currentDay;
                                    $isPast = $day < $currentDay;
                                    $isFuture = $day > $currentDay;
                                @endphp
                                
                                <div class="calendar-day {{ $isToday ? 'today' : '' }} {{ $isPast ? 'past' : '' }} {{ $isFuture ? 'future' : '' }}">
                                    <div class="day-number">{{ $day }}</div>
                                    @if($attendance)
                                        <div class="attendance-status {{ $attendance->status }}">
                                            @switch($attendance->status)
                                                @case('present')
                                                    <i class="fas fa-check text-success" title="Present"></i>
                                                    @break
                                                @case('late')
                                                    <i class="fas fa-clock text-warning" title="Late"></i>
                                                    @break
                                                @case('absent')
                                                    <i class="fas fa-times text-danger" title="Absent"></i>
                                                    @break
                                                @case('partial')
                                                    <i class="fas fa-minus text-info" title="Partial"></i>
                                                    @break
                                                @case('remote')
                                                    <i class="fas fa-home text-primary" title="Remote"></i>
                                                    @break
                                                @default
                                                    <i class="fas fa-question text-muted" title="{{ ucfirst($attendance->status) }}"></i>
                                            @endswitch
                                        </div>
                                        @if($attendance->total_working_hours)
                                            <div class="working-hours">{{ number_format($attendance->total_working_hours, 1) }}h</div>
                                        @endif
                                    @elseif($isPast)
                                        <div class="attendance-status no-record">
                                            <i class="fas fa-minus text-muted" title="No record"></i>
                                        </div>
                                    @endif
                                </div>
                            @endfor
                        </div>
                        
                        <div class="calendar-legend mt-3">
                            <div class="legend-item">
                                <i class="fas fa-check text-success"></i>
                                <span>Present</span>
                            </div>
                            <div class="legend-item">
                                <i class="fas fa-clock text-warning"></i>
                                <span>Late</span>
                            </div>
                            <div class="legend-item">
                                <i class="fas fa-times text-danger"></i>
                                <span>Absent</span>
                            </div>
                            <div class="legend-item">
                                <i class="fas fa-minus text-info"></i>
                                <span>Partial</span>
                            </div>
                            <div class="legend-item">
                                <i class="fas fa-home text-primary"></i>
                                <span>Remote</span>
                            </div>
                            <div class="legend-item">
                                <i class="fas fa-minus text-muted"></i>
                                <span>No Record</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Records Table -->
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
                                        <th>Date</th>
                                        <th>Check In</th>
                                        <th>Check Out</th>
                                        <th>Working Hours</th>
                                        <th>Break Time</th>
                                        <th>Overtime</th>
                                        <th>Status</th>
                                        <th>Location</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($attendances as $attendance)
                                    <tr>
                                        <td>
                                            <div class="text-muted">{{ $attendance->date->format('M d, Y') }}</div>
                                            <div class="text-muted small">{{ $attendance->date->format('D') }}</div>
                                        </td>
                                        <td>
                                            @if($attendance->check_in_time)
                                                <span class="badge bg-success">{{ $attendance->check_in_time }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($attendance->check_out_time)
                                                <span class="badge bg-info">{{ $attendance->check_out_time }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($attendance->total_working_hours)
                                                <span class="font-weight-bold">{{ number_format($attendance->total_working_hours, 1) }}h</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($attendance->break_duration)
                                                <span class="text-muted">{{ number_format($attendance->break_duration, 1) }}h</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($attendance->overtime_hours > 0)
                                                <span class="badge bg-warning">{{ number_format($attendance->overtime_hours, 1) }}h</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @switch($attendance->status)
                                                @case('present')
                                                    <span class="badge bg-success">Present</span>
                                                    @break
                                                @case('late')
                                                    <span class="badge bg-warning">Late</span>
                                                    @break
                                                @case('absent')
                                                    <span class="badge bg-danger">Absent</span>
                                                    @break
                                                @case('partial')
                                                    <span class="badge bg-info">Partial</span>
                                                    @break
                                                @case('remote')
                                                    <span class="badge bg-primary">Remote</span>
                                                    @break
                                                @default
                                                    <span class="badge bg-secondary">{{ ucfirst($attendance->status ?? 'unknown') }}</span>
                                            @endswitch
                                        </td>
                                        <td>
                                            @if($attendance->location)
                                                <span class="text-muted">{{ $attendance->location }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($attendance->notes)
                                                <span class="text-muted small">{{ Str::limit($attendance->notes, 30) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $attendances->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-clock fa-4x text-muted mb-4"></i>
                            <h4>No Attendance Records Found</h4>
                            <p class="text-muted mb-4">Your attendance records will appear here once they are created.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 8px;
    margin-bottom: 20px;
}

.calendar-day {
    border: 1px solid #e3e6f0;
    border-radius: 8px;
    padding: 12px 8px;
    text-align: center;
    min-height: 80px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: #fff;
    transition: all 0.2s ease;
}

.calendar-day:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.calendar-day.today {
    border-color: #4e73df;
    background: #f8f9fc;
}

.calendar-day.past {
    background: #f8f9fc;
}

.calendar-day.future {
    background: #f8f9fc;
    opacity: 0.6;
}

.day-number {
    font-weight: 600;
    font-size: 14px;
    color: #5a5c69;
}

.attendance-status {
    margin: 4px 0;
}

.attendance-status i {
    font-size: 16px;
}

.working-hours {
    font-size: 11px;
    color: #858796;
    font-weight: 500;
}

.calendar-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    justify-content: center;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: #5a5c69;
}

.legend-item i {
    font-size: 16px;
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

.border-left-info {
    border-left: 0.25rem solid #36b9cc !important;
}

.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.btn {
    font-weight: 500;
}

.badge {
    font-size: 0.75rem;
}

.table th {
    font-weight: 600;
    color: #374151;
    border-top: none;
}

.table td {
    vertical-align: middle;
}
</style>
@endsection
