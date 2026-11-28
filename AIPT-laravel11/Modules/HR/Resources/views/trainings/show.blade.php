@extends("hr::layouts.app")

@section('title', 'Training Details - ' . $training->title)

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-graduation-cap text-primary me-2"></i>
                        {{ $training->title }}
                    </h1>
                    <p class="text-muted mb-0">
                        Training Program Details
                    </p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                        <a href="{{ route('hr.trainings.edit', $training) }}" class="btn btn-warning">
                            <i class="fas fa-edit me-2"></i>
                            Edit Training
                        </a>
                    @endif
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                        <a href="{{ route('hr.employee.training') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to My Trainings
                        </a>
                    @else
                        <a href="{{ route('hr.trainings.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Trainings
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Training Information -->
        <div class="col-md-8">
            <!-- Basic Information Card -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Training Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Training Code:</strong></td>
                                    <td><span class="badge bg-primary">{{ $training->code ?? 'N/A' }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Type:</strong></td>
                                    <td><span class="badge bg-info">{{ ucfirst(str_replace('_', ' ', $training->type ?? 'N/A')) }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Format:</strong></td>
                                    <td>
                                        @if($training->format)
                                            <span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $training->format)) }}</span>
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Department:</strong></td>
                                    <td>
                                        @if($training->department)
                                            <span class="badge bg-success">{{ $training->department->name }}</span>
                                        @else
                                            <span class="text-muted">All Departments</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Instructor:</strong></td>
                                    <td>
                                        @if($training->instructorEmployee)
                                            {{ $training->instructorEmployee->first_name }} {{ $training->instructorEmployee->last_name }}
                                        @elseif($training->instructor)
                                            {{ $training->instructor }}
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Start Date:</strong></td>
                                    <td>{{ $training->start_date ? $training->start_date->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>End Date:</strong></td>
                                    <td>{{ $training->end_date ? $training->end_date->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Duration:</strong></td>
                                    <td>{{ $training->duration_hours }} hours</td>
                                </tr>
                                <tr>
                                    <td><strong>Location:</strong></td>
                                    <td>{{ $training->location ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        @switch($training->status)
                                            @case('planned')
                                                <span class="badge bg-secondary">Planned</span>
                                                @break
                                            @case('in_progress')
                                                <span class="badge bg-primary">In Progress</span>
                                                @break
                                            @case('completed')
                                                <span class="badge bg-success">Completed</span>
                                                @break
                                            @case('cancelled')
                                                <span class="badge bg-danger">Cancelled</span>
                                                @break
                                            @case('published')
                                                <span class="badge bg-info">Published</span>
                                                @break
                                            @case('draft')
                                                <span class="badge bg-warning">Draft</span>
                                                @break
                                            @default
                                                <span class="badge bg-secondary">{{ ucfirst($training->status) }}</span>
                                        @endswitch
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Description Card -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-align-left me-2"></i>
                        Description
                    </h5>
                </div>
                <div class="card-body">
                    <p>{{ $training->description ?? 'No description provided' }}</p>
                </div>
            </div>

            <!-- Learning Objectives Card -->
            @if($training->objectives)
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-bullseye me-2"></i>
                            Learning Objectives
                        </h5>
                    </div>
                    <div class="card-body">
                        <p>{{ $training->objectives }}</p>
                    </div>
                </div>
            @endif

            <!-- Prerequisites Card -->
            @if($training->prerequisites)
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-check-circle me-2"></i>
                            Prerequisites
                        </h5>
                    </div>
                    <div class="card-body">
                        <p>{{ $training->prerequisites }}</p>
                    </div>
                </div>
            @endif

            <!-- Materials Provided Card -->
            @if($training->materials_provided)
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-book me-2"></i>
                            Materials Provided
                        </h5>
                    </div>
                    <div class="card-body">
                        <p>{{ $training->materials_provided }}</p>
                    </div>
                </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Enrollment Statistics Card -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>
                        Enrollment Statistics
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <h4 class="text-primary">{{ $enrollmentStats['total_enrolled'] ?? 0 }}</h4>
                            <small class="text-muted">Enrolled</small>
                        </div>
                        <div class="col-6 mb-3">
                            <h4 class="text-success">{{ $training->max_participants ?? 0 }}</h4>
                            <small class="text-muted">Capacity</small>
                        </div>
                        <div class="col-6 mb-3">
                            <h4 class="text-warning">{{ $enrollmentStats['in_progress'] ?? 0 }}</h4>
                            <small class="text-muted">In Progress</small>
                        </div>
                        <div class="col-6 mb-3">
                            <h4 class="text-info">{{ $enrollmentStats['completed'] ?? 0 }}</h4>
                            <small class="text-muted">Completed</small>
                        </div>
                    </div>
                    
                    @if($enrollmentStats['available_spots'] ?? 0 > 0)
                        <div class="alert alert-success text-center mb-0">
                            <strong>{{ $enrollmentStats['available_spots'] }} spots available</strong>
                        </div>
                    @else
                        <div class="alert alert-danger text-center mb-0">
                            <strong>Training is full</strong>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Training Details Card -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>
                        Training Details
                    </h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td><i class="fas fa-calendar text-primary me-2"></i><strong>Duration:</strong></td>
                            <td>{{ $training->duration_hours }} hours</td>
                        </tr>
                        <tr>
                            <td><i class="fas fa-map-marker-alt text-danger me-2"></i><strong>Location:</strong></td>
                            <td>{{ $training->location ?? 'TBD' }}</td>
                        </tr>
                        @if($training->cost)
                            <tr>
                                <td><i class="fas fa-dollar-sign text-success me-2"></i><strong>Cost:</strong></td>
                                <td>{{ $training->currency ?? 'SAR' }} {{ number_format($training->cost, 2) }}</td>
                            </tr>
                        @endif
                        @if($training->certification_available)
                            <tr>
                                <td><i class="fas fa-certificate text-warning me-2"></i><strong>Certificate:</strong></td>
                                <td><span class="badge bg-success">Available</span></td>
                            </tr>
                        @endif
                        @if($training->ce_credits)
                            <tr>
                                <td><i class="fas fa-award text-info me-2"></i><strong>CE Credits:</strong></td>
                                <td>{{ $training->ce_credits }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>

            <!-- Enrollment Actions Card -->
            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-user-plus me-2"></i>
                            Enrollment
                        </h6>
                    </div>
                    <div class="card-body">
                        @php
                            $userEnrollment = $training->enrollments->where('employee_id', auth()->user()->hrEmployee->id)->first();
                        @endphp
                        
                        @if($userEnrollment)
                            <div class="alert alert-info">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>You are enrolled!</strong>
                                <p class="mb-0">Status: <span class="badge bg-primary">{{ ucfirst($userEnrollment->status) }}</span></p>
                            </div>
                            @if($userEnrollment->status === 'not_started')
                                <button class="btn btn-primary w-100" onclick="startTraining()">
                                    <i class="fas fa-play me-2"></i>
                                    Start Training
                                </button>
                            @endif
                        @else
                            @if($enrollmentStats['available_spots'] > 0)
                                <button class="btn btn-success w-100" onclick="enrollInTraining()">
                                    <i class="fas fa-user-plus me-2"></i>
                                    Enroll in Training
                                </button>
                            @else
                                <div class="alert alert-warning mb-0">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    Training is full
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            @endif

            <!-- Internal Notes (HR Team Only) -->
            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team' && $training->notes)
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-sticky-note me-2"></i>
                            Internal Notes
                        </h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0">{{ $training->notes }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Enrolled Participants (HR Team and Managers Only) -->
    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-users me-2"></i>
                            Enrolled Participants ({{ $enrollmentStats['total_enrolled'] ?? 0 }})
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($training->enrollments && $training->enrollments->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Department</th>
                                            <th>Enrollment Date</th>
                                            <th>Status</th>
                                            <th>Progress</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($training->enrollments as $enrollment)
                                            <tr>
                                                <td>
                                                    @if($enrollment->employee)
                                                        {{ $enrollment->employee->first_name }} {{ $enrollment->employee->last_name }}
                                                    @else
                                                        N/A
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($enrollment->employee && $enrollment->employee->department)
                                                        <span class="badge bg-info">{{ $enrollment->employee->department->name }}</span>
                                                    @else
                                                        N/A
                                                    @endif
                                                </td>
                                                <td>{{ $enrollment->created_at ? $enrollment->created_at->format('M d, Y') : 'N/A' }}</td>
                                                <td>
                                                    @switch($enrollment->status)
                                                        @case('not_started')
                                                            <span class="badge bg-secondary">Not Started</span>
                                                            @break
                                                        @case('in_progress')
                                                            <span class="badge bg-primary">In Progress</span>
                                                            @break
                                                        @case('completed')
                                                            <span class="badge bg-success">Completed</span>
                                                            @break
                                                        @default
                                                            <span class="badge bg-secondary">{{ ucfirst($enrollment->status) }}</span>
                                                    @endswitch
                                                </td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar" role="progressbar" 
                                                             style="width: {{ $enrollment->progress ?? 0 }}%"
                                                             aria-valuenow="{{ $enrollment->progress ?? 0 }}" 
                                                             aria-valuemin="0" aria-valuemax="100">
                                                            {{ $enrollment->progress ?? 0 }}%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <a href="{{ route('hr.employees.show', $enrollment->employee_id) }}" class="btn btn-sm btn-info" title="View Employee">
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
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Enrollments Yet</h5>
                                <p class="text-muted">No employees have enrolled in this training program yet.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function enrollInTraining() {
    Swal.fire({
        title: 'Enroll in Training?',
        text: 'Do you want to enroll in this training program?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, enroll me!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            // Submit enrollment
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("hr.trainings.enroll", $training) }}';
            
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrfToken;
            form.appendChild(csrfInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function startTraining() {
    Swal.fire({
        title: 'Start Training?',
        text: 'Are you ready to start this training program?',
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#007bff',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, start now!',
        cancelButtonText: 'Not yet'
    }).then((result) => {
        if (result.isConfirmed) {
            // Implementation for starting training
            Swal.fire('Started!', 'Training has been started.', 'success');
        }
    });
}
</script>
@endpush

<style>
.table-borderless td {
    padding: 0.5rem 0.75rem;
}

.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.badge {
    font-size: 0.875rem;
    padding: 0.375rem 0.75rem;
}

.progress {
    background-color: #e9ecef;
}

.progress-bar {
    background-color: #007bff;
    font-weight: 600;
    font-size: 0.75rem;
}
</style>
