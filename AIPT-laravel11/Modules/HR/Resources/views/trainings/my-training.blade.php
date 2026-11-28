@extends('hr::layouts.app')

@section('title', 'My Training')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-graduation-cap"></i>
                        My Training - {{ $employee->first_name }} {{ $employee->last_name }}
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Training Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-2">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center">
                                    <h4>{{ $stats['total_enrollments'] }}</h4>
                                    <small>Total Enrollments</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center">
                                    <h4>{{ $stats['completed_trainings'] }}</h4>
                                    <small>Completed</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-info text-white">
                                <div class="card-body text-center">
                                    <h4>{{ $stats['in_progress_trainings'] }}</h4>
                                    <small>In Progress</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-warning text-white">
                                <div class="card-body text-center">
                                    <h4>{{ $stats['pending_trainings'] }}</h4>
                                    <small>Pending</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-secondary text-white">
                                <div class="card-body text-center">
                                    <h4>{{ $stats['total_hours_completed'] }}</h4>
                                    <small>Hours Completed</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-dark text-white">
                                <div class="card-body text-center">
                                    <h4>{{ $stats['certifications_earned'] }}</h4>
                                    <small>Certifications</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Trainings -->
                    @if($upcomingTrainings->count() > 0)
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-calendar-alt"></i>
                                            Upcoming Trainings
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Training Title</th>
                                                        <th>Department</th>
                                                        <th>Instructor</th>
                                                        <th>Start Date</th>
                                                        <th>Duration</th>
                                                        <th>Status</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($upcomingTrainings as $enrollment)
                                                        <tr>
                                                            <td>
                                                                <strong>{{ $enrollment->training->title }}</strong>
                                                                <br>
                                                                <small class="text-muted">{{ $enrollment->training->category }}</small>
                                                            </td>
                                                            <td>{{ $enrollment->training->department->name ?? 'N/A' }}</td>
                                                            <td>
                                                                @if($enrollment->training->instructor)
                                                                    {{ $enrollment->training->instructor->first_name }} {{ $enrollment->training->instructor->last_name }}
                                                                @else
                                                                    <span class="text-muted">TBD</span>
                                                                @endif
                                                            </td>
                                                            <td>{{ $enrollment->training->start_date->format('M d, Y') }}</td>
                                                            <td>{{ $enrollment->training->duration_hours }} hours</td>
                                                            <td>
                                                                <span class="badge badge-warning">Enrolled</span>
                                                            </td>
                                                            <td>
                                                                <a href="{{ route('hr.trainings.show', $enrollment->training) }}" class="btn btn-sm btn-info">
                                                                    <i class="fas fa-eye"></i>
                                                                    View
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Recent Completed Trainings -->
                    @if($recentCompleted->count() > 0)
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-check-circle"></i>
                                            Recently Completed Trainings
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Training Title</th>
                                                        <th>Department</th>
                                                        <th>Completion Date</th>
                                                        <th>Score</th>
                                                        <th>Certified</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($recentCompleted as $enrollment)
                                                        <tr>
                                                            <td>
                                                                <strong>{{ $enrollment->training->title }}</strong>
                                                                <br>
                                                                <small class="text-muted">{{ $enrollment->training->category }}</small>
                                                            </td>
                                                            <td>{{ $enrollment->training->department->name ?? 'N/A' }}</td>
                                                            <td>{{ $enrollment->completion_date ? $enrollment->completion_date->format('M d, Y') : 'N/A' }}</td>
                                                            <td>
                                                                @if($enrollment->score)
                                                                    <span class="badge badge-{{ $enrollment->score >= 80 ? 'success' : ($enrollment->score >= 70 ? 'warning' : 'danger') }}">
                                                                        {{ $enrollment->score }}%
                                                                    </span>
                                                                @else
                                                                    <span class="text-muted">N/A</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($enrollment->is_certified)
                                                                    <span class="badge badge-success">
                                                                        <i class="fas fa-certificate"></i>
                                                                        Certified
                                                                    </span>
                                                                @else
                                                                    <span class="text-muted">No</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <a href="{{ route('hr.trainings.show', $enrollment->training) }}" class="btn btn-sm btn-info">
                                                                    <i class="fas fa-eye"></i>
                                                                    View
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Progress by Category -->
                    @if($progressByCategory->count() > 0)
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-chart-pie"></i>
                                            Progress by Category
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            @foreach($progressByCategory as $category => $progress)
                                                <div class="col-md-4 mb-3">
                                                    <div class="card">
                                                        <div class="card-body text-center">
                                                            <h6 class="card-title">{{ ucfirst(str_replace('_', ' ', $category)) }}</h6>
                                                            <div class="progress mb-2">
                                                                <div class="progress-bar bg-{{ $progress['percentage'] >= 80 ? 'success' : ($progress['percentage'] >= 60 ? 'warning' : 'danger') }}" 
                                                                     role="progressbar" 
                                                                     style="width: {{ $progress['percentage'] }}%"
                                                                     aria-valuenow="{{ $progress['percentage'] }}" 
                                                                     aria-valuemin="0" 
                                                                     aria-valuemax="100">
                                                                    {{ $progress['percentage'] }}%
                                                                </div>
                                                            </div>
                                                            <small class="text-muted">
                                                                {{ $progress['completed'] }} of {{ $progress['total'] }} completed
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- All Training Enrollments -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-list"></i>
                                        All Training Enrollments
                                    </h6>
                                </div>
                                <div class="card-body">
                                    @if($enrollments->count() > 0)
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Training Title</th>
                                                        <th>Category</th>
                                                        <th>Department</th>
                                                        <th>Enrollment Date</th>
                                                        <th>Status</th>
                                                        <th>Score</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($enrollments as $enrollment)
                                                        <tr>
                                                            <td>
                                                                <strong>{{ $enrollment->training->title }}</strong>
                                                            </td>
                                                            <td>
                                                                <span class="badge badge-info">
                                                                    {{ ucfirst(str_replace('_', ' ', $enrollment->training->category)) }}
                                                                </span>
                                                            </td>
                                                            <td>{{ $enrollment->training->department->name ?? 'N/A' }}</td>
                                                            <td>{{ $enrollment->enrollment_date->format('M d, Y') }}</td>
                                                            <td>
                                                                <span class="badge badge-{{ $enrollment->status === 'completed' ? 'success' : ($enrollment->status === 'in_progress' ? 'info' : 'warning') }}">
                                                                    {{ ucfirst(str_replace('_', ' ', $enrollment->status)) }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                @if($enrollment->score)
                                                                    <span class="badge badge-{{ $enrollment->score >= 80 ? 'success' : ($enrollment->score >= 70 ? 'warning' : 'danger') }}">
                                                                        {{ $enrollment->score }}%
                                                                    </span>
                                                                @else
                                                                    <span class="text-muted">N/A</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <div class="btn-group" role="group">
                                                                    <a href="{{ route('hr.trainings.show', $enrollment->training) }}" class="btn btn-sm btn-info">
                                                                        <i class="fas fa-eye"></i>
                                                                        View
                                                                    </a>
                                                                    @if($enrollment->status === 'enrolled')
                                                                        <button type="button" class="btn btn-sm btn-warning" onclick="startTraining({{ $enrollment->id }})">
                                                                            <i class="fas fa-play"></i>
                                                                            Start
                                                                        </button>
                                                                    @endif
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <div class="d-flex justify-content-center mt-3">
                                            {{ $enrollments->links() }}
                                        </div>
                                    @else
                                        <div class="text-center py-4">
                                            <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                                            <h5 class="text-muted">No Training Enrollments Found</h5>
                                            <p class="text-muted">You haven't enrolled in any training programs yet.</p>
                                            <a href="{{ route('hr.trainings.index') }}" class="btn btn-primary">
                                                <i class="fas fa-search"></i>
                                                Browse Available Trainings
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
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
    console.log('My training page loaded successfully');
});

function startTraining(enrollmentId) {
    if (confirm('Are you sure you want to start this training?')) {
        // Implement start training functionality
        console.log('Starting training:', enrollmentId);
        // You can add AJAX call here to start the training
    }
}
</script>
@endpush
































