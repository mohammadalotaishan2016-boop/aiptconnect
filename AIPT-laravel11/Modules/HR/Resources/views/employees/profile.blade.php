@extends('hr::layouts.app')

@section('title', $employee->first_name . ' ' . $employee->last_name . ' - Profile')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Employee Header -->
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="d-flex align-items-center">
                                <div class="avatar-lg mr-4">
                                    @if($employee->image)
                                        <img src="/public/employee_images/{{ $employee->image }}" 
                                             alt="{{ $employee->first_name }} {{ $employee->last_name }}" 
                                             class="rounded-circle"
                                             onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($employee->first_name . ' ' . $employee->last_name) }}&color=7F9CF5&background=EBF4FF&size=150'" 
                                             style="width: 128px; height: 128px; object-fit: cover; border: 3px solid #007bff;">
                                    @else
                                        <img src="https://ui-avatars.com/api/?name={{ urlencode($employee->first_name . ' ' . $employee->last_name) }}&color=7F9CF5&background=EBF4FF&size=128" 
                                             alt="{{ $employee->first_name }} {{ $employee->last_name }}" 
                                             class="rounded-circle" width="128">
                                    @endif
                                </div>
                                <div>
                                    <h2 class="mb-1">{{ $employee->first_name }} {{ $employee->last_name }}</h2>
                                    <p class="text-muted mb-2">{{ $employee->position->title ?? 'N/A' }} at {{ $employee->department->name ?? 'N/A' }}</p>
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="badge badge-{{ $employee->employment_status === 'active' ? 'success' : 'secondary' }} mr-2">
                                            {{ ucfirst($employee->employment_status) }}
                                        </span>
                                        <span class="badge badge-{{ $employee->hr_role === 'hr_team' ? 'danger' : ($employee->hr_role === 'director' ? 'info' : ($employee->hr_role === 'manager' ? 'warning' : 'primary')) }}">
                                            {{ ucfirst(str_replace('_', ' ', $employee->hr_role)) }}
                                        </span>
                                    </div>
                                    <p class="text-muted mb-0">Employee ID: {{ $employee->employee_id }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-right">
                            <div class="btn-group" role="group">
                                <a href="{{ route('hr.employees.edit', $employee) }}" class="btn btn-warning">
                                    <i class="fas fa-edit"></i>
                                    Edit Profile
                                </a>
                                @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                                    <a href="{{ route('hr.dashboard.employee') }}" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left"></i>
                                        Back to Dashboard
                                    </a>
                                @else
                                    <a href="{{ route('hr.employees.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left"></i>
                                        Back to Employees
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Employee Information -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        Employee Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary">Personal Details</h6>
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Email:</strong></td>
                                    <td>{{ $employee->email }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Phone:</strong></td>
                                    <td>{{ $employee->phone ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Date of Birth:</strong></td>
                                    <td>{{ $employee->date_of_birth ? $employee->date_of_birth->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Gender:</strong></td>
                                    <td>{{ ucfirst($employee->gender ?? 'N/A') }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Nationality:</strong></td>
                                    <td>{{ $employee->nationality ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary">Employment Details</h6>
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Hire Date:</strong></td>
                                    <td>{{ $employee->hire_date ? $employee->hire_date->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Employment Type:</strong></td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $employee->employment_type)) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Base Salary:</strong></td>
                                    <td>${{ number_format($employee->base_salary, 2) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Working Hours:</strong></td>
                                    <td>{{ $employee->working_hours_per_week ?? 40 }} hours/week</td>
                                </tr>
                                <tr>
                                    <td><strong>Pay Frequency:</strong></td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $employee->pay_frequency ?? 'monthly')) }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-12">
                            <h6 class="text-primary">Address</h6>
                            <p>{{ $employee->address ?? 'No address provided' }}</p>
                            <p>{{ $employee->city ?? '' }}{{ $employee->city && $employee->state ? ', ' : '' }}{{ $employee->state ?? '' }}{{ ($employee->city || $employee->state) && $employee->postal_code ? ' ' : '' }}{{ $employee->postal_code ?? '' }}{{ ($employee->city || $employee->state || $employee->postal_code) && $employee->country ? ', ' : '' }}{{ $employee->country ?? '' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title">
                        <i class="fas fa-chart-bar"></i>
                        Quick Stats
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <div class="border-right">
                                <h4 class="text-primary">{{ $leaveBalance['total_days'] ?? 0 }}</h4>
                                <small class="text-muted">Leave Days</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <h4 class="text-success">{{ $attendanceStats['present_days'] ?? 0 }}</h4>
                            <small class="text-muted">Present Days</small>
                        </div>
                        <div class="col-md-3">
                            <h4 class="text-info">{{ $performanceStats['reviews_count'] ?? 0 }}</h4>
                            <small class="text-muted">Reviews</small>
                        </div>
                        <div class="col-md-3">
                            <h4 class="text-warning">{{ $trainingProgress['completed'] ?? 0 }}</h4>
                            <small class="text-muted">Trainings</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Manager Information -->
            @if($employee->manager)
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">
                        <i class="fas fa-user-tie"></i>
                        Manager
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar-sm mr-3">
                            <img src="{{ $employee->manager->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($employee->manager->first_name . ' ' . $employee->manager->last_name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                 alt="{{ $employee->manager->first_name }}" class="rounded-circle" width="40">
                        </div>
                        <div>
                            <div class="font-weight-bold">{{ $employee->manager->first_name }} {{ $employee->manager->last_name }}</div>
                            <small class="text-muted">{{ $employee->manager->position->title ?? 'N/A' }}</small>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Department Information -->
            @if($employee->department)
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title">
                        <i class="fas fa-building"></i>
                        Department
                    </h5>
                </div>
                <div class="card-body">
                    <h6>{{ $employee->department->name }}</h6>
                    <p class="text-muted">{{ $employee->department->description ?? 'No description available' }}</p>
                    <small class="text-muted">
                        <i class="fas fa-map-marker-alt"></i>
                        {{ $employee->department->location ?? 'Location not specified' }}
                    </small>
                </div>
            </div>
            @endif

            <!-- Quick Actions -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title">
                        <i class="fas fa-bolt"></i>
                        Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <a href="{{ route('hr.employees.leaves', $employee) }}" class="list-group-item list-group-item-action">
                            <i class="fas fa-calendar-alt text-primary"></i>
                            View Leave History
                        </a>
                        <a href="{{ route('hr.employees.attendance', $employee) }}" class="list-group-item list-group-item-action">
                            <i class="fas fa-clock text-success"></i>
                            View Attendance
                        </a>
                        <a href="{{ route('hr.employees.performance', $employee) }}" class="list-group-item list-group-item-action">
                            <i class="fas fa-star text-warning"></i>
                            View Performance
                        </a>
                        <a href="{{ route('hr.employees.training', $employee) }}" class="list-group-item list-group-item-action">
                            <i class="fas fa-graduation-cap text-info"></i>
                            View Training
                        </a>
                        <a href="{{ route('hr.employees.documents', $employee) }}" class="list-group-item list-group-item-action">
                            <i class="fas fa-file-alt text-secondary"></i>
                            View Documents
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize any JavaScript functionality here
    console.log('Employee profile loaded successfully');
});
</script>
@endpush
































