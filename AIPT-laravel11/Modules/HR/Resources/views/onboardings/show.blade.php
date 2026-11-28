@extends('hr::layouts.app')

@section('title', 'Onboarding Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-user-plus text-primary me-2"></i>
                        Onboarding Details
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Comprehensive view of employee onboarding process
                            @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                Monitor onboarding progress for team member
                            @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                Track your onboarding progress and tasks
                            @endif
                        @else
                            Comprehensive view of employee onboarding process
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
                    
                    <a href="{{ route('hr.onboardings.index') }}" class="btn btn-secondary">
                        <i class="fas fa-list me-2"></i>
                        View All Onboardings
                    </a>
                    
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                        <a href="{{ route('hr.onboardings.edit', $onboarding) }}" class="btn btn-warning">
                            <i class="fas fa-edit me-2"></i>
                            Edit Onboarding
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Status Alert -->
    <div class="row mb-4">
        <div class="col-12">
            @switch($onboarding->status)
                @case('not_started')
                    <div class="alert alert-secondary" role="alert">
                        <i class="fas fa-clock me-2"></i>
                        <strong>Status: Not Started</strong> - Onboarding process is ready to begin
                    </div>
                    @break
                @case('in_progress')
                    <div class="alert alert-warning" role="alert">
                        <i class="fas fa-play me-2"></i>
                        <strong>Status: In Progress</strong> - Onboarding process is currently active
                    </div>
                    @break
                @case('completed')
                    <div class="alert alert-success" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Status: Completed</strong> - Onboarding process has been successfully completed
                    </div>
                    @break
                @case('on_hold')
                    <div class="alert alert-info" role="alert">
                        <i class="fas fa-pause me-2"></i>
                        <strong>Status: On Hold</strong> - Onboarding process is temporarily paused
                    </div>
                    @break
                @case('cancelled')
                    <div class="alert alert-danger" role="alert">
                        <i class="fas fa-times-circle me-2"></i>
                        <strong>Status: Cancelled</strong> - Onboarding process has been cancelled
                    </div>
                    @break
                @default
                    <div class="alert alert-secondary" role="alert">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Status: {{ ucfirst($onboarding->status) }}</strong>
                    </div>
            @endswitch
        </div>
    </div>

    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Employee Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user me-2"></i>
                        Employee Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 text-center mb-3">
                            <img src="{{ $onboarding->employee->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($onboarding->employee->first_name . ' ' . $onboarding->employee->last_name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                 alt="{{ $onboarding->employee->first_name }}" class="rounded-circle img-fluid" width="120">
                        </div>
                        <div class="col-md-9">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Name:</strong> {{ $onboarding->employee->first_name }} {{ $onboarding->employee->last_name }}</p>
                                    <p><strong>Position:</strong> {{ $onboarding->employee->position->title ?? 'N/A' }}</p>
                                    <p><strong>Department:</strong> {{ $onboarding->employee->department->name ?? 'N/A' }}</p>
                                    <p><strong>Employee ID:</strong> {{ $onboarding->employee->employee_id ?? 'N/A' }}</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Onboarding Type:</strong> 
                                        <span class="badge badge-info">{{ ucfirst(str_replace('_', ' ', $onboarding->onboarding_type)) }}</span>
                                    </p>
                                    <p><strong>Start Date:</strong> 
                                        {{ $onboarding->start_date ? $onboarding->start_date->format('M d, Y') : 'Not set' }}
                                    </p>
                                    <p><strong>Expected Completion:</strong> 
                                        {{ $onboarding->target_completion_date ? $onboarding->target_completion_date->format('M d, Y') : 'Not set' }}
                                    </p>
                                    @if($onboarding->actual_completion_date)
                                        <p><strong>Actual Completion:</strong> 
                                            {{ $onboarding->actual_completion_date->format('M d, Y') }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Progress Tracking -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-tasks me-2"></i>
                        Progress Tracking
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="font-weight-bold">Overall Progress</span>
                            <span class="text-muted">{{ $onboarding->progress_percentage ?? 0 }}%</span>
                        </div>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar {{ $onboarding->progress_percentage >= 100 ? 'bg-success' : ($onboarding->progress_percentage >= 75 ? 'bg-warning' : 'bg-info') }}" 
                                 style="width: {{ $onboarding->progress_percentage ?? 0 }}%">
                                {{ $onboarding->progress_percentage ?? 0 }}%
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Current Phase:</strong> {{ $onboarding->current_phase ?? 1 }} of {{ $onboarding->total_phases ?? 5 }}</p>
                            <p><strong>Total Phases:</strong> {{ $onboarding->total_phases ?? 5 }}</p>
                        </div>
                        <div class="col-md-6">
                            @if($onboarding->target_completion_date)
                                @if($onboarding->target_completion_date < now() && !in_array($onboarding->status, ['completed', 'cancelled']))
                                    <p class="text-danger">
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        <strong>Overdue:</strong> {{ $onboarding->target_completion_date->diffForHumans() }}
                                    </p>
                                @else
                                    <p class="text-muted">
                                        <strong>Due:</strong> {{ $onboarding->target_completion_date->diffForHumans() }}
                                    </p>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Team Assignments -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>
                        Team Assignments
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <i class="fas fa-user-tie fa-2x text-primary mb-2"></i>
                                <h6>HR Coordinator</h6>
                                @if($onboarding->assigned_hr)
                                    <p class="mb-1">{{ $onboarding->assigned_hr->first_name }} {{ $onboarding->assigned_hr->last_name }}</p>
                                    <small class="text-muted">{{ $onboarding->assigned_hr->position->title ?? 'N/A' }}</small>
                                @else
                                    <p class="text-muted">Not assigned</p>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <i class="fas fa-user-friends fa-2x text-success mb-2"></i>
                                <h6>Buddy/Mentor</h6>
                                @if($onboarding->buddy)
                                    <p class="mb-1">{{ $onboarding->buddy->first_name }} {{ $onboarding->buddy->last_name }}</p>
                                    <small class="text-muted">{{ $onboarding->buddy->position->title ?? 'N/A' }}</small>
                                @else
                                    <p class="text-muted">Not assigned</p>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <i class="fas fa-user-shield fa-2x text-warning mb-2"></i>
                                <h6>Manager</h6>
                                @if($onboarding->manager)
                                    <p class="mb-1">{{ $onboarding->manager->first_name }} {{ $onboarding->manager->last_name }}</p>
                                    <small class="text-muted">{{ $onboarding->manager->position->title ?? 'N/A' }}</small>
                                @else
                                    <p class="text-muted">Not assigned</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Task Checklist -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-check-square me-2"></i>
                        Task Checklist
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary">Pre-Start Tasks</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->welcome_package_sent ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->welcome_package_sent ? 'text-success' : 'text-muted' }}">
                                    Welcome Package Sent
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->equipment_ordered ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->equipment_ordered ? 'text-success' : 'text-muted' }}">
                                    Equipment Ordered
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->access_cards_issued ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->access_cards_issued ? 'text-success' : 'text-muted' }}">
                                    Access Cards Issued
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary">System Setup</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->email_account_created ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->email_account_created ? 'text-success' : 'text-muted' }}">
                                    Email Account Created
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->system_access_granted ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->system_access_granted ? 'text-success' : 'text-muted' }}">
                                    System Access Granted
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->training_assigned ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->training_assigned ? 'text-success' : 'text-muted' }}">
                                    Training Assigned
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <h6 class="text-primary">Documentation</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->documents_collected ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->documents_collected ? 'text-success' : 'text-muted' }}">
                                    Documents Collected
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->documents_verified ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->documents_verified ? 'text-success' : 'text-muted' }}">
                                    Documents Verified
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary">Benefits & Payroll</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->benefits_enrolled ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->benefits_enrolled ? 'text-success' : 'text-muted' }}">
                                    Benefits Enrollment Started
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" disabled 
                                       {{ $onboarding->payroll_setup_completed ? 'checked' : '' }}>
                                <label class="form-check-label {{ $onboarding->payroll_setup_completed ? 'text-success' : 'text-muted' }}">
                                    Payroll Setup Completed
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notes and Feedback -->
            @if($onboarding->notes || $onboarding->first_day_activities)
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-sticky-note me-2"></i>
                            Additional Information
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($onboarding->first_day_activities)
                            <div class="mb-3">
                                <h6 class="text-primary">First Day Activities</h6>
                                <p class="mb-0">{{ $onboarding->first_day_activities }}</p>
                            </div>
                        @endif
                        
                        @if($onboarding->notes)
                            <div>
                                <h6 class="text-primary">Additional Notes</h6>
                                <p class="mb-0">{{ $onboarding->notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Timeline -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-clock me-2"></i>
                        Timeline
                    </h5>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-marker bg-primary"></div>
                            <div class="timeline-content">
                                <h6 class="mb-1">Onboarding Created</h6>
                                <small class="text-muted">{{ $onboarding->created_at->format('M d, Y') }}</small>
                            </div>
                        </div>
                        
                        @if($onboarding->start_date)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-info"></div>
                                <div class="timeline-content">
                                    <h6 class="mb-1">Start Date</h6>
                                    <small class="text-muted">{{ $onboarding->start_date->format('M d, Y') }}</small>
                                </div>
                            </div>
                        @endif
                        
                        @if($onboarding->orientation_date)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-warning"></div>
                                <div class="timeline-content">
                                    <h6 class="mb-1">Orientation</h6>
                                    <small class="text-muted">{{ $onboarding->orientation_date->format('M d, Y') }}</small>
                                </div>
                            </div>
                        @endif
                        
                        @if($onboarding->target_completion_date)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-success"></div>
                                <div class="timeline-content">
                                    <h6 class="mb-1">Expected Completion</h6>
                                    <small class="text-muted">{{ $onboarding->target_completion_date->format('M d, Y') }}</small>
                                </div>
                            </div>
                        @endif
                        
                        @if($onboarding->actual_completion_date)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-success"></div>
                                <div class="timeline-content">
                                    <h6 class="mb-1">Completed</h6>
                                    <small class="text-muted">{{ $onboarding->actual_completion_date->format('M d, Y') }}</small>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-bolt me-2"></i>
                            Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($onboarding->status === 'in_progress')
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Progress is automatically calculated based on completed checklist items.
                            </div>
                        @endif
                        
                        @if($onboarding->status === 'not_started')
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Onboarding process is ready to begin. Contact HR team to start.
                            </div>
                        @endif
                        
                        @if($onboarding->status === 'on_hold')
                            <div class="alert alert-warning">
                                <i class="fas fa-pause me-2"></i>
                                Onboarding process is currently on hold. Contact HR team to resume.
                            </div>
                        @endif
                        
                        @if($onboarding->status === 'in_progress')
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                Onboarding process is in progress. Complete checklist items to advance.
                            </div>
                        @endif
                        
                        @if($onboarding->status === 'completed')
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                Onboarding process has been completed successfully.
                            </div>
                        @endif
                        
                        @if($onboarding->status === 'cancelled')
                            <div class="alert alert-danger">
                                <i class="fas fa-times-circle me-2"></i>
                                Onboarding process has been cancelled.
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Contact Information -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-address-book me-2"></i>
                        Contact Information
                    </h5>
                </div>
                <div class="card-body">
                    @if($onboarding->assigned_hr)
                        <div class="mb-3">
                            <h6 class="text-primary">HR Coordinator</h6>
                            <p class="mb-1">{{ $onboarding->assigned_hr->first_name }} {{ $onboarding->assigned_hr->last_name }}</p>
                            <small class="text-muted">{{ $onboarding->assigned_hr->email ?? 'Email not available' }}</small>
                        </div>
                    @endif
                    
                    @if($onboarding->buddy)
                        <div class="mb-3">
                            <h6 class="text-success">Buddy/Mentor</h6>
                            <p class="mb-1">{{ $onboarding->buddy->first_name }} {{ $onboarding->buddy->last_name }}</p>
                            <small class="text-muted">{{ $onboarding->buddy->email ?? 'Email not available' }}</small>
                        </div>
                    @endif
                    
                    @if($onboarding->manager)
                        <div>
                            <h6 class="text-warning">Manager</h6>
                            <p class="mb-1">{{ $onboarding->manager->first_name }} {{ $onboarding->manager->last_name }}</p>
                            <small class="text-muted">{{ $onboarding->manager->email ?? 'Email not available' }}</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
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
    top: 5px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid #fff;
    box-shadow: 0 0 0 3px #e3e6f0;
}

.timeline-item:not(:last-child)::after {
    content: '';
    position: absolute;
    left: -29px;
    top: 17px;
    width: 2px;
    height: calc(100% + 3px);
    background-color: #e3e6f0;
}

.timeline-content h6 {
    margin-bottom: 5px;
    font-size: 14px;
}

.timeline-content small {
    font-size: 12px;
}
</style>
@endpush

@push('scripts')
<script>
// Onboarding action functions removed - status changes should be handled through proper forms or admin interface

// Cancel function removed - status changes should be handled through proper forms or admin interface
</script>
@endpush
































