@extends('hr::layouts.app')

@section('title', 'Performance Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-chart-line text-primary me-2"></i>
                        Performance Management
                    </h1>
                                                    <p class="text-muted mb-0">
                                    @if(auth()->user()->hrEmployee)
                                        @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                            Monitor and manage all employee performance reviews and evaluations
                                        @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                            Monitor and manage your team's performance reviews and evaluations
                                        @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                            View your performance reviews and evaluations
                                        @endif
                                    @else
                                        Monitor and manage employee performance reviews and evaluations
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
                        <a href="{{ route('hr.performances.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            New Performance Review
                        </a>
                    @endif
                    
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                        <a href="{{ route('hr.employee.performance') }}" class="btn btn-info">
                            <i class="fas fa-user me-2"></i>
                            My Performance
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Overview Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Reviews
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['total_reviews'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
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
                                Outstanding
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['outstanding'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-star fa-2x text-gray-300"></i>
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
                                Needs Improvement
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['needs_improvement'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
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
                                Pending Reviews
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['pending_reviews'] ?? 0 }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Trends Chart -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-chart-area me-2"></i>
                        Performance Trends
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Rating Distribution</h6>
                            <div class="performance-chart-container">
                                <canvas id="ratingChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Department Performance</h6>
                            <div class="performance-chart-container">
                                <canvas id="departmentChart" width="400" height="200"></canvas>
                            </div>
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
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.performances.index') }}" class="row g-3">
                        <div class="col-md-3">
                            <label for="review_period" class="form-label">Review Period</label>
                            <select class="form-control" id="review_period" name="review_period">
                                <option value="">All Periods</option>
                                @foreach($reviewPeriods as $period)
                                    <option value="{{ $period }}" {{ request('review_period') == $period ? 'selected' : '' }}>
                                        {{ $period }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="employee_id" class="form-label">Employee</label>
                            <select class="form-control" id="employee_id" name="employee_id">
                                <option value="">All Employees</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" {{ request('employee_id') == $employee->id ? 'selected' : '' }}>
                                        {{ $employee->first_name }} {{ $employee->last_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="rating" class="form-label">Rating</label>
                            <select class="form-control" id="rating" name="rating">
                                <option value="">All Ratings</option>
                                <option value="5" {{ request('rating') == '5' ? 'selected' : '' }}>5 - Outstanding</option>
                                <option value="4" {{ request('rating') == '4' ? 'selected' : '' }}>4 - Exceeds Expectations</option>
                                <option value="3" {{ request('rating') == '3' ? 'selected' : '' }}>3 - Meets Expectations</option>
                                <option value="2" {{ request('rating') == '2' ? 'selected' : '' }}>2 - Needs Improvement</option>
                                <option value="1" {{ request('rating') == '1' ? 'selected' : '' }}>1 - Unsatisfactory</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-2"></i>Filter
                                </button>
                                <a href="{{ route('hr.performances.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-list me-2"></i>
                        Performance Reviews
                    </h4>
                </div>
                <div class="card-body">
                    @if($performances->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Review Period</th>
                                        <th>Review Date</th>
                                        <th>Overall Rating</th>
                                        <th>Performance Level</th>
                                        <th>Status</th>
                                        <th>Reviewer</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($performances as $performance)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-2">
                                                    <div class="avatar-title bg-primary rounded-circle">
                                                        {{ substr($performance->employee->first_name ?? 'N', 0, 1) }}{{ substr($performance->employee->last_name ?? 'A', 0, 1) }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $performance->employee->first_name ?? 'N/A' }} {{ $performance->employee->last_name ?? 'N/A' }}</h6>
                                                    <small class="text-muted">{{ $performance->employee->position->title ?? 'N/A' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">{{ $performance->review_period ?? 'N/A' }}</span>
                                        </td>
                                        <td>
                                            <div class="text-muted">{{ $performance->review_date ? $performance->review_date->format('M d, Y') : 'N/A' }}</div>
                                            <div class="text-muted small">{{ $performance->review_date ? $performance->review_date->format('D') : 'N/A' }}</div>
                                        </td>
                                        <td>
                                            @if($performance->overall_rating && is_numeric($performance->overall_rating))
                                                <div class="d-flex align-items-center">
                                                    <div class="rating-stars me-2">
                                                        @for($i = 1; $i <= 5; $i++)
                                                            @if($i <= (float)$performance->overall_rating)
                                                                <i class="fas fa-star text-warning"></i>
                                                            @else
                                                                <i class="far fa-star text-muted"></i>
                                                            @endif
                                                        @endfor
                                                    </div>
                                                    <span class="badge bg-primary">{{ number_format((float)$performance->overall_rating, 1) }}</span>
                                                </div>
                                            @else
                                                <span class="text-muted">Not rated</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($performance->overall_rating && is_numeric($performance->overall_rating))
                                                @if((float)$performance->overall_rating >= 4.5)
                                                    <span class="badge bg-success">Outstanding</span>
                                                @elseif((float)$performance->overall_rating >= 4.0)
                                                    <span class="badge bg-info">Exceeds Expectations</span>
                                                @elseif((float)$performance->overall_rating >= 3.0)
                                                    <span class="badge bg-primary">Meets Expectations</span>
                                                @elseif((float)$performance->overall_rating >= 2.0)
                                                    <span class="badge bg-warning">Needs Improvement</span>
                                                @else
                                                    <span class="badge bg-danger">Unsatisfactory</span>
                                                @endif
                                            @else
                                                <span class="text-muted">Not set</span>
                                            @endif
                                        </td>
                                        <td>
                                            @switch($performance->status)
                                                @case('completed')
                                                    <span class="badge bg-success">Completed</span>
                                                    @break
                                                @case('pending')
                                                    <span class="badge bg-warning">Pending</span>
                                                    @break
                                                @case('in_progress')
                                                    <span class="badge bg-info">In Progress</span>
                                                    @break
                                                @default
                                                    <span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $performance->status ?? 'unknown')) }}</span>
                                            @endswitch
                                        </td>
                                        <td>
                                            @if($performance->reviewer)
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-2">
                                                        <div class="avatar-title bg-secondary rounded-circle">
                                                            {{ substr($performance->reviewer->first_name ?? 'N', 0, 1) }}{{ substr($performance->reviewer->last_name ?? 'A', 0, 1) }}
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0">{{ $performance->reviewer->first_name ?? 'N/A' }} {{ $performance->reviewer->last_name ?? 'N/A' }}</h6>
                                                        <small class="text-muted">Reviewer</small>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-muted">Not assigned</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('hr.performances.show', $performance->id) }}" 
                                                   class="btn btn-sm btn-outline-primary" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('hr.performances.edit', $performance->id) }}" 
                                                   class="btn btn-sm btn-outline-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $performances->appends(request()->query())->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-chart-line fa-4x text-muted mb-4"></i>
                            <h4>No Performance Reviews Found</h4>
                            <p class="text-muted mb-4">Get started by creating your first performance review or check your filters.</p>
                            <a href="{{ route('hr.performances.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>
                                Create First Review
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Performance Charts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Rating Distribution Chart
    const ratingCtx = document.getElementById('ratingChart').getContext('2d');
    const ratingChart = new Chart(ratingCtx, {
        type: 'doughnut',
        data: {
            labels: ['5 - Outstanding', '4 - Exceeds', '3 - Meets', '2 - Needs Improvement', '1 - Unsatisfactory'],
            datasets: [{
                data: [{{ $stats['rating_5'] ?? 0 }}, {{ $stats['rating_4'] ?? 0 }}, {{ $stats['rating_3'] ?? 0 }}, {{ $stats['rating_2'] ?? 0 }}, {{ $stats['rating_1'] ?? 0 }}],
                backgroundColor: [
                    '#28a745', // Success
                    '#17a2b8', // Info
                    '#007bff', // Primary
                    '#ffc107', // Warning
                    '#dc3545'  // Danger
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                }
            }
        }
    });

    // Department Performance Chart
    const deptCtx = document.getElementById('departmentChart').getContext('2d');
    const deptChart = new Chart(deptCtx, {
        type: 'bar',
        data: {
            labels: @json($stats['department_labels'] ?? []),
            datasets: [{
                label: 'Average Rating',
                data: @json($stats['department_ratings'] ?? []),
                backgroundColor: 'rgba(54, 162, 235, 0.8)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 5,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
});
</script>

<style>
.avatar-sm {
    width: 32px;
    height: 32px;
}

.avatar-title {
    display: flex;
    align-items: center;
    justify-content-center;
    font-size: 12px;
    font-weight: 600;
    color: white;
}

.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}

.border-left-success {
    border-left: 0.25rem solid #1cc88a !important;
}

.border-left-warning {
    border-left: 0.25rem solid #f6c23e !important;
}

.border-left-info {
    border-left: 0.25rem solid #36b9cc !important;
}

.rating-stars {
    font-size: 12px;
}

.performance-chart-container {
    height: 200px;
    position: relative;
}

.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.btn {
    font-weight: 500;
}

.badge {
    font-size: 0.75rem;
}
</style>
@endsection
