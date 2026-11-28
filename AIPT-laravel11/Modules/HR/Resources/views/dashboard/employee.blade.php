@extends('hr::layouts.app')

@section('title', 'Employee Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Employee Dashboard</li>
                    </ol>
                </div>
                <h4 class="page-title">Employee Dashboard</h4>
            </div>
        </div>
    </div>

    <!-- Employee Info Card -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            <div class="avatar-lg mx-auto mb-3">
                                @if($employee->image)
                                    <img src="{{ asset('storage/' . $employee->image) }}" 
                                         alt="{{ $employee->first_name }} {{ $employee->last_name }}" 
                                         class="rounded-circle" 
                                         style="width: 80px; height: 80px; object-fit: cover; border: 3px solid #007bff;">
                                @else
                                    <div class="avatar-title bg-primary rounded-circle" style="width: 80px; height: 80px; font-size: 32px;">
                                        {{ substr($employee->first_name, 0, 1) }}{{ substr($employee->last_name, 0, 1) }}
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h3 class="mb-1">{{ $employee->first_name }} {{ $employee->last_name }}</h3>
                            <p class="text-muted mb-1">
                                <i class="fas fa-briefcase me-1"></i>
                                {{ $employee->position->name ?? 'Position not assigned' }}
                            </p>
                            <p class="text-muted mb-1">
                                <i class="fas fa-building me-1"></i>
                                {{ $employee->department->name ?? 'Department not assigned' }}
                            </p>
                            <p class="text-muted mb-0">
                                <i class="fas fa-calendar me-1"></i>
                                Joined: {{ $employee->hire_date ? $employee->hire_date->format('M d, Y') : 'Not specified' }}
                            </p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <span class="badge bg-{{ $employee->status === 'active' ? 'success' : 'secondary' }} fs-6">
                                <i class="fas fa-circle me-1"></i>
                                {{ ucfirst($employee->status) }}
                            </span>
                            @if($employee->manager)
                                <p class="text-muted mt-2 mb-0">
                                    <i class="fas fa-user-tie me-1"></i>
                                    Manager: {{ $employee->manager->first_name }} {{ $employee->manager->last_name }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number">{{ $leaveBalance->remaining_days ?? 0 }}</h3>
                            <p class="stats-label mb-0">Leave Days Left</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-calendar-alt fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number">{{ $attendanceStats['present_days'] ?? 0 }}</h3>
                            <p class="stats-label mb-0">Present Days</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clock fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number">{{ $performanceStats['rating'] ?? 'N/A' }}</h3>
                            <p class="stats-label mb-0">Performance Rating</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-star fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number">{{ $trainingProgress['completed'] ?? 0 }}</h3>
                            <p class="stats-label mb-0">Completed Trainings</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-graduation-cap fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number">{{ $excuseStats['remaining_hours'] ?? 0 }}</h3>
                            <p class="stats-label mb-0">Excuse Hours Left</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('hr::partials.taskops-employee-stats', ['taskopsStats' => $taskopsStats ?? null, 'employee' => $employee, 'wrapperClass' => 'mt-2'])

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Quick Actions</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.employee.leaves') }}" class="btn btn-outline-primary btn-lg w-100">
                                    <i class="fas fa-calendar-alt mb-2"></i><br>
                                    Request Leave
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.employee.attendance') }}" class="btn btn-outline-success btn-lg w-100">
                                    <i class="fas fa-clock mb-2"></i><br>
                                    View Attendance
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.employee.performance') }}" class="btn btn-outline-warning btn-lg w-100">
                                    <i class="fas fa-star mb-2"></i><br>
                                    My Performance
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.employee.salary') }}" class="btn btn-outline-info btn-lg w-100">
                                    <i class="fas fa-money-bill-wave mb-2"></i><br>
                                    My Salary
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.excuses.index') }}" class="btn btn-outline-warning btn-lg w-100">
                                    <i class="fas fa-exclamation-triangle mb-2"></i><br>
                                    My Excuses
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Leave Balance and Recent Activities -->
    <div class="row">
        <!-- Leave Balance -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-calendar-check me-2"></i>
                        Leave Balance
                    </h4>
                </div>
                <div class="card-body">
                    @if($leaveBalance)
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="border-end">
                                    <h4 class="text-primary">{{ $leaveBalance->total_days }}</h4>
                                    <small class="text-muted">Total Days</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border-end">
                                    <h4 class="text-warning">{{ $leaveBalance->used_days }}</h4>
                                    <small class="text-muted">Used Days</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <h4 class="text-success">{{ $leaveBalance->remaining_days }}</h4>
                                <small class="text-muted">Remaining</small>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="progress">
                                <div class="progress-bar bg-warning" role="progressbar" 
                                     style="width: {{ ($leaveBalance->used_days / $leaveBalance->total_days) * 100 }}%">
                                </div>
                            </div>
                            <small class="text-muted">
                                {{ number_format(($leaveBalance->used_days / $leaveBalance->total_days) * 100, 1) }}% used
                            </small>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5>No Leave Balance Found</h5>
                            <p class="text-muted">Contact HR to set up your leave balance.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Vacation Requests -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-history me-2"></i>
                        Recent Vacation Requests
                    </h4>
                </div>
                <div class="card-body">
                    @if($vacationRequests->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Days</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($vacationRequests->take(5) as $request)
                                    <tr>
                                        <td>
                                            <span class="badge bg-info">{{ ucfirst($request->leave_type) }}</span>
                                        </td>
                                        <td>{{ $request->total_days }}</td>
                                        <td>
                                            @if($request->status === 'pending')
                                                <span class="badge bg-warning">Pending</span>
                                            @elseif($request->status === 'approved')
                                                <span class="badge bg-success">Approved</span>
                                            @elseif($request->status === 'rejected')
                                                <span class="badge bg-danger">Rejected</span>
                                            @else
                                                <span class="badge bg-secondary">{{ ucfirst($request->status) }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('hr.vacation-requests.show', $request->id) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="{{ route('hr.employee.leaves') }}" class="btn btn-primary">View All Requests</a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-plus fa-3x text-muted mb-3"></i>
                            <h5>No Vacation Requests</h5>
                            <p class="text-muted">You haven't submitted any vacation requests yet.</p>
                            <a href="{{ route('hr.employee.leaves') }}" class="btn btn-primary">Request Leave</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Excuses Section -->
    <div class="row">
        <!-- Excuse Balance -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Excuse Balance
                    </h4>
                </div>
                <div class="card-body">
                    @if($excuseStats)
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="border-end">
                                    <h4 class="text-primary">{{ $excuseStats['monthly_limit'] }}</h4>
                                    <small class="text-muted">Monthly Limit</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border-end">
                                    <h4 class="text-warning">{{ $excuseStats['total_hours'] }}</h4>
                                    <small class="text-muted">Used Hours</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <h4 class="text-success">{{ $excuseStats['remaining_hours'] }}</h4>
                                <small class="text-muted">Remaining</small>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="progress">
                                <div class="progress-bar bg-warning" role="progressbar" 
                                     style="width: {{ $excuseStats['limit_percentage'] }}%">
                                </div>
                            </div>
                            <small class="text-muted">
                                {{ $excuseStats['limit_percentage'] }}% of monthly limit used
                            </small>
                        </div>
                        <div class="row mt-3 text-center">
                            <div class="col-6">
                                <small class="text-muted">Pending: {{ $excuseStats['pending_excuses'] }}</small>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Approved: {{ $excuseStats['approved_excuses'] }}</small>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-exclamation-triangle fa-3x text-muted mb-3"></i>
                            <h5>No Excuse Data</h5>
                            <p class="text-muted">Excuse records will appear here.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Excuses -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-history me-2"></i>
                        Recent Excuses
                    </h4>
                </div>
                <div class="card-body">
                    @if($excuses->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Hours</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($excuses->take(5) as $excuse)
                                    <tr>
                                        <td>
                                            <span class="badge bg-info">{{ ucfirst(str_replace('_', ' ', $excuse->type)) }}</span>
                                        </td>
                                        <td>{{ $excuse->duration_hours }}</td>
                                        <td>
                                            @if($excuse->status === 'pending')
                                                <span class="badge bg-warning">Pending</span>
                                            @elseif($excuse->status === 'approved')
                                                <span class="badge bg-success">Approved</span>
                                            @elseif($excuse->status === 'rejected')
                                                <span class="badge bg-danger">Rejected</span>
                                            @else
                                                <span class="badge bg-secondary">{{ ucfirst($excuse->status) }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('hr.excuses.show', $excuse->id) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="{{ route('hr.excuses.index') }}" class="btn btn-primary">View All Excuses</a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-exclamation-triangle fa-3x text-muted mb-3"></i>
                            <h5>No Excuses Submitted</h5>
                            <p class="text-muted">You haven't submitted any excuses yet.</p>
                            <a href="{{ route('hr.excuses.create') }}" class="btn btn-primary">Submit Excuse</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance and Performance -->
    <div class="row">
        <!-- Attendance Summary -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-clock me-2"></i>
                        Attendance Summary
                    </h4>
                </div>
                <div class="card-body">
                    @if($attendanceStats)
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="border-end">
                                    <h4 class="text-success">{{ $attendanceStats['present_days'] ?? 0 }}</h4>
                                    <small class="text-muted">Present</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border-end">
                                    <h4 class="text-danger">{{ $attendanceStats['absent_days'] ?? 0 }}</h4>
                                    <small class="text-muted">Absent</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <h4 class="text-info">{{ $attendanceStats['late_days'] ?? 0 }}</h4>
                                <small class="text-muted">Late</small>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="progress">
                                <div class="progress-bar bg-success" role="progressbar" 
                                     style="width: {{ ($attendanceStats['present_days'] ?? 0) / max(($attendanceStats['total_days'] ?? 1), 1) * 100 }}%">
                                </div>
                            </div>
                            <small class="text-muted">
                                {{ number_format(($attendanceStats['present_days'] ?? 0) / max(($attendanceStats['total_days'] ?? 1), 1) * 100, 1) }}% attendance rate
                            </small>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                            <h5>No Attendance Data</h5>
                            <p class="text-muted">Attendance records will appear here.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Performance Summary -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-star me-2"></i>
                        Performance Summary
                    </h4>
                </div>
                <div class="card-body">
                    @if($performanceStats)
                        <div class="text-center">
                            <div class="mb-3">
                                <h2 class="text-warning">{{ $performanceStats['rating'] ?? 'N/A' }}</h2>
                                <p class="text-muted">Overall Rating</p>
                            </div>
                            <div class="row text-center">
                                <div class="col-6">
                                    <h5 class="text-primary">{{ $performanceStats['reviews_count'] ?? 0 }}</h5>
                                    <small class="text-muted">Reviews</small>
                                </div>
                                <div class="col-6">
                                    <h5 class="text-success">{{ $performanceStats['last_review_date'] ?? 'N/A' }}</h5>
                                    <small class="text-muted">Last Review</small>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-star fa-3x text-muted mb-3"></i>
                            <h5>No Performance Data</h5>
                            <p class="text-muted">Performance reviews will appear here.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Trainings -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-graduation-cap me-2"></i>
                        Upcoming Trainings
                    </h4>
                </div>
                <div class="card-body">
                    @if($upcomingTrainings->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Training</th>
                                        <th>Start Date</th>
                                        <th>Duration</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($upcomingTrainings->take(5) as $training)
                                    <tr>
                                        <td>
                                            <h6 class="mb-0">{{ $training->title }}</h6>
                                            <small class="text-muted">{{ $training->description }}</small>
                                        </td>
                                        <td>{{ $training->start_date->format('M d, Y') }}</td>
                                        <td>{{ $training->duration }} days</td>
                                        <td>
                                            <span class="badge bg-info">{{ ucfirst($training->status) }}</span>
                                        </td>
                                        <td>
                                            <a href="{{ route('hr.trainings.show', $training->id) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                            <h5>No Upcoming Trainings</h5>
                            <p class="text-muted">Check back later for new training opportunities.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Documents for Review -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-file-alt me-2"></i>
                        Documents for Review
                        @if($documentsForReview->count() > 0)
                            <span class="badge bg-warning ms-2">{{ $documentsForReview->count() }}</span>
                        @endif
                    </h4>
                </div>
                <div class="card-body">
                    @if($documentsForReview->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Document</th>
                                        <th>Type</th>
                                        <th>Review Date</th>
                                        <th>Days Until Review</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($documentsForReview as $document)
                                    @php
                                        $reviewDate = \Carbon\Carbon::parse($document->review_date);
                                        $daysUntilReview = (int) $reviewDate->diffInDays(\Carbon\Carbon::today(), true);
                                        $isOverdue = $reviewDate->isPast();
                                        $isUrgent = $daysUntilReview <= 7 && !$isOverdue;
                                        $isDueSoon = $daysUntilReview <= 30 && !$isOverdue;
                                    @endphp
                                    <tr class="{{ $isOverdue ? 'table-danger' : ($isUrgent ? 'table-warning' : ($isDueSoon ? 'table-info' : '')) }}">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">
                                                    @if($document->file_extension)
                                                        @switch(strtolower($document->file_extension))
                                                            @case('pdf')
                                                                <i class="fas fa-file-pdf fa-2x text-danger"></i>
                                                                @break
                                                            @case('doc')
                                                            @case('docx')
                                                                <i class="fas fa-file-word fa-2x text-primary"></i>
                                                                @break
                                                            @case('xls')
                                                            @case('xlsx')
                                                                <i class="fas fa-file-excel fa-2x text-success"></i>
                                                                @break
                                                            @case('ppt')
                                                            @case('pptx')
                                                                <i class="fas fa-file-powerpoint fa-2x text-warning"></i>
                                                                @break
                                                            @case('jpg')
                                                            @case('jpeg')
                                                            @case('png')
                                                            @case('gif')
                                                                <i class="fas fa-file-image fa-2x text-info"></i>
                                                                @break
                                                            @default
                                                                <i class="fas fa-file fa-2x text-muted"></i>
                                                        @endswitch
                                                    @else
                                                        <i class="fas fa-file fa-2x text-muted"></i>
                                                    @endif
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $document->title }}</h6>
                                                    <small class="text-muted">{{ $document->file_name }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">{{ ucfirst($document->document_type ?? 'Other') }}</span>
                                        </td>
                                        <td>
                                            <span class="text-muted">
                                                <i class="fas fa-calendar-check me-1"></i>
                                                {{ $reviewDate->format('M d, Y') }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($isOverdue)
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                    Overdue {{ abs($daysUntilReview) }} {{ abs($daysUntilReview) == 1 ? 'day' : 'days' }}
                                                </span>
                                            @elseif($daysUntilReview == 0)
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-exclamation-circle me-1"></i>
                                                    Due Today
                                                </span>
                                            @else
                                                <span class="badge bg-{{ $isUrgent ? 'danger' : ($isDueSoon ? 'warning' : 'success') }}">
                                                    <i class="fas fa-clock me-1"></i>
                                                    {{ $daysUntilReview }} {{ $daysUntilReview == 1 ? 'day' : 'days' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $document->status === 'active' ? 'success' : 'secondary' }}">
                                                {{ ucfirst($document->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('hr.documents.show', $document->id) }}" class="btn btn-sm btn-outline-primary" title="View Document">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if($document->file_path)
                                                    <a href="{{ route('hr.documents.download', $document->id) }}" class="btn btn-sm btn-outline-success" title="Download Document">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="{{ route('hr.documents.index') }}" class="btn btn-primary">View All Documents</a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5>No Documents Need Review</h5>
                            <p class="text-muted">All documents are up to date and don't require immediate review.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- My Contracts -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-file-contract me-2"></i>
                        My Contracts
                        @if($employeeContracts->count() > 0)
                            <span class="badge bg-primary ms-2">{{ $employeeContracts->count() }}</span>
                        @endif
                    </h4>
                </div>
                <div class="card-body">
                    @if($employeeContracts->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Contract Type</th>
                                        <th>Position</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($employeeContracts as $contract)
                                    <tr>
                                        <td>
                                            <span class="badge bg-{{ $contract->type === 'permanent' ? 'success' : ($contract->type === 'temporary' ? 'warning' : 'info') }}">
                                                {{ ucfirst($contract->type) }}
                                            </span>
                                        </td>
                                        <td>{{ $contract->position->title ?? 'N/A' }}</td>
                                        <td>{{ $contract->start_date ? $contract->start_date->format('M d, Y') : 'N/A' }}</td>
                                        <td>{{ $contract->end_date ? $contract->end_date->format('M d, Y') : 'N/A' }}</td>
                                        <td>
                                            <span class="badge bg-{{ $contract->status === 'active' ? 'success' : 'secondary' }}">
                                                {{ ucfirst($contract->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="#" class="btn btn-sm btn-outline-primary" title="View Contract">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if($contract->contract_file_path)
                                                    <a href="#" class="btn btn-sm btn-outline-success" title="Download Contract">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="#" class="btn btn-primary">View All My Contracts</a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-file-contract fa-3x text-muted mb-3"></i>
                            <h5>No Contracts Found</h5>
                            <p class="text-muted">No contracts found for your account.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-lg {
    width: 80px;
    height: 80px;
}

.avatar-title {
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
}

.progress {
    height: 8px;
    border-radius: 4px;
}

.progress-bar {
    border-radius: 4px;
}

.border-end {
    border-right: 1px solid #dee2e6;
}

@media (max-width: 768px) {
    .border-end {
        border-right: none;
        border-bottom: 1px solid #dee2e6;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
    }
}
</style>
@endsection


