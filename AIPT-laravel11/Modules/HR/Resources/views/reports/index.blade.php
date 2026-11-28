@extends('hr::layouts.app')

@section('title', 'HR Reports Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Reports</li>
                    </ol>
                </div>
                <h4 class="page-title">HR Reports Dashboard</h4>
            </div>
        </div>
    </div>

    <!-- Quick Statistics -->
    <div class="row">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $quickStats['total_employees'] }}</h3>
                            <p class="stats-label mb-0">Total Employees</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-users fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-success">{{ $quickStats['active_employees'] }}</h3>
                            <p class="stats-label mb-0">Active Employees</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-user-check fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-info">{{ $quickStats['total_departments'] }}</h3>
                            <p class="stats-label mb-0">Departments</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-building fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-warning">{{ $quickStats['pending_leaves'] }}</h3>
                            <p class="stats-label mb-0">Pending Leaves</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-calendar-times fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-secondary">{{ $quickStats['pending_performances'] }}</h3>
                            <p class="stats-label mb-0">Pending Reviews</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clipboard-check fa-2x text-secondary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-purple">{{ $quickStats['total_trainings'] }}</h3>
                            <p class="stats-label mb-0">Total Trainings</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-graduation-cap fa-2x text-purple"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Categories -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">Available Reports</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Employee Reports -->
                        <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
                            <div class="report-card">
                                <div class="report-card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon bg-primary-light">
                                            <i class="fas fa-users text-primary"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h5 class="mb-1">Employee Reports</h5>
                                            <p class="text-muted mb-0">Comprehensive employee analytics</p>
                                        </div>
                                    </div>
                                    <div class="report-actions">
                                        <a href="{{ route('hr.reports.employees') }}" class="btn btn-primary btn-sm">
                                            <i class="fas fa-chart-bar me-1"></i> View Report
                                        </a>
                                        <a href="{{ route('hr.reports.export', 'employees') }}" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-download me-1"></i> Export
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Attendance Reports -->
                        <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
                            <div class="report-card">
                                <div class="report-card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon bg-success-light">
                                            <i class="fas fa-clock text-success"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h5 class="mb-1">Attendance Reports</h5>
                                            <p class="text-muted mb-0">Time tracking and attendance analysis</p>
                                        </div>
                                    </div>
                                    <div class="report-actions">
                                        <a href="{{ route('hr.reports.attendance') }}" class="btn btn-success btn-sm">
                                            <i class="fas fa-chart-bar me-1"></i> View Report
                                        </a>
                                        <a href="{{ route('hr.reports.export', 'attendance') }}" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-download me-1"></i> Export
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Leave Reports -->
                        <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
                            <div class="report-card">
                                <div class="report-card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon bg-warning-light">
                                            <i class="fas fa-calendar-times text-warning"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h5 class="mb-1">Leave Reports</h5>
                                            <p class="text-muted mb-0">Leave requests and balance tracking</p>
                                        </div>
                                    </div>
                                    <div class="report-actions">
                                        <a href="{{ route('hr.reports.leaves') }}" class="btn btn-warning btn-sm">
                                            <i class="fas fa-chart-bar me-1"></i> View Report
                                        </a>
                                        <a href="{{ route('hr.reports.export', 'leaves') }}" class="btn btn-outline-warning btn-sm">
                                            <i class="fas fa-download me-1"></i> Export
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Performance Reports -->
                        <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
                            <div class="report-card">
                                <div class="report-card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon bg-info-light">
                                            <i class="fas fa-chart-line text-info"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h5 class="mb-1">Performance Reports</h5>
                                            <p class="text-muted mb-0">Employee performance analytics</p>
                                        </div>
                                    </div>
                                    <div class="report-actions">
                                        <a href="{{ route('hr.reports.performance') }}" class="btn btn-info btn-sm">
                                            <i class="fas fa-chart-bar me-1"></i> View Report
                                        </a>
                                        <a href="{{ route('hr.reports.export', 'performance') }}" class="btn btn-outline-info btn-sm">
                                            <i class="fas fa-download me-1"></i> Export
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Payroll Reports -->
                        <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
                            <div class="report-card">
                                <div class="report-card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon bg-secondary-light">
                                            <i class="fas fa-dollar-sign text-secondary"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h5 class="mb-1">Payroll Reports</h5>
                                            <p class="text-muted mb-0">Salary and compensation analysis</p>
                                        </div>
                                    </div>
                                    <div class="report-actions">
                                        <a href="{{ route('hr.reports.payroll') }}" class="btn btn-secondary btn-sm">
                                            <i class="fas fa-chart-bar me-1"></i> View Report
                                        </a>
                                        <a href="{{ route('hr.reports.export', 'payroll') }}" class="btn btn-outline-secondary btn-sm">
                                            <i class="fas fa-download me-1"></i> Export
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Training Reports -->
                        <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
                            <div class="report-card">
                                <div class="report-card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon bg-purple-light">
                                            <i class="fas fa-graduation-cap text-purple"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h5 class="mb-1">Training Reports</h5>
                                            <p class="text-muted mb-0">Training programs and completion rates</p>
                                        </div>
                                    </div>
                                    <div class="report-actions">
                                        <a href="{{ route('hr.reports.training') }}" class="btn btn-purple btn-sm">
                                            <i class="fas fa-chart-bar me-1"></i> View Report
                                        </a>
                                        <a href="{{ route('hr.reports.export', 'training') }}" class="btn btn-outline-purple btn-sm">
                                            <i class="fas fa-download me-1"></i> Export
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recruitment Reports -->
                        <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
                            <div class="report-card">
                                <div class="report-card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="report-icon bg-danger-light">
                                            <i class="fas fa-user-plus text-danger"></i>
                                        </div>
                                        <div class="ms-3">
                                            <h5 class="mb-1">Recruitment Reports</h5>
                                            <p class="text-muted mb-0">Hiring process and candidate analytics</p>
                                        </div>
                                    </div>
                                    <div class="report-actions">
                                        <a href="{{ route('hr.reports.recruitment') }}" class="btn btn-danger btn-sm">
                                            <i class="fas fa-chart-bar me-1"></i> View Report
                                        </a>
                                        <a href="{{ route('hr.reports.export', 'recruitment') }}" class="btn btn-outline-danger btn-sm">
                                            <i class="fas fa-download me-1"></i> Export
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Reports -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">Recent Reports</h4>
                </div>
                <div class="card-body">
                    @if($recentReports->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Report Type</th>
                                        <th>Generated At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentReports as $report)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-file-chart me-2 text-primary"></i>
                                                    {{ $report['type'] }}
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-muted">
                                                    {{ $report['generated_at']->diffForHumans() }}
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye me-1"></i> View
                                                </button>
                                                <button class="btn btn-sm btn-outline-secondary">
                                                    <i class="fas fa-download me-1"></i> Download
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Recent Reports</h5>
                            <p class="text-muted">Generate your first report using the options above.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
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

.report-card {
    border: 1px solid #e9ecef;
    border-radius: 0.375rem;
    padding: 1.5rem;
    height: 100%;
    transition: all 0.3s ease;
}

.report-card:hover {
    border-color: #007bff;
    box-shadow: 0 0.5rem 1rem rgba(0, 123, 255, 0.15);
    transform: translateY(-2px);
}

.report-card-body {
    height: 100%;
    display: flex;
    flex-direction: column;
}

.report-icon {
    width: 48px;
    height: 48px;
    border-radius: 0.375rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}

.report-actions {
    margin-top: auto;
    padding-top: 1rem;
}

.report-actions .btn {
    margin-right: 0.5rem;
    margin-bottom: 0.5rem;
}

/* Background colors for report icons */
.bg-primary-light { background-color: rgba(0, 123, 255, 0.1); }
.bg-success-light { background-color: rgba(40, 167, 69, 0.1); }
.bg-warning-light { background-color: rgba(255, 193, 7, 0.1); }
.bg-info-light { background-color: rgba(23, 162, 184, 0.1); }
.bg-secondary-light { background-color: rgba(108, 117, 125, 0.1); }
.bg-danger-light { background-color: rgba(220, 53, 69, 0.1); }
.bg-purple-light { background-color: rgba(102, 16, 242, 0.1); }

/* Purple color variants */
.text-purple { color: #6610f2 !important; }
.btn-purple { 
    color: #fff;
    background-color: #6610f2;
    border-color: #6610f2;
}
.btn-purple:hover {
    background-color: #5a0edb;
    border-color: #5309cc;
}
.btn-outline-purple {
    color: #6610f2;
    border-color: #6610f2;
}
.btn-outline-purple:hover {
    color: #fff;
    background-color: #6610f2;
    border-color: #6610f2;
}
</style>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Add any JavaScript functionality for the reports dashboard here
    
    // Example: Add click handlers for report cards
    $('.report-card').on('click', function(e) {
        if (!$(e.target).is('a, button')) {
            $(this).find('a').first()[0].click();
        }
    });
    
    // Add tooltips to buttons
    $('[data-toggle="tooltip"]').tooltip();
});
</script>
@endsection































