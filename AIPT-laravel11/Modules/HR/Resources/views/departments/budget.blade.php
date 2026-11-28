@extends("hr::layouts.app")

@section('title', 'Department Budget')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-chart-pie me-2"></i>
                        {{ $department->name }} - Budget Overview
                    </h1>
                    <p class="text-muted mb-0">Department budget analysis and financial summary</p>
                </div>
                <div>
                    <a href="{{ route('hr.departments.show', $department) }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Department
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Budget Summary Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ number_format($budgetData['total_budget'], 2) }}</h3>
                            <p class="stats-label mb-0">Total Budget</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-wallet fa-2x text-primary"></i>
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
                            <h3 class="stats-number text-warning">{{ number_format($budgetData['salary_expenses'], 2) }}</h3>
                            <p class="stats-label mb-0">Salary Expenses</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-money-bill-wave fa-2x text-warning"></i>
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
                            <h3 class="stats-number text-{{ $budgetData['remaining_budget'] >= 0 ? 'success' : 'danger' }}">{{ number_format($budgetData['remaining_budget'], 2) }}</h3>
                            <p class="stats-label mb-0">Remaining Budget</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-piggy-bank fa-2x text-{{ $budgetData['remaining_budget'] >= 0 ? 'success' : 'danger' }}"></i>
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
                            <h3 class="stats-number text-info">{{ $budgetData['employee_count'] }}</h3>
                            <p class="stats-label mb-0">Active Employees</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-users fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Budget Analysis -->
    <div class="row">
        <!-- Budget Breakdown -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Budget Breakdown
                    </h5>
                </div>
                <div class="card-body">
                    @if($budgetData['total_budget'] > 0)
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <h6>Budget Utilization</h6>
                                    @php
                                        $utilizationPercentage = $budgetData['total_budget'] > 0 ? ($budgetData['salary_expenses'] / $budgetData['total_budget']) * 100 : 0;
                                    @endphp
                                    <div class="progress mb-2" style="height: 25px;">
                                        <div class="progress-bar bg-{{ $utilizationPercentage > 100 ? 'danger' : ($utilizationPercentage > 80 ? 'warning' : 'success') }}" 
                                             role="progressbar" 
                                             style="width: {{ min($utilizationPercentage, 100) }}%"
                                             aria-valuenow="{{ $utilizationPercentage }}" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                            {{ number_format($utilizationPercentage, 1) }}%
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        {{ number_format($budgetData['salary_expenses'], 2) }} of {{ number_format($budgetData['total_budget'], 2) }}
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <h6>Budget Status</h6>
                                    @if($budgetData['remaining_budget'] > 0)
                                        <div class="alert alert-success">
                                            <i class="fas fa-check-circle me-2"></i>
                                            <strong>Under Budget</strong><br>
                                            <small>{{ number_format($budgetData['remaining_budget'], 2) }} remaining</small>
                                        </div>
                                    @elseif($budgetData['remaining_budget'] == 0)
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <strong>At Budget Limit</strong><br>
                                            <small>No remaining budget</small>
                                        </div>
                                    @else
                                        <div class="alert alert-danger">
                                            <i class="fas fa-exclamation-circle me-2"></i>
                                            <strong>Over Budget</strong><br>
                                            <small>Exceeded by {{ number_format(abs($budgetData['remaining_budget']), 2) }}</small>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Budget Details Table -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-end">Percentage</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <i class="fas fa-wallet me-2 text-primary"></i>
                                            Total Budget
                                        </td>
                                        <td class="text-end">
                                            <strong>{{ number_format($budgetData['total_budget'], 2) }}</strong>
                                        </td>
                                        <td class="text-end">
                                            <span class="badge bg-primary">100%</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <i class="fas fa-money-bill-wave me-2 text-warning"></i>
                                            Salary Expenses
                                        </td>
                                        <td class="text-end">
                                            <strong>{{ number_format($budgetData['salary_expenses'], 2) }}</strong>
                                        </td>
                                        <td class="text-end">
                                            <span class="badge bg-warning">{{ number_format($utilizationPercentage, 1) }}%</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <i class="fas fa-piggy-bank me-2 text-{{ $budgetData['remaining_budget'] >= 0 ? 'success' : 'danger' }}"></i>
                                            Remaining Budget
                                        </td>
                                        <td class="text-end">
                                            <strong class="text-{{ $budgetData['remaining_budget'] >= 0 ? 'success' : 'danger' }}">
                                                {{ number_format($budgetData['remaining_budget'], 2) }}
                                            </strong>
                                        </td>
                                        <td class="text-end">
                                            <span class="badge bg-{{ $budgetData['remaining_budget'] >= 0 ? 'success' : 'danger' }}">
                                                {{ number_format(100 - $utilizationPercentage, 1) }}%
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-chart-pie fa-3x text-muted mb-3"></i>
                            <h5>No Budget Set</h5>
                            <p class="text-muted">This department doesn't have a budget allocated yet.</p>
                            <a href="{{ route('hr.departments.edit', $department) }}" class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i>Set Budget
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Department Information -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-building me-2"></i>Department Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Department Name</label>
                        <p class="form-control-plaintext">{{ $department->name }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Department Code</label>
                        <p class="form-control-plaintext">{{ $department->code }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Status</label>
                        <p class="form-control-plaintext">
                            <span class="badge bg-{{ $department->status === 'active' ? 'success' : 'secondary' }}">
                                {{ ucfirst($department->status) }}
                            </span>
                        </p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Active Employees</label>
                        <p class="form-control-plaintext">{{ $budgetData['employee_count'] }}</p>
                    </div>

                    @if($budgetData['avg_salary'] > 0)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Average Salary</label>
                        <p class="form-control-plaintext">{{ number_format($budgetData['avg_salary'], 2) }}</p>
                    </div>
                    @endif

                    @if($department->manager)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Manager</label>
                        <div class="d-flex align-items-center">
                            <div class="avatar-sm me-2">
                                <div class="avatar-title bg-primary text-white rounded-circle">
                                    {{ substr($department->manager->first_name, 0, 1) }}{{ substr($department->manager->last_name, 0, 1) }}
                                </div>
                            </div>
                            <div>
                                <h6 class="mb-0">{{ $department->manager->first_name }} {{ $department->manager->last_name }}</h6>
                                <small class="text-muted">{{ $department->manager->employee_id }}</small>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('hr.departments.edit', $department) }}" class="btn btn-outline-primary">
                            <i class="fas fa-edit me-2"></i>Edit Department
                        </a>
                        <a href="{{ route('hr.departments.show', $department) }}" class="btn btn-outline-info">
                            <i class="fas fa-eye me-2"></i>View Details
                        </a>
                        <a href="{{ route('hr.employees.index', ['department' => $department->id]) }}" class="btn btn-outline-success">
                            <i class="fas fa-users me-2"></i>View Employees
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
.stats-card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    transition: all 0.3s ease;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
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

.avatar-sm {
    width: 2.5rem;
    height: 2.5rem;
}

.avatar-title {
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.875rem;
}

.progress {
    height: 8px;
    border-radius: 4px;
}

.progress-bar {
    border-radius: 4px;
}
</style>
@endpush
@endsection

