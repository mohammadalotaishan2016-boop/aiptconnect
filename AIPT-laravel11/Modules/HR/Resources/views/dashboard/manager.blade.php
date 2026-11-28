@extends('hr::layouts.app')

@section('title', 'Manager Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Manager Dashboard</li>
                    </ol>
                </div>
                <h4 class="page-title">Manager Dashboard</h4>
            </div>
        </div>
    </div>

    <!-- Department Info -->
    @if($department)
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4 class="mb-1">{{ $department->name ?? 'Department' }}</h4>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    {{ $department->location ?? 'Location not specified' }}
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <span class="badge bg-success fs-6">
                                    <i class="fas fa-check-circle me-1"></i>
                                    {{ $department->status === 'active' ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="row">
            <div class="col-12">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Department Information Not Available</strong>
                    <p class="mb-0">You are assigned as a manager but no department information is available. Please contact HR to update your department assignment.</p>
                </div>
            </div>
        </div>
    @endif

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number">{{ $stats['team_size'] }}</h3>
                            <p class="stats-label mb-0">Team Members</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-users fa-2x opacity-75"></i>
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
                            <h3 class="stats-number">{{ $stats['pending_leaves'] }}</h3>
                            <p class="stats-label mb-0">Pending Leaves</p>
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
                            <h3 class="stats-number">{{ $stats['pending_excuses'] }}</h3>
                            <p class="stats-label mb-0">Pending Excuses</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle fa-2x opacity-75"></i>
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
                            <h3 class="stats-number">{{ $stats['attendance_rate'] }}%</h3>
                            <p class="stats-label mb-0">Attendance Rate</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clock fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
                                <a href="{{ route('hr.manager.employees.index') }}" class="btn btn-outline-primary btn-lg w-100">
                                    <i class="fas fa-users mb-2"></i><br>
                                    Manage Team
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.leaves.index') }}" class="btn btn-outline-warning btn-lg w-100">
                                    <i class="fas fa-calendar-alt mb-2"></i><br>
                                    Leave Requests
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.excuses.index') }}" class="btn btn-outline-info btn-lg w-100">
                                    <i class="fas fa-exclamation-triangle mb-2"></i><br>
                                    Excuse Requests
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.performances.index') }}" class="btn btn-outline-success btn-lg w-100">
                                    <i class="fas fa-star mb-2"></i><br>
                                    Performance Reviews
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Team Overview and Pending Requests -->
    <div class="row">
        <!-- Team Members -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-users me-2"></i>
                        My Team
                    </h4>
                </div>
                <div class="card-body">
                    @if($employees->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Position</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($employees->take(5) as $employee)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-2">
                                                    <div class="avatar-title bg-primary rounded-circle">
                                                        {{ substr($employee->first_name, 0, 1) }}{{ substr($employee->last_name, 0, 1) }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $employee->first_name }} {{ $employee->last_name }}</h6>
                                                    <small class="text-muted">{{ $employee->email }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">{{ $employee->position->name ?? 'N/A' }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $employee->status === 'active' ? 'success' : 'secondary' }}">
                                                {{ ucfirst($employee->status ?? 'unknown') }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ route('hr.manager.employees.show', $employee->id) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="{{ route('hr.manager.employees.index') }}" class="btn btn-primary">View All Team Members</a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5>No Team Members</h5>
                            <p class="text-muted">You don't have any team members assigned yet.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Pending Requests -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-clock me-2"></i>
                        Pending Requests
                    </h4>
                </div>
                <div class="card-body">
                    @if($pendingRequests->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Type</th>
                                        <th>Details</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pendingRequests->take(5) as $request)
                                    <tr>
                                        <td>
                                            @php
                                                $reqEmployee = $request->employee;
                                            @endphp
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-2">
                                                    <div class="avatar-title bg-warning rounded-circle">
                                                        {{ substr($reqEmployee->first_name ?? '', 0, 1) }}{{ substr($reqEmployee->last_name ?? '', 0, 1) }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">
                                                        @if($reqEmployee)
                                                            {{ $reqEmployee->first_name }} {{ $reqEmployee->last_name }}
                                                        @else
                                                            <span class="text-muted">Unknown employee</span>
                                                        @endif
                                                    </h6>
                                                    <small class="text-muted">{{ $request->created_at->diffForHumans() }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if($request->type === 'leave')
                                                <span class="badge bg-info">Leave Request</span>
                                            @elseif($request->type === 'excuse')
                                                <span class="badge bg-warning">Excuse Request</span>
                                            @else
                                                <span class="badge bg-secondary">{{ ucfirst($request->type ?? 'unknown') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($request->type === 'leave')
                                                {{ $request->total_days }} days
                                            @elseif($request->type === 'excuse')
                                                {{ $request->reason }}
                                            @else
                                                {{ $request->description ?? 'N/A' }}
                                            @endif
                                        </td>
                                        <td>
                                            @if($request->type === 'leave')
                                                <a href="{{ route('hr.leaves.show', $request->id) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            @elseif($request->type === 'excuse')
                                                <a href="{{ route('hr.excuses.show', $request->id) }}" class="btn btn-sm btn-outline-warning">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            @else
                                                <button class="btn btn-sm btn-outline-secondary" disabled>
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5>No Pending Requests</h5>
                            <p class="text-muted">All requests have been processed.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Department Vacation Statistics -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-chart-bar me-2"></i>
                        Department Vacation Statistics
                    </h4>
                </div>
                <div class="card-body">
                    @if($departmentVacationStats->count() > 0)
                        <div class="row">
                            @foreach($departmentVacationStats as $stat)
                            <div class="col-md-4">
                                <div class="card border">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">{{ $stat->employee_name }}</h5>
                                        <div class="row">
                                            <div class="col-6">
                                                <div class="text-primary">
                                                    <h4>{{ $stat->used_days }}</h4>
                                                    <small>Used Days</small>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="text-success">
                                                    <h4>{{ $stat->remaining_days }}</h4>
                                                    <small>Remaining</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mt-2">
                                            <div class="progress">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: {{ ($stat->used_days / ($stat->used_days + $stat->remaining_days)) * 100 }}%">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                            <h5>No Vacation Statistics</h5>
                            <p class="text-muted">Vacation data will appear here as employees take leaves.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-history me-2"></i>
                        Recent Activities
                    </h4>
                </div>
                <div class="card-body">
                    @if($recentActivities->count() > 0)
                        <div class="timeline">
                            @foreach($recentActivities->take(5) as $activity)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-primary"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">{{ $activity['message'] }}</h6>
                                    <p class="timeline-text text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        {{ $activity['timestamp'] ? $activity['timestamp']->diffForHumans() : 'Unknown time' }}
                                    </p>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-info-circle fa-3x text-info mb-3"></i>
                            <h5>No Recent Activities</h5>
                            <p class="text-muted">Activities will appear here as they occur.</p>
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
                                        <th>Uploaded By</th>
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
                                            @if($document->uploadedBy)
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-2">
                                                        <div class="avatar-title bg-primary text-white rounded-circle">
                                                            {{ substr($document->uploadedBy->first_name, 0, 1) }}{{ substr($document->uploadedBy->last_name, 0, 1) }}
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0">{{ $document->uploadedBy->first_name }} {{ $document->uploadedBy->last_name }}</h6>
                                                        <small class="text-muted">{{ $document->uploadedBy->employee_id }}</small>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-muted">Unknown</span>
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
                                                <a href="{{ route('hr.documents.edit', $document->id) }}" class="btn btn-sm btn-outline-warning" title="Edit Document">
                                                    <i class="fas fa-edit"></i>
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

    <!-- Department Contracts -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-file-contract me-2"></i>
                        Department Contracts
                        @if($departmentContracts->count() > 0)
                            <span class="badge bg-primary ms-2">{{ $departmentContracts->count() }}</span>
                        @endif
                    </h4>
                </div>
                <div class="card-body">
                    @if($departmentContracts->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Contract Type</th>
                                        <th>Position</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($departmentContracts as $contract)
                                    <tr>
                                        <td>
                                            @php
                                                $contractEmployee = $contract->employee;
                                            @endphp
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">
                                                    <div class="avatar-sm bg-primary rounded-circle d-flex align-items-center justify-content-center">
                                                        <span class="text-white fw-bold">
                                                            {{ substr($contractEmployee->first_name ?? '', 0, 1) }}{{ substr($contractEmployee->last_name ?? '', 0, 1) }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">
                                                        @if($contractEmployee)
                                                            {{ $contractEmployee->first_name }} {{ $contractEmployee->last_name }}
                                                        @else
                                                            <span class="text-muted">Unknown employee</span>
                                                        @endif
                                                    </h6>
                                                    <small class="text-muted">{{ $contractEmployee->employee_id ?? 'N/A' }}</small>
                                                </div>
                                            </div>
                                        </td>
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
                                                <a href="#" class="btn btn-sm btn-outline-warning" title="Edit Contract">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="#" class="btn btn-primary">View All Contracts</a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-file-contract fa-3x text-muted mb-3"></i>
                            <h5>No Active Contracts</h5>
                            <p class="text-muted">No active contracts found for this department.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -35px;
    top: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.timeline-content {
    padding-left: 20px;
}

.timeline-title {
    margin-bottom: 5px;
    font-size: 14px;
}

.timeline-text {
    font-size: 12px;
    margin-bottom: 0;
}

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
}

.progress {
    height: 8px;
    border-radius: 4px;
}

.progress-bar {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}
</style>
@endsection
