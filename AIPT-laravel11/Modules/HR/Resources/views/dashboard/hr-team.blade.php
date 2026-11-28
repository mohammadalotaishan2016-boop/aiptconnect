@extends('hr::layouts.app')

@section('title', 'HR Team Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">HR Team Dashboard</li>
                    </ol>
                </div>
                <h4 class="page-title">HR Team Dashboard</h4>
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
                            <h3 class="stats-number">{{ $stats['total_employees'] }}</h3>
                            <p class="stats-label mb-0">Total Employees</p>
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
                            <h3 class="stats-number">{{ $stats['total_departments'] }}</h3>
                            <p class="stats-label mb-0">Departments</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-building fa-2x opacity-75"></i>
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
    </div>

    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number">{{ $stats['pending_salary_confirmations'] }}</h3>
                            <p class="stats-label mb-0">Salary Confirmations</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-money-bill-wave fa-2x opacity-75"></i>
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
                            <h3 class="stats-number">{{ $stats['active_recruitments'] }}</h3>
                            <p class="stats-label mb-0">Active Recruitments</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-user-plus fa-2x opacity-75"></i>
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
                            <h3 class="stats-number">{{ $stats['active_onboardings'] }}</h3>
                            <p class="stats-label mb-0">Active Onboardings</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-user-check fa-2x opacity-75"></i>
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
                            <h3 class="stats-number">{{ $stats['total_employees'] }}</h3>
                            <p class="stats-label mb-0">Total Active</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-user-check fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contract Statistics -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number">{{ $stats['active_contracts'] }}</h3>
                            <p class="stats-label mb-0">Active Contracts</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-file-contract fa-2x opacity-75"></i>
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
                            <h3 class="stats-number text-warning">{{ $stats['expiring_contracts'] }}</h3>
                            <p class="stats-label mb-0">Expiring Soon (30 days)</p>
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
                            <h3 class="stats-number text-info">{{ $stats['contracts_requiring_review'] }}</h3>
                            <p class="stats-label mb-0">Requiring Review</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clipboard-check fa-2x opacity-75"></i>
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
                            <h3 class="stats-number text-success">{{ $expiringContracts->count() }}</h3>
                            <p class="stats-label mb-0">Recent Expiring</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-calendar-alt fa-2x opacity-75"></i>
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
                                <a href="{{ route('hr.employees.create') }}" class="btn btn-outline-primary btn-lg w-100">
                                    <i class="fas fa-user-plus mb-2"></i><br>
                                    Add Employee
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.departments.create') }}" class="btn btn-outline-success btn-lg w-100">
                                    <i class="fas fa-building mb-2"></i><br>
                                    Add Department
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.leaves.index') }}" class="btn btn-outline-warning btn-lg w-100">
                                    <i class="fas fa-calendar-alt mb-2"></i><br>
                                    Manage Leaves
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.reports.index') }}" class="btn btn-outline-info btn-lg w-100">
                                    <i class="fas fa-chart-bar mb-2"></i><br>
                                    View Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities and Pending Requests -->
    <div class="row">
        <!-- Pending Leave Requests -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-calendar-alt me-2"></i>
                        Pending Leave Requests
                    </h4>
                </div>
                <div class="card-body">
                    @if($leaveRequests->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Type</th>
                                        <th>Days</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($leaveRequests->take(5) as $leave)
                                    @if($leave->employee)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-2">
                                                    <div class="avatar-title bg-primary rounded-circle">
                                                        {{ substr($leave->employee->first_name, 0, 1) }}{{ substr($leave->employee->last_name, 0, 1) }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $leave->employee->first_name }} {{ $leave->employee->last_name }}</h6>
                                                    <small class="text-muted">{{ $leave->employee->department->name ?? 'N/A' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">{{ ucfirst($leave->leave_type) }}</span>
                                        </td>
                                        <td>{{ $leave->total_days }}</td>
                                        <td>
                                            <span class="badge bg-warning">{{ ucfirst($leave->status) }}</span>
                                        </td>
                                        <td>
                                            <a href="{{ route('hr.leaves.show', $leave->id) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="{{ route('hr.leaves.index') }}" class="btn btn-primary">View All Requests</a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5>No Pending Leave Requests</h5>
                            <p class="text-muted">All leave requests have been processed.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="col-lg-6">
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
                                        {{ $activity['timestamp']->diffForHumans() }}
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
                                                    <small class="text-muted">{{ $document->file_name ?? 'No file' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $document->document_type ?? 'other')) }}</span>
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
                                            @if($document->uploadedBy && $document->uploadedBy->first_name)
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-2">
                                                        <div class="avatar-title bg-primary text-white rounded-circle">
                                                            {{ substr($document->uploadedBy->first_name, 0, 1) }}{{ substr($document->uploadedBy->last_name ?? '', 0, 1) }}
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0">{{ $document->uploadedBy->first_name }} {{ $document->uploadedBy->last_name ?? '' }}</h6>
                                                        <small class="text-muted">{{ $document->uploadedBy->employee_id ?? 'N/A' }}</small>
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

    <!-- Expiring Contracts -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Expiring Contracts (Next 30 Days)
                        @if($expiringContracts->count() > 0)
                            <span class="badge bg-warning ms-2">{{ $expiringContracts->count() }}</span>
                        @endif
                    </h4>
                </div>
                <div class="card-body">
                    @if($expiringContracts->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Contract Type</th>
                                        <th>Position</th>
                                        <th>End Date</th>
                                        <th>Days Remaining</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($expiringContracts as $contract)
                                    @if($contract->employee)
                                    @php
                                        $daysRemaining = $contract->days_until_expiry;
                                        $isUrgent = $daysRemaining <= 7;
                                        $isExpiringSoon = $daysRemaining <= 30;
                                    @endphp
                                    <tr class="{{ $isUrgent ? 'table-danger' : ($isExpiringSoon ? 'table-warning' : '') }}">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">
                                                    <div class="avatar-sm bg-primary rounded-circle d-flex align-items-center justify-content-center">
                                                        <span class="text-white fw-bold">
                                                            {{ substr($contract->employee->first_name, 0, 1) }}{{ substr($contract->employee->last_name, 0, 1) }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $contract->employee->first_name }} {{ $contract->employee->last_name }}</h6>
                                                    <small class="text-muted">{{ $contract->employee->employee_id }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $contract->type === 'permanent' ? 'success' : ($contract->type === 'temporary' ? 'warning' : 'info') }}">
                                                {{ ucfirst($contract->type) }}
                                            </span>
                                        </td>
                                        <td>{{ $contract->position->title ?? 'N/A' }}</td>
                                        <td>{{ $contract->end_date ? $contract->end_date->format('M d, Y') : 'N/A' }}</td>
                                        <td>
                                            @if($daysRemaining !== null)
                                                <span class="badge bg-{{ $isUrgent ? 'danger' : ($isExpiringSoon ? 'warning' : 'info') }}">
                                                    {{ $daysRemaining }} days
                                                </span>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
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
                                                <a href="#" class="btn btn-sm btn-outline-warning" title="Renew Contract">
                                                    <i class="fas fa-sync"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="#" class="btn btn-primary">View All Contracts</a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5>No Contracts Expiring Soon</h5>
                            <p class="text-muted">All contracts are up to date and none are expiring in the next 30 days.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Contracts Requiring Review -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-clipboard-check me-2"></i>
                        Contracts Requiring Review
                        @if($contractsRequiringReview->count() > 0)
                            <span class="badge bg-info ms-2">{{ $contractsRequiringReview->count() }}</span>
                        @endif
                    </h4>
                </div>
                <div class="card-body">
                    @if($contractsRequiringReview->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Contract Type</th>
                                        <th>Position</th>
                                        <th>Next Review Date</th>
                                        <th>Days Overdue</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($contractsRequiringReview as $contract)
                                    @if($contract->employee)
                                    @php
                                        $reviewDate = $contract->next_review_date;
                                        $daysOverdue = $reviewDate ? (int) \Carbon\Carbon::parse($reviewDate)->diffInDays(\Carbon\Carbon::today(), true) : 0;
                                        $isOverdue = $daysOverdue > 0;
                                    @endphp
                                    <tr class="{{ $isOverdue ? 'table-warning' : '' }}">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">
                                                    <div class="avatar-sm bg-primary rounded-circle d-flex align-items-center justify-content-center">
                                                        <span class="text-white fw-bold">
                                                            {{ substr($contract->employee->first_name, 0, 1) }}{{ substr($contract->employee->last_name, 0, 1) }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $contract->employee->first_name }} {{ $contract->employee->last_name }}</h6>
                                                    <small class="text-muted">{{ $contract->employee->employee_id }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $contract->type === 'permanent' ? 'success' : ($contract->type === 'temporary' ? 'warning' : 'info') }}">
                                                {{ ucfirst($contract->type) }}
                                            </span>
                                        </td>
                                        <td>{{ $contract->position->title ?? 'N/A' }}</td>
                                        <td>{{ $reviewDate ? \Carbon\Carbon::parse($reviewDate)->format('M d, Y') : 'N/A' }}</td>
                                        <td>
                                            @if($isOverdue)
                                                <span class="badge bg-danger">{{ $daysOverdue }} days overdue</span>
                                            @else
                                                <span class="text-muted">Not overdue</span>
                                            @endif
                                        </td>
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
                                                <a href="#" class="btn btn-sm btn-outline-success" title="Mark as Reviewed">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="#" class="btn btn-primary">View All Contracts</a>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5>No Contracts Require Review</h5>
                            <p class="text-muted">All contracts are up to date and don't require immediate review.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Department Statistics -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-chart-pie me-2"></i>
                        Department Statistics
                    </h4>
                </div>
                <div class="card-body">
                    @if($departmentStats->count() > 0)
                        <div class="row">
                            @foreach($departmentStats as $dept)
                            <div class="col-md-4">
                                <div class="card border">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">{{ $dept->name }}</h5>
                                        <div class="row">
                                            <div class="col-6">
                                                <div class="text-primary">
                                                    <h4>{{ $dept->employee_count }}</h4>
                                                    <small>Employees</small>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="text-success">
                                                    <h4>{{ $dept->manager_name ?? 'N/A' }}</h4>
                                                    <small>Manager</small>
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
                            <i class="fas fa-building fa-3x text-muted mb-3"></i>
                            <h5>No Departments Found</h5>
                            <p class="text-muted">Create departments to see statistics here.</p>
                            <a href="{{ route('hr.departments.create') }}" class="btn btn-primary">Create Department</a>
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
</style>
@endsection

