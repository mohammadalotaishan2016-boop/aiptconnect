@extends('hr::layouts.app')

@section('title', 'Training Reports')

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
                        <li class="breadcrumb-item active">Training Reports</li>
                    </ol>
                </div>
                <h4 class="page-title">
                    <i class="fas fa-graduation-cap me-2"></i>
                    Training Reports
                    @if($employee->hr_role === 'manager')
                        <small class="text-muted">- {{ $employee->department->name ?? 'Your Department' }}</small>
                    @endif
                </h4>
                @if($employee->hr_role === 'manager')
                    <p class="text-muted mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Showing training data for your department only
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
                    <form method="GET" action="{{ route('hr.reports.training') }}" class="row g-3">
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
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="stats-label">Total Trainings</h6>
                            <h3 class="stats-number">{{ number_format($report['total_trainings']) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-graduation-cap fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="stats-label">Total Enrollments</h6>
                            <h3 class="stats-number">{{ number_format($report['total_enrollments']) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-users fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="stats-label">Completion Rate</h6>
                            <h3 class="stats-number">{{ number_format($report['completion_rate'], 1) }}%</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-chart-pie fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="stats-label">Active Trainings</h6>
                            <h3 class="stats-number">{{ number_format($report['by_status']['active']['count'] ?? 0) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-play-circle fa-2x opacity-75"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Training by Type -->
    <div class="row">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-bar me-2"></i>
                        Training by Type
                    </h5>
                </div>
                <div class="card-body">
                    @if(isset($report['by_type']) && count($report['by_type']) > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Training Type</th>
                                        <th>Count</th>
                                        <th>Enrollments</th>
                                        <th>Avg. Enrollments</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['by_type'] as $type => $data)
                                        <tr>
                                            <td>
                                                <span class="badge bg-primary">{{ $type }}</span>
                                            </td>
                                            <td>{{ $data['count'] }}</td>
                                            <td>{{ $data['enrollments'] }}</td>
                                            <td>{{ $data['count'] > 0 ? round($data['enrollments'] / $data['count'], 1) : 0 }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-chart-bar fa-3x mb-3"></i>
                            <p>No training type data available for the selected period.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Training by Department -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-building me-2"></i>
                        Training by Department
                    </h5>
                </div>
                <div class="card-body">
                    @if(isset($report['by_department']) && count($report['by_department']) > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Trainings</th>
                                        <th>Enrollments</th>
                                        <th>Avg. Enrollments</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['by_department'] as $deptName => $data)
                                        <tr>
                                            <td>
                                                <span class="badge bg-info">{{ $deptName }}</span>
                                            </td>
                                            <td>{{ $data['count'] }}</td>
                                            <td>{{ $data['enrollments'] }}</td>
                                            <td>{{ $data['count'] > 0 ? round($data['enrollments'] / $data['count'], 1) : 0 }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-building fa-3x mb-3"></i>
                            <p>No department data available for the selected period.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Training by Status -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>
                        Training by Status
                    </h5>
                </div>
                <div class="card-body">
                    @if(isset($report['by_status']) && count($report['by_status']) > 0)
                        <div class="row">
                            @foreach($report['by_status'] as $status => $data)
                                <div class="col-md-3 mb-3">
                                    <div class="card border-0 shadow-sm">
                                        <div class="card-body text-center">
                                            <div class="mb-2">
                                                @switch($status)
                                                    @case('active')
                                                        <i class="fas fa-play-circle fa-2x text-success"></i>
                                                        @break
                                                    @case('completed')
                                                        <i class="fas fa-check-circle fa-2x text-primary"></i>
                                                        @break
                                                    @case('cancelled')
                                                        <i class="fas fa-times-circle fa-2x text-danger"></i>
                                                        @break
                                                    @case('scheduled')
                                                        <i class="fas fa-calendar-alt fa-2x text-warning"></i>
                                                        @break
                                                    @default
                                                        <i class="fas fa-question-circle fa-2x text-secondary"></i>
                                                @endswitch
                                            </div>
                                            <h6 class="card-title text-capitalize">{{ $status }}</h6>
                                            <h4 class="text-primary mb-1">{{ $data['count'] }}</h4>
                                            <small class="text-muted">{{ $data['percentage'] }}% of total</small>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-chart-pie fa-3x mb-3"></i>
                            <p>No status data available for the selected period.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Export Section -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-download me-2"></i>
                        Export Options
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <a href="{{ route('hr.reports.training') }}?{{ http_build_query(array_merge(request()->all(), ['export' => 'pdf'])) }}" 
                               class="btn btn-danger btn-lg w-100">
                                <i class="fas fa-file-pdf me-2"></i>
                                Export PDF
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('hr.reports.training') }}?{{ http_build_query(array_merge(request()->all(), ['export' => 'excel'])) }}" 
                               class="btn btn-success btn-lg w-100">
                                <i class="fas fa-file-excel me-2"></i>
                                Export Excel
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('hr.reports.training') }}?{{ http_build_query(array_merge(request()->all(), ['export' => 'csv'])) }}" 
                               class="btn btn-info btn-lg w-100">
                                <i class="fas fa-file-csv me-2"></i>
                                Export CSV
                            </a>
                        </div>
                        <div class="col-md-3">
                            <button onclick="window.print()" class="btn btn-secondary btn-lg w-100">
                                <i class="fas fa-print me-2"></i>
                                Print Report
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Print Styles -->
<style media="print">
    .sidebar, .navbar, .card-header, .btn, .page-title-box {
        display: none !important;
    }
    .container-fluid {
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
    .stats-card {
        background: #f8f9fa !important;
        color: #000 !important;
    }
</style>
@endsection

@push('scripts')
<script>
    // Add any JavaScript functionality here
    $(document).ready(function() {
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });

        // Add any additional functionality
        console.log('Training Reports page loaded');
    });
</script>
@endpush
