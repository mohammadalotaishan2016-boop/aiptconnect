@extends('hr::layouts.app')

@section('title', 'Employee Reports')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.reports.index') }}">Reports</a></li>
                        <li class="breadcrumb-item active">Employee Reports</li>
                    </ol>
                </div>
                <h4 class="page-title">Employee Reports</h4>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Filters</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.reports.employees') }}" class="row g-3">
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
                            <select class="form-select" id="department_id" name="department_id">
                                <option value="">All Departments</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" {{ $departmentId == $department->id ? 'selected' : '' }}>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="employment_status" class="form-label">Employment Status</label>
                            <select class="form-select" id="employment_status" name="employment_status">
                                <option value="">All Statuses</option>
                                @foreach($employmentStatuses as $status)
                                    <option value="{{ $status }}" {{ $employmentStatus == $status ? 'selected' : '' }}>
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-1"></i> Apply Filters
                            </button>
                            <a href="{{ route('hr.reports.employees') }}" class="btn btn-secondary">
                                <i class="fas fa-undo me-1"></i> Reset
                            </a>
                            <a href="{{ route('hr.reports.export', 'employees') }}" class="btn btn-success">
                                <i class="fas fa-download me-1"></i> Export Report
                            </a>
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
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $report['total_employees'] }}</h3>
                            <p class="stats-label mb-0">Total Employees</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-users fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
        <!-- Department Distribution -->
        <div class="col-xl-6 col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Employees by Department</h5>
                </div>
                <div class="card-body">
                    @if(count($report['by_department']) > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['by_department'] as $deptName => $data)
                                        <tr>
                                            <td>{{ $deptName ?: 'Unassigned' }}</td>
                                            <td>{{ $data['count'] }}</td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar" role="progressbar" 
                                                         style="width: {{ $data['percentage'] }}%;" 
                                                         aria-valuenow="{{ $data['percentage'] }}" 
                                                         aria-valuemin="0" aria-valuemax="100">
                                                        {{ $data['percentage'] }}%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <p class="text-muted">No department data available</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Position Distribution -->
        <div class="col-xl-6 col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Employees by Position</h5>
                </div>
                <div class="card-body">
                    @if(count($report['by_position']) > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Position</th>
                                        <th>Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['by_position'] as $positionTitle => $data)
                                        <tr>
                                            <td>{{ $positionTitle ?: 'Unassigned' }}</td>
                                            <td>{{ $data['count'] }}</td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-success" role="progressbar" 
                                                         style="width: {{ $data['percentage'] }}%;" 
                                                         aria-valuenow="{{ $data['percentage'] }}" 
                                                         aria-valuemin="0" aria-valuemax="100">
                                                        {{ $data['percentage'] }}%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <p class="text-muted">No position data available</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Employment Status and Role Distribution -->
    <div class="row">
        <!-- Employment Status -->
        <div class="col-xl-6 col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Employees by Employment Status</h5>
                </div>
                <div class="card-body">
                    @if(count($report['by_status']) > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Status</th>
                                        <th>Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['by_status'] as $status => $data)
                                        <tr>
                                            <td>
                                                <span class="badge bg-{{ $status == 'active' ? 'success' : ($status == 'inactive' ? 'warning' : 'secondary') }}">
                                                    {{ ucfirst($status) }}
                                                </span>
                                            </td>
                                            <td>{{ $data['count'] }}</td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-{{ $status == 'active' ? 'success' : ($status == 'inactive' ? 'warning' : 'secondary') }}" 
                                                         role="progressbar" 
                                                         style="width: {{ $data['percentage'] }}%;" 
                                                         aria-valuenow="{{ $data['percentage'] }}" 
                                                         aria-valuemin="0" aria-valuemax="100">
                                                        {{ $data['percentage'] }}%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <p class="text-muted">No status data available</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- HR Role Distribution -->
        <div class="col-xl-6 col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Employees by HR Role</h5>
                </div>
                <div class="card-body">
                    @if(count($report['by_role']) > 0)
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Role</th>
                                        <th>Count</th>
                                        <th>Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['by_role'] as $role => $data)
                                        <tr>
                                            <td>
                                                <span class="badge bg-{{ $role == 'hr_team' ? 'primary' : ($role == 'manager' ? 'info' : 'secondary') }}">
                                                    {{ ucfirst(str_replace('_', ' ', $role)) }}
                                                </span>
                                            </td>
                                            <td>{{ $data['count'] }}</td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-{{ $role == 'hr_team' ? 'primary' : ($role == 'manager' ? 'info' : 'secondary') }}" 
                                                         role="progressbar" 
                                                         style="width: {{ $data['percentage'] }}%;" 
                                                         aria-valuenow="{{ $data['percentage'] }}" 
                                                         aria-valuemin="0" aria-valuemax="100">
                                                        {{ $data['percentage'] }}%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <p class="text-muted">No role data available</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Hire Trends Chart -->
    @if(count($report['hire_trends']) > 0)
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Hire Trends ({{ $startDate }} to {{ $endDate }})</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>New Hires</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($report['hire_trends'] as $trend)
                                    <tr>
                                        <td>{{ $trend['month'] }}</td>
                                        <td>
                                            <span class="badge bg-info">{{ $trend['count'] }}</span>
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

    <!-- Salary Distribution -->
    @if(count($report['salary_distribution']) > 0)
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Salary Distribution</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Salary Range</th>
                                    <th>Employee Count</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($report['salary_distribution'] as $range => $count)
                                    <tr>
                                        <td>{{ $range }}</td>
                                        <td>{{ $count }}</td>
                                        <td>
                                            @php
                                                $percentage = $report['total_employees'] > 0 ? round(($count / $report['total_employees']) * 100, 2) : 0;
                                            @endphp
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-warning" role="progressbar" 
                                                     style="width: {{ $percentage }}%;" 
                                                     aria-valuenow="{{ $percentage }}" 
                                                     aria-valuemin="0" aria-valuemax="100">
                                                    {{ $percentage }}%
                                                </div>
                                            </div>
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
</div>

<style>
.stats-card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    transition: all 0.3s ease;
}

.stats-card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
}

.stats-number {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0;
}

.stats-label {
    font-size: 0.875rem;
    color: #6c757d;
}

.progress {
    background-color: #e9ecef;
    border-radius: 0.25rem;
}

.progress-bar {
    border-radius: 0.25rem;
}

.card {
    margin-bottom: 1.5rem;
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.badge {
    font-size: 0.75rem;
}
</style>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Initialize any charts or additional functionality here
    
    // Example: Add date picker functionality
    $('#start_date, #end_date').on('change', function() {
        // Auto-submit form when dates change
        // Uncomment the line below if you want auto-submit
        // $(this).closest('form').submit();
    });
    
    // Add tooltips
    $('[data-toggle="tooltip"]').tooltip();
});
</script>
@endsection































