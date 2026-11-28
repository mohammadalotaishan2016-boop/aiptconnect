@extends('hr::layouts.app')

@section('title', 'Performance Reports')

@section('content')
<div class="container-fluid">
    <!-- Debug Information (Remove in production) -->
    @if(config('app.debug'))
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h6 class="card-title mb-0">Debug Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Report Structure:</h6>
                                <pre>{{ print_r($report, true) }}</pre>
                            </div>
                            <div class="col-md-6">
                                <h6>By Status Structure:</h6>
                                <pre>{{ print_r($report['by_status'] ?? 'No by_status data', true) }}</pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.reports.index') }}">Reports</a></li>
                        <li class="breadcrumb-item active">Performance Reports</li>
                    </ol>
                </div>
                <h4 class="page-title">
                    <i class="fas fa-chart-line me-2"></i>
                    Performance Reports
                    @if($employee->hr_role === 'manager')
                        <small class="text-muted">- {{ $employee->department->name ?? 'Your Department' }}</small>
                    @endif
                </h4>
                @if($employee->hr_role === 'manager')
                    <p class="text-muted mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Showing performance data for your department only
                    </p>
                @endif
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-filter me-2"></i>
                        Filters
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.reports.performance') }}" class="row g-3">
                        <div class="col-md-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="{{ $startDate }}">
                        </div>
                        <div class="col-md-3">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="{{ $endDate }}">
                        </div>
                        <div class="col-md-3">
                            <label for="department_id" class="form-label">Department</label>
                            @if($employee->hr_role === 'manager')
                                <input type="text" class="form-control" value="{{ $employee->department->name ?? 'Your Department' }}" readonly>
                                <input type="hidden" name="department_id" value="{{ $employee->department_id }}">
                            @else
                                <select class="form-select" id="department_id" name="department_id">
                                    <option value="">All Departments</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" {{ $departmentId == $department->id ? 'selected' : '' }}>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter me-1"></i> Apply Filters
                                </button>
                            </div>
                        </div>
                        <div class="col-12">
                            <a href="{{ route('hr.reports.performance') }}" class="btn btn-secondary">
                                <i class="fas fa-undo me-1"></i> Reset
                            </a>
                            <a href="{{ route('hr.reports.export', 'performance') }}" class="btn btn-success">
                                <i class="fas fa-download me-1"></i> Export Report
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Role-based Information Banner -->
    @if($employee->hr_role === 'manager')
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-info">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-info-circle fa-2x me-3"></i>
                        <div>
                            <h6 class="alert-heading mb-1">Manager View - Department Restricted</h6>
                            <p class="mb-0">
                                You are viewing performance reports for <strong>{{ $employee->department->name ?? 'your department' }}</strong> only. 
                                As a manager, you can only access performance data for employees within your department.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-success">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-shield-alt fa-2x me-3"></i>
                        <div>
                            <h6 class="alert-heading mb-1">HR Team View - Full Access</h6>
                            <p class="mb-0">
                                You have access to performance reports across all departments. Use the department filter above to focus on specific departments or view organization-wide performance data.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Summary Statistics -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $report['total_reviews'] }}</h3>
                            <p class="stats-label mb-0">
                                Total Reviews
                                @if($employee->hr_role === 'manager')
                                    <small class="d-block text-muted">(Your Department)</small>
                                @endif
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clipboard-list fa-2x text-primary"></i>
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
                            <h3 class="stats-number text-success">{{ $report['average_rating'] }}</h3>
                            <p class="stats-label mb-0">
                                Average Rating
                                @if($employee->hr_role === 'manager')
                                    <small class="d-block text-muted">(Your Department)</small>
                                @endif
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-star fa-2x text-success"></i>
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
                            <h3 class="stats-number text-info">
                                @if(isset($report['by_status']['completed']))
                                    {{ $report['by_status']['completed']['count'] ?? 0 }}
                                @else
                                    0
                                @endif
                            </h3>
                            <p class="stats-label mb-0">
                                Completed Reviews
                                @if($employee->hr_role === 'manager')
                                    <small class="d-block text-muted">(Your Department)</small>
                                @endif
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle fa-2x text-info"></i>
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
                            <h3 class="stats-number text-warning">
                                @if(isset($report['by_status']['pending']))
                                    {{ $report['by_status']['pending']['count'] ?? 0 }}
                                @else
                                    0
                                @endif
                            </h3>
                            <p class="stats-label mb-0">
                                Pending Reviews
                                @if($employee->hr_role === 'manager')
                                    <small class="d-block text-muted">(Your Department)</small>
                                @endif
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clock fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
        <!-- Rating Distribution -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>
                        Rating Distribution
                        @if($employee->hr_role === 'manager')
                            <small class="text-muted">({{ $employee->department->name ?? 'Your Department' }})</small>
                        @endif
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="ratingDistributionChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Department Performance -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-bar me-2"></i>
                        @if($employee->hr_role === 'manager')
                            Department Performance ({{ $employee->department->name ?? 'Your Department' }})
                        @else
                            Department Performance
                        @endif
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="departmentPerformanceChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Rating Trends -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-line me-2"></i>
                        Rating Trends Over Time
                        @if($employee->hr_role === 'manager')
                            <small class="text-muted">({{ $employee->department->name ?? 'Your Department' }})</small>
                        @endif
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="ratingTrendsChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Data Tables -->
    <div class="row">
        <!-- By Rating -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-star me-2"></i>
                        Performance by Rating
                        @if($employee->hr_role === 'manager')
                            <small class="text-muted">({{ $employee->department->name ?? 'Your Department' }})</small>
                        @endif
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Rating</th>
                                    <th>Count</th>
                                    <th>Percentage</th>
                                    <th>Progress Bar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(isset($report['by_rating']) && count($report['by_rating']) > 0)
                                    @foreach($report['by_rating'] as $rating => $data)
                                        <tr>
                                            <td>
                                                <span class="badge bg-{{ $rating === 'excellent' ? 'success' : ($rating === 'very_good' ? 'info' : ($rating === 'good' ? 'primary' : ($rating === 'satisfactory' ? 'warning' : 'danger'))) }}">
                                                    {{ ucfirst(str_replace('_', ' ', $rating)) }}
                                                </span>
                                            </td>
                                            <td>{{ $data['count'] ?? 0 }}</td>
                                            <td>{{ $data['percentage'] ?? 0 }}%</td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-{{ $rating === 'excellent' ? 'success' : ($rating === 'very_good' ? 'info' : ($rating === 'good' ? 'primary' : ($rating === 'satisfactory' ? 'warning' : 'danger'))) }}" 
                                                         style="width: {{ $data['percentage'] ?? 0 }}%">
                                                        {{ $data['percentage'] ?? 0 }}%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">
                                            <i class="fas fa-info-circle me-2"></i>
                                            No rating data available for the selected period.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- By Department -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-building me-2"></i>
                        @if($employee->hr_role === 'manager')
                            Performance by Department ({{ $employee->department->name ?? 'Your Department' }})
                        @else
                            Performance by Department
                        @endif
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Department</th>
                                    <th>Reviews</th>
                                    <th>Average Rating</th>
                                    <th>Rating Bar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(isset($report['by_department']) && count($report['by_department']) > 0)
                                    @foreach($report['by_department'] as $deptName => $data)
                                        @php
                                            $ratingColor = $data['average_rating'] >= 4.5 ? 'success' : 
                                                         ($data['average_rating'] >= 4.0 ? 'info' : 
                                                         ($data['average_rating'] >= 3.5 ? 'primary' : 
                                                         ($data['average_rating'] >= 3.0 ? 'warning' : 'danger')));
                                        @endphp
                                        <tr>
                                            <td>{{ $deptName ?? 'No Department' }}</td>
                                            <td>{{ $data['count'] ?? 0 }}</td>
                                            <td>
                                                <span class="badge bg-{{ $ratingColor }}">
                                                    {{ $data['average_rating'] ?? 0 }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-{{ $ratingColor }}" 
                                                         style="width: {{ (($data['average_rating'] ?? 0) / 5) * 100 }}%">
                                                        {{ $data['average_rating'] ?? 0 }}/5
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">
                                            <i class="fas fa-info-circle me-2"></i>
                                            No department data available for the selected period.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Distribution -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-tasks me-2"></i>
                        Review Status Distribution
                        @if($employee->hr_role === 'manager')
                            <small class="text-muted">({{ $employee->department->name ?? 'Your Department' }})</small>
                        @endif
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @if(isset($report['by_status']) && count($report['by_status']) > 0)
                            @foreach($report['by_status'] as $status => $data)
                                <div class="col-md-3 mb-3">
                                    <div class="status-card text-center p-3 border rounded">
                                        <h4 class="text-{{ $status === 'completed' ? 'success' : ($status === 'pending' ? 'warning' : 'secondary') }}">
                                            {{ $data['count'] ?? 0 }}
                                        </h4>
                                        <p class="mb-1 text-muted">{{ ucfirst($status) }}</p>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-{{ $status === 'completed' ? 'success' : ($status === 'pending' ? 'warning' : 'secondary') }}" 
                                                 style="width: {{ $data['percentage'] ?? 0 }}%"></div>
                                        </div>
                                        <small class="text-muted">{{ $data['percentage'] ?? 0 }}%</small>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No status data available for the selected period.
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stats-card {
    border: none;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s;
}

.stats-card:hover {
    transform: translateY(-2px);
}

.stats-number {
    font-size: 2rem;
    font-weight: bold;
    margin: 0;
}

.stats-label {
    color: #6c757d;
    font-size: 0.9rem;
}

.status-card {
    background: #f8f9fa;
    transition: transform 0.2s;
}

.status-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.progress {
    border-radius: 10px;
}

.progress-bar {
    border-radius: 10px;
}
</style>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Rating Distribution Chart
    const ratingCtx = document.getElementById('ratingDistributionChart').getContext('2d');
    const ratingData = @json($report['by_rating'] ?? []);
    
    if (Object.keys(ratingData).length > 0) {
        new Chart(ratingCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(ratingData).map(rating => rating.replace('_', ' ').toUpperCase()),
                datasets: [{
                    data: Object.values(ratingData).map(item => item.count),
                    backgroundColor: [
                        '#28a745', // excellent - green
                        '#17a2b8', // very_good - blue
                        '#007bff', // good - primary
                        '#ffc107', // satisfactory - warning
                        '#dc3545'  // needs_improvement - danger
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
                        position: 'bottom'
                    }
                }
            }
        });
    }

    // Department Performance Chart
    const deptCtx = document.getElementById('departmentPerformanceChart').getContext('2d');
    const deptData = @json($report['by_department'] ?? []);
    
    if (Object.keys(deptData).length > 0) {
        new Chart(deptCtx, {
            type: 'bar',
            data: {
                labels: Object.keys(deptData).map(dept => dept || 'No Department'),
                datasets: [{
                    label: 'Average Rating',
                    data: Object.values(deptData).map(item => item.average_rating),
                    backgroundColor: '#007bff',
                    borderColor: '#0056b3',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 5
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }

    // Rating Trends Chart
    const trendsCtx = document.getElementById('ratingTrendsChart').getContext('2d');
    const trendsData = @json($report['rating_trends'] ?? []);
    
    if (trendsData.length > 0) {
        new Chart(trendsCtx, {
            type: 'line',
            data: {
                labels: trendsData.map(item => item.month),
                datasets: [{
                    label: 'Average Rating',
                    data: trendsData.map(item => item.avg_rating),
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 5
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
});
</script>
@endpush
@endsection
