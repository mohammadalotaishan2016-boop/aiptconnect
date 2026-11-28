@extends('hr::layouts.app')

@section('title', 'Positions Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-briefcase text-primary me-2"></i>
                        Positions Management
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Manage all job positions, requirements, and career paths
                            @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                View positions in your department
                            @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                View your position details
                            @endif
                        @else
                            Manage all job positions, requirements, and career paths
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
                    
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                        <a href="{{ route('hr.positions.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            New Position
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
                                Total Positions
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $positions->total() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-briefcase fa-2x text-gray-300"></i>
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
                                Active Positions
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $positions->where('status', 'active')->count() }}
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
                                Open Positions
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $positions->where('status', 'active')->filter(function($p) { return $p->headcount > $p->filled_count; })->count() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-plus fa-2x text-gray-300"></i>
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
                                Filled Positions
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $positions->where('status', 'filled')->count() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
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
                                <option value="active">Active</option>
                                <option value="filled">Filled</option>
                                <option value="closed">Closed</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="levelFilter" class="form-label">Level</label>
                            <select class="form-control" id="levelFilter">
                                <option value="">All Levels</option>
                                <option value="entry">Entry</option>
                                <option value="junior">Junior</option>
                                <option value="mid">Mid</option>
                                <option value="senior">Senior</option>
                                <option value="lead">Lead</option>
                                <option value="manager">Manager</option>
                                <option value="director">Director</option>
                                <option value="executive">Executive</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="typeFilter" class="form-label">Type</label>
                            <select class="form-control" id="typeFilter">
                                <option value="">All Types</option>
                                <option value="full_time">Full Time</option>
                                <option value="part_time">Part Time</option>
                                <option value="contract">Contract</option>
                                <option value="internship">Internship</option>
                                <option value="freelance">Freelance</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="searchInput" class="form-label">Search</label>
                            <input type="text" class="form-control" id="searchInput" placeholder="Search positions...">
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

    <!-- Positions Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-table me-2"></i>
                        Job Positions
                    </h4>
                </div>
                <div class="card-body">
                    @if($positions->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="positionsTable">
                                <thead>
                                    <tr>
                                        <th>Position</th>
                                        <th>Department</th>
                                        <th>Level</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Headcount</th>
                                        <th>Salary Range</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($positions as $position)
                                        <tr>
                                            <td>
                                                <div>
                                                    <div class="font-weight-bold text-dark">{{ $position->title }}</div>
                                                    <small class="text-muted">{{ $position->code }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-white">{{ $position->department->name ?? 'N/A' }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary text-white">{{ ucfirst($position->level) }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark">{{ ucfirst(str_replace('_', ' ', $position->type)) }}</span>
                                            </td>
                                            <td>
                                                @switch($position->status)
                                                    @case('active')
                                                        <span class="badge bg-success text-white">Active</span>
                                                        @break
                                                    @case('filled')
                                                        <span class="badge bg-info text-white">Filled</span>
                                                        @break
                                                    @case('closed')
                                                        <span class="badge bg-secondary text-white">Closed</span>
                                                        @break
                                                    @case('draft')
                                                        <span class="badge bg-warning text-dark">Draft</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-secondary text-white">{{ ucfirst($position->status) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <div class="text-center">
                                                    <div class="font-weight-bold text-dark">{{ $position->filled_count ?? 0 }}/{{ $position->headcount }}</div>
                                                    @php
                                                        $percentage = $position->headcount > 0 ? (($position->filled_count ?? 0) / $position->headcount) * 100 : 0;
                                                    @endphp
                                                    <div class="progress" style="height: 6px;">
                                                        <div class="progress-bar {{ $percentage >= 100 ? 'bg-success' : ($percentage >= 75 ? 'bg-warning' : 'bg-info') }}" 
                                                             style="width: {{ min($percentage, 100) }}%"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                @if($position->min_salary && $position->max_salary)
                                                    <div class="font-weight-bold text-dark">
                                                        {{ number_format($position->min_salary, 0) }} - {{ number_format($position->max_salary, 0) }}
                                                    </div>
                                                    <small class="text-muted">{{ $position->currency }}</small>
                                                @else
                                                    <span class="text-muted">Not specified</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.positions.show', $position) }}" 
                                                       class="btn btn-sm btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    
                                                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                                        <a href="{{ route('hr.positions.edit', $position) }}" 
                                                           class="btn btn-sm btn-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>

                                                        @php
                                                            $hasActiveEmployees = $position->employees
                                                                ? $position->employees->where('employment_status', 'active')->count() > 0
                                                                : false;
                                                        @endphp

                                                        <form action="{{ route('hr.positions.destroy', $position) }}"
                                                              method="POST"
                                                              class="d-inline"
                                                              onsubmit="return {{ $hasActiveEmployees ? 'false' : 'confirm(\'Delete this position? This action cannot be undone.\')' }};">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    class="btn btn-sm btn-danger"
                                                                    title="{{ $hasActiveEmployees ? 'Cannot delete: position has active employees' : 'Delete' }}"
                                                                    {{ $hasActiveEmployees ? 'disabled' : '' }}>
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                    
                                                    @if($position->status === 'active' && ($position->headcount > ($position->filled_count ?? 0)))
                                                        <a href="{{ route('hr.recruitments.create') }}?position_id={{ $position->id }}" 
                                                           class="btn btn-sm btn-success" title="Create Recruitment">
                                                            <i class="fas fa-user-plus"></i>
                                                        </a>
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
                            {{ $positions->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-briefcase fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Positions Found</h5>
                            <p class="text-muted">There are no positions to display at the moment.</p>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                <a href="{{ route('hr.positions.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Create First Position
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

<style>
/* Ensure table text is visible */
.table {
    color: #212529;
}

.table th {
    color: #495057;
    font-weight: 600;
    background-color: #f8f9fa;
}

.table td {
    color: #212529;
    vertical-align: middle;
}

.table .font-weight-bold {
    color: #212529 !important;
}

.table .text-muted {
    color: #6c757d !important;
}

/* Badge styling */
.badge {
    font-size: 0.75rem;
    font-weight: 500;
}

.bg-info {
    background-color: #17a2b8 !important;
}

.bg-success {
    background-color: #28a745 !important;
}

.bg-warning {
    background-color: #ffc107 !important;
}

.bg-secondary {
    background-color: #6c757d !important;
}

.bg-light {
    background-color: #f8f9fa !important;
}

/* Progress bar styling */
.progress {
    background-color: #e9ecef;
    border-radius: 0.25rem;
}

.progress-bar {
    border-radius: 0.25rem;
}

/* Button styling */
.btn-group .btn {
    margin-right: 2px;
}

.btn-group .btn:last-child {
    margin-right: 0;
}

/* Card styling */
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

/* Statistics cards */
.border-left-primary {
    border-left: 0.25rem solid #007bff !important;
}

.border-left-success {
    border-left: 0.25rem solid #28a745 !important;
}

.border-left-info {
    border-left: 0.25rem solid #17a2b8 !important;
}

.border-left-warning {
    border-left: 0.25rem solid #ffc107 !important;
}

.text-gray-800 {
    color: #5a5c69 !important;
}

.text-gray-300 {
    color: #dddfeb !important;
}
</style>

@push('scripts')
<script>
$(document).ready(function() {
    // Filter functionality
    $('#applyFilters').click(function() {
        const status = $('#statusFilter').val();
        const level = $('#levelFilter').val();
        const type = $('#typeFilter').val();
        const search = $('#searchInput').val();
        
        // Apply filters to table rows
        $('#positionsTable tbody tr').each(function() {
            let show = true;
            
            // Status filter
            if (status && !$(this).find('td:nth-child(5) .badge').text().toLowerCase().includes(status.toLowerCase())) {
                show = false;
            }
            
            // Level filter
            if (level && !$(this).find('td:nth-child(3) .badge').text().toLowerCase().includes(level.toLowerCase())) {
                show = false;
            }
            
            // Type filter
            if (type && !$(this).find('td:nth-child(4) .badge').text().toLowerCase().includes(type.toLowerCase())) {
                show = false;
            }
            
            // Search filter
            if (search) {
                const positionTitle = $(this).find('td:nth-child(1) .font-weight-bold').text().toLowerCase();
                const positionCode = $(this).find('td:nth-child(1) small').text().toLowerCase();
                if (!positionTitle.includes(search.toLowerCase()) && !positionCode.includes(search.toLowerCase())) {
                    show = false;
                }
            }
            
            $(this).toggle(show);
        });
    });
    
    // Clear filters
    $('#clearFilters').click(function() {
        $('#statusFilter, #levelFilter, #typeFilter').val('');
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
    $('#statusFilter, #levelFilter, #typeFilter').on('change', function() {
        $('#applyFilters').click();
    });
});
</script>
@endpush
