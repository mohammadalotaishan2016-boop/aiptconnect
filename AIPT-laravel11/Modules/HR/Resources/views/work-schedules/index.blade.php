@extends("hr::layouts.app")

@section('title', 'Work Schedules')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Work Schedules</li>
                    </ol>
                </div>
                <h4 class="page-title">Work Schedules</h4>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.work-schedules.index') }}" class="row g-3">
                        <div class="col-md-2">
                            <label for="schedule_type" class="form-label">Schedule Type</label>
                            <select class="form-select" id="schedule_type" name="schedule_type">
                                <option value="">All Types</option>
                                @foreach($scheduleTypes as $type)
                                    <option value="{{ $type }}" {{ request('schedule_type') == $type ? 'selected' : '' }}>
                                        {{ ucfirst(str_replace('_', ' ', $type)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select" id="department_id" name="department_id">
                                <option value="">All Departments</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="working_days" class="form-label">Working Days</label>
                            <select class="form-select" id="working_days" name="working_days">
                                <option value="">All Days</option>
                                <option value="monday" {{ request('working_days') == 'monday' ? 'selected' : '' }}>Monday</option>
                                <option value="tuesday" {{ request('working_days') == 'tuesday' ? 'selected' : '' }}>Tuesday</option>
                                <option value="wednesday" {{ request('working_days') == 'wednesday' ? 'selected' : '' }}>Wednesday</option>
                                <option value="thursday" {{ request('working_days') == 'thursday' ? 'selected' : '' }}>Thursday</option>
                                <option value="friday" {{ request('working_days') == 'friday' ? 'selected' : '' }}>Friday</option>
                                <option value="saturday" {{ request('working_days') == 'saturday' ? 'selected' : '' }}>Saturday</option>
                                <option value="sunday" {{ request('working_days') == 'sunday' ? 'selected' : '' }}>Sunday</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                            <a href="{{ route('hr.work-schedules.index') }}" class="btn btn-secondary me-2">Reset</a>
                            @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                <a href="{{ route('hr.work-schedules.create') }}" class="btn btn-success">Create Schedule</a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Work Schedules Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Work Schedules</h5>
                </div>
                <div class="card-body">
                    @if($workSchedules->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Department</th>
                                        <th>Working Hours</th>
                                        <th>Working Days</th>
                                        <th>Employees</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($workSchedules as $schedule)
                                        <tr>
                                            <td>
                                                <strong>{{ $schedule->name }}</strong>
                                                @if($schedule->description)
                                                    <br><small class="text-muted">{{ Str::limit($schedule->description, 50) }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $schedule->schedule_type == 'fixed' ? 'primary' : ($schedule->schedule_type == 'flexible' ? 'success' : ($schedule->schedule_type == 'rotating' ? 'warning' : 'info')) }}">
                                                    {{ ucfirst(str_replace('_', ' ', $schedule->schedule_type)) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($schedule->department)
                                                    <span class="badge bg-secondary">{{ $schedule->department->name }}</span>
                                                @else
                                                    <span class="badge bg-light text-dark">Company-wide</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($schedule->start_time && $schedule->end_time)
                                                    {{ \Carbon\Carbon::parse($schedule->start_time)->format('H:i') }} - 
                                                    {{ \Carbon\Carbon::parse($schedule->end_time)->format('H:i') }}
                                                    <br><small class="text-muted">{{ $schedule->total_hours ?? '8' }} hours</small>
                                                @else
                                                    <span class="text-muted">Not specified</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($schedule->working_days)
                                                    @php
                                                        $days = is_array($schedule->working_days) ? $schedule->working_days : json_decode($schedule->working_days, true);
                                                        $dayNames = ['monday' => 'Mon', 'tuesday' => 'Tue', 'wednesday' => 'Wed', 'thursday' => 'Thu', 'friday' => 'Fri', 'saturday' => 'Sat', 'sunday' => 'Sun'];
                                                    @endphp
                                                    @if(is_array($days))
                                                        @foreach($days as $day)
                                                            @if(isset($dayNames[strtolower($day)]))
                                                                <span class="badge bg-light text-dark me-1">{{ $dayNames[strtolower($day)] }}</span>
                                                            @endif
                                                        @endforeach
                                                    @else
                                                        <span class="text-muted">{{ $schedule->working_days }}</span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Not specified</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($schedule->employees && $schedule->employees->count() > 0)
                                                    <span class="badge bg-info">{{ $schedule->employees->count() }} employees</span>
                                                @else
                                                    <span class="text-muted">No employees</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $schedule->status == 'active' ? 'success' : ($schedule->status == 'inactive' ? 'danger' : 'warning') }}">
                                                    {{ ucfirst($schedule->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.work-schedules.show', $schedule) }}" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                                        <a href="{{ route('hr.work-schedules.edit', $schedule) }}" class="btn btn-sm btn-outline-warning">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <form action="{{ route('hr.work-schedules.destroy', $schedule) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this work schedule?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        @if($workSchedules->hasPages())
                            <div class="d-flex justify-content-center mt-3">
                                {{ $workSchedules->links() }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No work schedules found</h5>
                            <p class="text-muted">No work schedules match your current filters.</p>
                            @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                <a href="{{ route('hr.work-schedules.create') }}" class="btn btn-primary">Create First Schedule</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.badge {
    font-size: 0.75rem;
}

.btn-group .btn {
    margin-right: 2px;
}

.btn-group .btn:last-child {
    margin-right: 0;
}

.table th {
    font-weight: 600;
    background-color: #f8f9fa;
}

.table td {
    vertical-align: middle;
}

.page-title-box {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1.5rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
}

.page-title-box h4 {
    margin: 0;
    font-weight: 600;
}

.breadcrumb-item a {
    color: rgba(255, 255, 255, 0.8);
}

.breadcrumb-item.active {
    color: rgba(255, 255, 255, 0.6);
}
</style>
@endsection
