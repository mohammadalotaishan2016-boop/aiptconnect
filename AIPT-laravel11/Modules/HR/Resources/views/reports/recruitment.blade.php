@extends('hr::layouts.app')

@section('title', 'Recruitment Reports')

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
                        <li class="breadcrumb-item active">Recruitment</li>
                    </ol>
                </div>
                <h4 class="page-title">Recruitment Reports</h4>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.reports.recruitment') }}" class="row g-3">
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
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                @foreach($statuses as $statusOption)
                                    <option value="{{ $statusOption }}" {{ $status == $statusOption ? 'selected' : '' }}>
                                        {{ ucfirst($statusOption) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                            <a href="{{ route('hr.reports.recruitment') }}" class="btn btn-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $report['total_recruitments'] }}</h3>
                            <p class="stats-label mb-0">Total Recruitments</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-briefcase fa-2x text-primary"></i>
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
                            <h3 class="stats-number text-success">{{ $report['total_positions'] }}</h3>
                            <p class="stats-label mb-0">Total Positions</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-users fa-2x text-success"></i>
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
                            <h3 class="stats-number text-info">{{ $report['total_applications'] }}</h3>
                            <p class="stats-label mb-0">Total Applications</p>
                            <small class="text-muted">Not tracked</small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-file-alt fa-2x text-info"></i>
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
                            <h3 class="stats-number text-warning">{{ $report['total_shortlisted'] }}</h3>
                            <p class="stats-label mb-0">Shortlisted</p>
                            <small class="text-muted">Not tracked</small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-star fa-2x text-warning"></i>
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
                            <h3 class="stats-number text-danger">{{ $report['total_hired'] }}</h3>
                            <p class="stats-label mb-0">Hired</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-user-check fa-2x text-danger"></i>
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
                            <h3 class="stats-number text-secondary">{{ $report['total_rejections'] }}</h3>
                            <p class="stats-label mb-0">Rejections</p>
                            <small class="text-muted">Not tracked</small>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-times-circle fa-2x text-secondary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recruitment Status Distribution -->
    @if(count($report['by_status']) > 0)
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recruitments by Status</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Count</th>
                                    <th>Positions</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($report['by_status'] as $status => $data)
                                    <tr>
                                        <td>
                                            <span class="badge bg-{{ $status == 'active' ? 'success' : ($status == 'published' ? 'info' : ($status == 'closed' ? 'warning' : 'secondary')) }}">
                                                {{ ucfirst($status) }}
                                            </span>
                                        </td>
                                        <td>{{ $data['count'] }}</td>
                                        <td>{{ $data['positions'] }}</td>
                                        <td>{{ $data['percentage'] }}%</td>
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

    <!-- Recruitment by Department -->
    @if(count($report['by_department']) > 0)
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recruitments by Department</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Department</th>
                                    <th>Recruitments</th>
                                    <th>Positions</th>
                                    <th>Hired</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($report['by_department'] as $department => $data)
                                    <tr>
                                        <td>{{ $department ?: 'N/A' }}</td>
                                        <td>{{ $data['count'] }}</td>
                                        <td>{{ $data['positions'] }}</td>
                                        <td>{{ $data['hired'] }}</td>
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

    <!-- Recruitment by Position -->
    @if(count($report['by_position']) > 0)
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recruitments by Position</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Position</th>
                                    <th>Recruitments</th>
                                    <th>Positions</th>
                                    <th>Hired</th>
                                    <th>Success Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($report['by_position'] as $position => $data)
                                    <tr>
                                        <td>{{ $position ?: 'N/A' }}</td>
                                        <td>{{ $data['count'] }}</td>
                                        <td>{{ $data['positions'] }}</td>
                                        <td>{{ $data['hired'] }}</td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar" role="progressbar" style="width: {{ $data['success_rate'] }}%">
                                                    {{ $data['success_rate'] }}%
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

    <!-- Monthly Trends -->
    @if(count($report['monthly_trends']) > 0)
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Monthly Recruitment Trends</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Recruitments</th>
                                    <th>Positions</th>
                                    <th>Hired</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($report['monthly_trends'] as $trend)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $trend['month'])->format('M Y') }}</td>
                                        <td>{{ $trend['count'] }}</td>
                                        <td>{{ $trend['positions'] }}</td>
                                        <td>{{ $trend['hired'] }}</td>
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
    background-color: #007bff;
    color: white;
    text-align: center;
    line-height: 20px;
    font-size: 0.75rem;
}
</style>
@endsection
