@extends("hr::layouts.app")

@section('title', 'Recruitment Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Recruitment</li>
                    </ol>
                </div>
                <h4 class="page-title">Recruitment Management</h4>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $recruitments->total() }}</h3>
                            <p class="stats-label mb-0">Total Processes</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-briefcase fa-2x text-primary"></i>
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
                            @php
                                $openRecruitments = $recruitments->where('status', 'open')->count();
                            @endphp
                            <h3 class="stats-number text-success">{{ $openRecruitments }}</h3>
                            <p class="stats-label mb-0">Open Positions</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-door-open fa-2x text-success"></i>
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
                            @php
                                $inProgress = $recruitments->where('status', 'in_progress')->count();
                            @endphp
                            <h3 class="stats-number text-info">{{ $inProgress }}</h3>
                            <p class="stats-label mb-0">In Progress</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clock fa-2x text-info"></i>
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
                            @php
                                $urgentPositions = $recruitments->where('priority', 'urgent')->count();
                            @endphp
                            <h3 class="stats-number text-danger">{{ $urgentPositions }}</h3>
                            <p class="stats-label mb-0">Urgent Positions</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Recruitment Processes</h5>
                        <div class="d-flex gap-2">
                            @if(auth()->user()->hrEmployee && (auth()->user()->hrEmployee?->canManageEmployees()))
                                <a href="{{ route('hr.recruitments.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-1"></i> New Recruitment
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Search and Filters -->
                    <form method="GET" action="{{ route('hr.recruitments.index') }}" class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>Open</option>
                                <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                <option value="on_hold" {{ request('status') == 'on_hold' ? 'selected' : '' }}>On Hold</option>
                                <option value="closed" {{ request('status') == 'closed' ? 'selected' : '' }}>Closed</option>
                                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="position_id" class="form-label">Position</label>
                            <select class="form-select" id="position_id" name="position_id">
                                <option value="">All Positions</option>
                                @foreach($positions as $position)
                                    <option value="{{ $position->id }}" {{ request('position_id') == $position->id ? 'selected' : '' }}>
                                        {{ $position->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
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
                        <div class="col-md-3">
                            <label for="branch_id" class="form-label">Branch</label>
                            <select class="form-select" id="branch_id" name="branch_id">
                                <option value="">All Branches</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }} @if($branch->is_head_office) (Head Office) @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="priority" class="form-label">Priority</label>
                            <select class="form-select" id="priority" name="priority">
                                <option value="">All Priorities</option>
                                @foreach($priorities as $priority)
                                    <option value="{{ $priority }}" {{ request('priority') == $priority ? 'selected' : '' }}>
                                        {{ ucfirst($priority) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-1"></i> Apply Filters
                            </button>
                            <a href="{{ route('hr.recruitments.index') }}" class="btn btn-secondary">
                                <i class="fas fa-undo me-1"></i> Reset
                            </a>
                        </div>
                    </form>

                    <!-- Recruitment Table -->
                    @if($recruitments->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="recruitmentTable">
                                <thead>
                                    <tr>
                                        <th>Position</th>
                                        <th>Department</th>
                                        <th>Branch</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Hiring Manager</th>
                                        <th>Candidates</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recruitments as $recruitment)
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong>{{ $recruitment->position->title ?? 'N/A' }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ $recruitment->position->code ?? '' }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    {{ $recruitment->position->department->name ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($recruitment->branch)
                                                    <span class="badge bg-primary">{{ $recruitment->branch->name }}</span>
                                                    @if($recruitment->branch->is_head_office)
                                                        <br><small class="text-warning"><i class="fas fa-crown"></i> Head Office</small>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Not assigned</span>
                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $statusColors = [
                                                        'draft' => 'secondary',
                                                        'open' => 'success',
                                                        'in_progress' => 'info',
                                                        'on_hold' => 'warning',
                                                        'closed' => 'dark',
                                                        'cancelled' => 'danger'
                                                    ];
                                                    $statusColor = $statusColors[$recruitment->status] ?? 'secondary';
                                                @endphp
                                                <span class="badge bg-{{ $statusColor }}">
                                                    {{ ucfirst(str_replace('_', ' ', $recruitment->status)) }}
                                                </span>
                                            </td>
                                            <td>
                                                @php
                                                    $priorityColors = [
                                                        'low' => 'success',
                                                        'medium' => 'info',
                                                        'high' => 'warning',
                                                        'urgent' => 'danger'
                                                    ];
                                                    $priorityColor = $priorityColors[$recruitment->priority] ?? 'secondary';
                                                @endphp
                                                <span class="badge bg-{{ $priorityColor }}">
                                                    {{ ucfirst($recruitment->priority) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($recruitment->hiring_manager)
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-sm me-2">
                                                            <div class="avatar-title bg-light text-primary rounded-circle">
                                                                {{ strtoupper(substr($recruitment->hiring_manager->first_name, 0, 1) . substr($recruitment->hiring_manager->last_name, 0, 1)) }}
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <strong>{{ $recruitment->hiring_manager->first_name }} {{ $recruitment->hiring_manager->last_name }}</strong>
                                                            <br>
                                                            <small class="text-muted">{{ $recruitment->hiring_manager->position->title ?? 'N/A' }}</small>
                                                        </div>
                                                    </div>
                                                @else
                                                    <span class="text-muted">Not Assigned</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <span class="badge bg-primary me-2">{{ $recruitment->candidates->count() }}</span>
                                                    <small class="text-muted">Candidates</small>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong>{{ \Carbon\Carbon::parse($recruitment->created_at)->format('M d, Y') }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ \Carbon\Carbon::parse($recruitment->created_at)->diffForHumans() }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                        Actions
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <a class="dropdown-item" href="{{ route('hr.recruitments.show', $recruitment) }}">
                                                                <i class="fas fa-eye me-1"></i> View Details
                                                            </a>
                                                        </li>
                                                        @if(auth()->user()->hrEmployee && (auth()->user()->hrEmployee?->canManageEmployees()))
                                                            <li>
                                                                <a class="dropdown-item" href="{{ route('hr.recruitments.edit', $recruitment) }}">
                                                                    <i class="fas fa-edit me-1"></i> Edit
                                                                </a>
                                                            </li>
                                                            @if($recruitment->status === 'open')
                                                                <li>
                                                                    <a class="dropdown-item" href="#" onclick="updateStatus({{ $recruitment->id }}, 'in_progress')">
                                                                        <i class="fas fa-play me-1"></i> Start Process
                                                                    </a>
                                                                </li>
                                                            @endif
                                                            @if($recruitment->status === 'in_progress')
                                                                <li>
                                                                    <a class="dropdown-item" href="#" onclick="updateStatus({{ $recruitment->id }}, 'on_hold')">
                                                                        <i class="fas fa-pause me-1"></i> Put On Hold
                                                                    </a>
                                                                </li>
                                                                <li>
                                                                    <a class="dropdown-item" href="#" onclick="updateStatus({{ $recruitment->id }}, 'closed')">
                                                                        <i class="fas fa-check me-1"></i> Close Position
                                                                    </a>
                                                                </li>
                                                            @endif
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <a class="dropdown-item text-danger" href="#" onclick="confirmDelete({{ $recruitment->id }})">
                                                                    <i class="fas fa-trash me-1"></i> Delete
                                                                </a>
                                                            </li>
                                                        @endif
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <p class="text-muted mb-0">
                                    Showing {{ $recruitments->firstItem() }} to {{ $recruitments->lastItem() }} of {{ $recruitments->total() }} recruitment processes
                                </p>
                            </div>
                            <div>
                                {{ $recruitments->links() }}
                            </div>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-briefcase fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Recruitment Processes Found</h5>
                            <p class="text-muted">There are no recruitment processes matching your criteria.</p>
                            @if(auth()->user()->hrEmployee && (auth()->user()->hrEmployee?->canManageEmployees()))
                                <a href="{{ route('hr.recruitments.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-1"></i> Create First Recruitment
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    @if(auth()->user()->hrEmployee && (auth()->user()->hrEmployee?->canManageEmployees()))
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <a href="{{ route('hr.recruitments.create') }}" class="btn btn-outline-primary w-100 mb-2">
                                <i class="fas fa-plus me-2"></i> New Recruitment
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('hr.positions.index') }}" class="btn btn-outline-info w-100 mb-2">
                                <i class="fas fa-user-tie me-2"></i> Manage Positions
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('hr.departments.index') }}" class="btn btn-outline-success w-100 mb-2">
                                <i class="fas fa-building me-2"></i> Manage Departments
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="#" class="btn btn-outline-warning w-100 mb-2">
                                <i class="fas fa-chart-bar me-2"></i> Recruitment Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize any additional functionality here
    console.log('Recruitment management loaded successfully');
});

// Update recruitment status
function updateStatus(recruitmentId, newStatus) {
    if (confirm('Are you sure you want to update the status of this recruitment process?')) {
        // You can implement AJAX call here to update the status
        window.location.href = `/hr/recruitments/${recruitmentId}/status/${newStatus}`;
    }
}

// Confirm deletion
function confirmDelete(recruitmentId) {
    if (confirm('Are you sure you want to delete this recruitment process? This action cannot be undone.')) {
        // Create a form and submit it for DELETE request
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = `/hr/recruitments/${recruitmentId}`;
        
        var csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        
        var methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';
        
        form.appendChild(csrfToken);
        form.appendChild(methodField);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
@endpush

@push('styles')
<style>
.stats-card {
    transition: transform 0.2s ease-in-out;
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stats-card:hover {
    transform: translateY(-2px);
}

.stats-number {
    font-size: 1.8rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.stats-label {
    color: #6c757d;
    font-size: 0.875rem;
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

.table th {
    font-weight: 600;
    background-color: #f8f9fa;
    border-top: none;
}

.badge {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
}

.btn-sm {
    padding: 0.25rem 0.75rem;
    font-size: 0.875rem;
}

.dropdown-menu {
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border: none;
}

.dropdown-item {
    padding: 0.5rem 1rem;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}

.card {
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.form-label {
    font-weight: 500;
    color: #495057;
}

.btn-outline-primary:hover,
.btn-outline-info:hover,
.btn-outline-success:hover,
.btn-outline-warning:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
</style>
@endpush
@endsection
