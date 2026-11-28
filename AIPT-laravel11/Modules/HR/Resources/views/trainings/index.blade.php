@extends("hr::layouts.app")

@section('title', 'Training Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-graduation-cap text-primary me-2"></i>
                        Training Management
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Manage and monitor all training programs, enrollments, and certifications
                            @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                Monitor training programs for your department
                            @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                View available training programs and your enrollments
                            @endif
                        @else
                            Manage and monitor training programs, enrollments, and certifications
                        @endif
                    </p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee)
                        @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                            <a href="{{ route('hr.dashboard.hr-team') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                            <a href="{{ route('hr.dashboard.manager') }}" class="btn btn-secondary">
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
                        <a href="{{ route('hr.trainings.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            New Training Program
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $trainings->total() }}</h4>
                            <small>Total Programs</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-graduation-cap fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $trainings->where('status', 'active')->count() }}</h4>
                            <small>Active Programs</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-play fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $trainings->where('status', 'upcoming')->count() }}</h4>
                            <small>Upcoming</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-calendar fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $trainings->where('status', 'completed')->count() }}</h4>
                            <small>Completed</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-filter me-2"></i>
                        Filters
                    </h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.trainings.index') }}" id="trainingFilters">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-control" id="status" name="status">
                                    <option value="">All Statuses</option>
                                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="upcoming" {{ request('status') == 'upcoming' ? 'selected' : '' }}>Upcoming</option>
                                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="department_id" class="form-label">Department</label>
                                <select class="form-control" id="department_id" name="department_id">
                                    <option value="">All Departments</option>
                                    @foreach($departments ?? [] as $department)
                                        <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="type" class="form-label">Type</label>
                                <select class="form-control" id="type" name="type">
                                    <option value="">All Types</option>
                                    @foreach($types ?? [] as $type)
                                        <option value="{{ $type }}" {{ request('type') == $type ? 'selected' : '' }}>
                                            {{ ucwords(str_replace('_', ' ', $type)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="{{ request('search') }}" placeholder="Search trainings...">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="start_date" class="form-label">Start Date From</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" 
                                       value="{{ request('start_date') }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="end_date" class="form-label">End Date To</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" 
                                       value="{{ request('end_date') }}">
                            </div>
                            <div class="col-md-6 mb-3 d-flex align-items-end">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-2"></i>
                                        Apply Filters
                                    </button>
                                    <a href="{{ route('hr.trainings.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>
                                        Clear Filters
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Training Programs Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-table me-2"></i>
                        Training Programs
                    </h5>
                </div>
                <div class="card-body">
                    @if($trainings->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="trainingsTable">
                                <thead>
                                    <tr>
                                        <th>Training Program</th>
                                        <th>Department</th>
                                        <th>Instructor</th>
                                        <th>Schedule</th>
                                        <th>Duration</th>
                                        <th>Capacity</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($trainings as $training)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    @if($training->image_path)
                                                        <img src="{{ asset($training->image_path) }}" 
                                                             class="rounded me-2" width="40" height="40" 
                                                             alt="{{ $training->title }}">
                                                    @else
                                                        <div class="bg-secondary rounded d-flex align-items-center justify-content-center me-2" 
                                                             style="width: 40px; height: 40px;">
                                                            <i class="fas fa-graduation-cap text-white"></i>
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <div class="font-weight-bold text-dark">{{ $training->title }}</div>
                                                        <small class="text-muted">{{ $training->code }}</small>
                                                        <div class="text-muted small">{{ Str::limit($training->description, 60) }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-white">
                                                    {{ $training->department->name ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($training->instructor)
                                                    <div class="font-weight-bold text-dark">{{ $training->instructor->name }}</div>
                                                    <small class="text-muted">{{ $training->instructor->email }}</small>
                                                @else
                                                    <span class="text-muted">Not assigned</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="font-weight-bold text-dark">
                                                    {{ \Carbon\Carbon::parse($training->start_date)->format('M d, Y') }}
                                                </div>
                                                <small class="text-muted">
                                                    to {{ \Carbon\Carbon::parse($training->end_date)->format('M d, Y') }}
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark">
                                                    {{ $training->duration }} {{ $training->duration_unit }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="text-center">
                                                    <div class="font-weight-bold text-dark">
                                                        {{ $training->enrollments->count() }}/{{ $training->capacity }}
                                                    </div>
                                                    @php
                                                        $percentage = $training->capacity > 0 ? 
                                                            ($training->enrollments->count() / $training->capacity) * 100 : 0;
                                                    @endphp
                                                    <div class="progress" style="height: 6px;">
                                                        <div class="progress-bar bg-{{ $percentage >= 90 ? 'danger' : ($percentage >= 75 ? 'warning' : 'success') }}" 
                                                             style="width: {{ min($percentage, 100) }}%"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                @switch($training->status)
                                                    @case('draft')
                                                        <span class="badge bg-secondary text-white">Draft</span>
                                                        @break
                                                    @case('upcoming')
                                                        <span class="badge bg-info text-white">Upcoming</span>
                                                        @break
                                                    @case('active')
                                                        <span class="badge bg-success text-white">Active</span>
                                                        @break
                                                    @case('completed')
                                                        <span class="badge bg-warning text-dark">Completed</span>
                                                        @break
                                                    @case('cancelled')
                                                        <span class="badge bg-danger text-white">Cancelled</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-light text-dark">{{ ucfirst($training->status) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.trainings.show', $training) }}" 
                                                       class="btn btn-sm btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                                                        <a href="{{ route('hr.trainings.edit', $training) }}" 
                                                           class="btn btn-sm btn-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        @if($training->status === 'draft')
                                                            <button type="button" class="btn btn-sm btn-success" 
                                                                    onclick="activateTraining({{ $training->id }})" title="Activate">
                                                                <i class="fas fa-play"></i>
                                                            </button>
                                                        @endif
                                                        @if($training->status === 'active')
                                                            <button type="button" class="btn btn-sm btn-info" 
                                                                    onclick="completeTraining({{ $training->id }})" title="Mark Complete">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        @endif
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                onclick="deleteTraining({{ $training->id }})" title="Delete">
                                                            <i class="fas fa-trash"></i>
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
                            {{ $trainings->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Training Programs Found</h5>
                            <p class="text-muted">
                                @if(request()->hasAny(['status', 'department_id', 'type', 'search', 'start_date', 'end_date']))
                                    No training programs match your current filters. Try adjusting your search criteria.
                                @else
                                    No training programs have been created yet.
                                @endif
                            </p>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                                <a href="{{ route('hr.trainings.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Create First Training Program
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Training Modal -->
<div class="modal fade" id="deleteTrainingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Training Program</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this training program?</p>
                <p class="text-danger"><strong>This action cannot be undone.</strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteTrainingForm" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete Training Program</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize DataTable
    if ($('#trainingsTable').length) {
        $('#trainingsTable').DataTable({
            pageLength: 25,
            order: [[3, 'desc']], // Sort by start date by default
            responsive: true
        });
    }
    
    // Auto-submit form when filters change
    $('#status, #department_id, #type').change(function() {
        $('#trainingFilters').submit();
    });
});

function deleteTraining(trainingId) {
    if (confirm('Are you sure you want to delete this training program? This action cannot be undone.')) {
        // Create a form and submit it
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/hr/trainings/${trainingId}`;
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        
        const methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';
        
        form.appendChild(csrfToken);
        form.appendChild(methodField);
        document.body.appendChild(form);
        form.submit();
    }
}

function activateTraining(trainingId) {
    if (confirm('Are you sure you want to activate this training program?')) {
        // You can implement AJAX call here to activate the training
        // For now, redirect to edit page
        window.location.href = `/hr/trainings/${trainingId}/edit`;
    }
}

function completeTraining(trainingId) {
    if (confirm('Are you sure you want to mark this training program as completed?')) {
        // You can implement AJAX call here to complete the training
        // For now, redirect to edit page
        window.location.href = `/hr/trainings/${trainingId}/edit`;
    }
}
</script>
@endpush

<style>
/* Custom styling for the trainings view */
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.badge {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
}

.table th {
    background-color: #f8f9fa;
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.table td {
    vertical-align: middle;
}

.btn-group .btn {
    margin-right: 0.25rem;
}

.btn-group .btn:last-child {
    margin-right: 0;
}

/* Statistics cards */
.card.bg-primary, .card.bg-success, .card.bg-info, .card.bg-warning {
    border: none;
}

.card.bg-primary .card-body, .card.bg-success .card-body, 
.card.bg-info .card-body, .card.bg-warning .card-body {
    padding: 1.5rem;
}

/* Progress bar styling */
.progress {
    background-color: #e9ecef;
    border-radius: 0.25rem;
}

.progress-bar {
    border-radius: 0.25rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .d-flex.justify-content-between {
        flex-direction: column;
        gap: 1rem;
    }
    
    .btn-group {
        display: flex;
        flex-direction: column;
    }
    
    .btn-group .btn {
        margin-bottom: 0.25rem;
        margin-right: 0;
    }
}
</style>
