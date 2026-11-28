@extends('hr::layouts.app')

@section('title', 'Onboarding Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-user-plus text-primary me-2"></i>
                        Onboarding Management
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Manage all employee onboarding processes and track progress
                            @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                Monitor onboarding processes for your team members
                            @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                Track your onboarding progress and tasks
                            @endif
                        @else
                            Manage all employee onboarding processes and track progress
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
                        <a href="{{ route('hr.onboardings.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            New Onboarding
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
                                Total Onboardings
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $onboardings->total() }}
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
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                In Progress
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $onboardings->where('status', 'in_progress')->count() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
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
                                Completed
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $onboardings->where('status', 'completed')->count() }}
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
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Overdue
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $onboardings->where('target_completion_date', '<', now())->whereNotIn('status', ['completed', 'cancelled'])->count() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="statusFilter" class="form-label">Status</label>
                            <select class="form-control" id="statusFilter">
                                <option value="">All Statuses</option>
                                <option value="not_started">Not Started</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                                <option value="on_hold">On Hold</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="typeFilter" class="form-label">Type</label>
                            <select class="form-control" id="typeFilter">
                                <option value="">All Types</option>
                                <option value="new_hire">New Hire</option>
                                <option value="transfer">Transfer</option>
                                <option value="promotion">Promotion</option>
                                <option value="rehire">Rehire</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="departmentFilter" class="form-label">Department</label>
                            <select class="form-control" id="departmentFilter">
                                <option value="">All Departments</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="searchInput" class="form-label">Search</label>
                            <input type="text" class="form-control" id="searchInput" placeholder="Search employees...">
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <button type="button" class="btn btn-primary" id="applyFilters">
                                <i class="fas fa-search me-2"></i>Apply Filters
                            </button>
                            <button type="button" class="btn btn-secondary ms-2" id="clearFilters">
                                <i class="fas fa-times me-2"></i>Clear Filters
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Onboardings Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-table me-2"></i>
                        Onboarding Processes
                    </h4>
                </div>
                <div class="card-body">
                    @if($onboardings->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="onboardingsTable">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Progress</th>
                                        <th>Start Date</th>
                                        <th>Expected Completion</th>
                                        <th>Department</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($onboardings as $onboarding)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm mr-3">
                                                        <img src="{{ $onboarding->employee->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($onboarding->employee->first_name . ' ' . $onboarding->employee->last_name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                                             alt="{{ $onboarding->employee->first_name }}" class="rounded-circle" width="40">
                                                    </div>
                                                    <div>
                                                        <div class="font-weight-bold">{{ $onboarding->employee->first_name }} {{ $onboarding->employee->last_name }}</div>
                                                        <small class="text-muted">{{ $onboarding->employee->position->title ?? 'N/A' }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-info">{{ ucfirst(str_replace('_', ' ', $onboarding->onboarding_type)) }}</span>
                                            </td>
                                            <td>
                                                @switch($onboarding->status)
                                                    @case('not_started')
                                                        <span class="badge badge-secondary">Not Started</span>
                                                        @break
                                                    @case('in_progress')
                                                        <span class="badge badge-warning">In Progress</span>
                                                        @break
                                                    @case('completed')
                                                        <span class="badge badge-success">Completed</span>
                                                        @break
                                                    @case('on_hold')
                                                        <span class="badge badge-info">On Hold</span>
                                                        @break
                                                    @case('cancelled')
                                                        <span class="badge badge-danger">Cancelled</span>
                                                        @break
                                                    @default
                                                        <span class="badge badge-secondary">{{ ucfirst($onboarding->status) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="progress flex-grow-1 mr-2" style="height: 8px;">
                                                        <div class="progress-bar {{ $onboarding->progress_percentage >= 100 ? 'bg-success' : ($onboarding->progress_percentage >= 75 ? 'bg-warning' : 'bg-info') }}" 
                                                             style="width: {{ $onboarding->progress_percentage ?? 0 }}%"></div>
                                                    </div>
                                                    <small class="text-muted">{{ $onboarding->progress_percentage ?? 0 }}%</small>
                                                </div>
                                            </td>
                                            <td>
                                                @if($onboarding->start_date)
                                                    {{ $onboarding->start_date->format('M d, Y') }}
                                                @else
                                                    <span class="text-muted">Not set</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($onboarding->target_completion_date)
                                                    <div>{{ $onboarding->target_completion_date->format('M d, Y') }}</div>
                                                    @if($onboarding->target_completion_date < now() && !in_array($onboarding->status, ['completed', 'cancelled']))
                                                        <small class="text-danger">Overdue</small>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Not set</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">{{ $onboarding->employee->department->name ?? 'N/A' }}</span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.onboardings.show', $onboarding) }}" 
                                                       class="btn btn-sm btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    
                                                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                                                        <a href="{{ route('hr.onboardings.edit', $onboarding) }}" 
                                                           class="btn btn-sm btn-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    @endif
                                                    
                                                    @if($onboarding->status === 'in_progress')
                                                        <button type="button" class="btn btn-sm btn-success update-progress" 
                                                                data-id="{{ $onboarding->id }}" title="Update Progress">
                                                            <i class="fas fa-tasks"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $onboardings->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-user-plus fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Onboarding Processes Found</h5>
                            <p class="text-muted">There are no onboarding processes to display at the moment.</p>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                                <a href="{{ route('hr.onboardings.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Create First Onboarding
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Filter functionality
    $('#applyFilters').click(function() {
        const status = $('#statusFilter').val();
        const type = $('#typeFilter').val();
        const department = $('#departmentFilter').val();
        const search = $('#searchInput').val();
        
        // Apply filters to table rows
        $('#onboardingsTable tbody tr').each(function() {
            let show = true;
            
            // Status filter
            if (status && !$(this).find('td:nth-child(3) .badge').text().toLowerCase().includes(status.toLowerCase())) {
                show = false;
            }
            
            // Type filter
            if (type && !$(this).find('td:nth-child(2) .badge').text().toLowerCase().includes(type.toLowerCase())) {
                show = false;
            }
            
            // Department filter
            if (department) {
                const rowDepartment = $(this).find('td:nth-child(7) .badge').text();
                if (rowDepartment === 'N/A' || !rowDepartment.includes(department)) {
                    show = false;
                }
            }
            
            // Search filter
            if (search) {
                const employeeName = $(this).find('td:nth-child(1) .font-weight-bold').text().toLowerCase();
                if (!employeeName.includes(search.toLowerCase())) {
                    show = false;
                }
            }
            
            $(this).toggle(show);
        });
    });
    
    // Clear filters
    $('#clearFilters').click(function() {
        $('#statusFilter, #typeFilter, #departmentFilter').val('');
        $('#searchInput').val('');
        $('#applyFilters').click();
    });
    
    // Search on keyup
    $('#searchInput').on('keyup', function() {
        if ($(this).val() === '') {
            $('#applyFilters').click();
        }
    });
    
    // Auto-apply filters on change
    $('#statusFilter, #typeFilter, #departmentFilter').on('change', function() {
        $('#applyFilters').click();
    });
    
    // Update progress functionality
    $('.update-progress').click(function() {
        const onboardingId = $(this).data('id');
        // Redirect to progress update page or show modal
        window.location.href = '/hr/onboardings/' + onboardingId + '/progress';
    });
});
</script>
@endpush
































