@extends("hr::layouts.app")

@section('title', 'Department Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-building me-2"></i>
                        {{ $department->name }}
                    </h1>
                    <p class="text-muted mb-0">{{ $department->code }} - Department Details</p>
                </div>
                <div>
                    <a href="{{ route('hr.departments.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to List
                    </a>
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                        <a href="{{ route('hr.departments.edit', $department) }}" class="btn btn-primary">
                            <i class="fas fa-edit me-2"></i>Edit Department
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Department Statistics -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $departmentStats['total_employees'] }}</h3>
                            <p class="stats-label mb-0">Total Employees</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-users fa-2x text-primary"></i>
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
                            <h3 class="stats-number text-success">{{ $departmentStats['filled_positions'] }}</h3>
                            <p class="stats-label mb-0">Filled Positions</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-briefcase fa-2x text-success"></i>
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
                            <h3 class="stats-number text-info">{{ $departmentStats['total_positions'] }}</h3>
                            <p class="stats-label mb-0">Total Positions</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clipboard-list fa-2x text-info"></i>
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
                            <h3 class="stats-number text-warning">{{ number_format($departmentStats['avg_salary'], 2) }}</h3>
                            <p class="stats-label mb-0">Avg Salary</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-dollar-sign fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Department Information -->
    <div class="row">
        <!-- Basic Information -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>Department Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Department Name</label>
                                <p class="form-control-plaintext">{{ $department->name }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Department Code</label>
                                <p class="form-control-plaintext">{{ $department->code }}</p>
                            </div>
                        </div>
                    </div>

                    @if($department->description)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description</label>
                        <p class="form-control-plaintext">{{ $department->description }}</p>
                    </div>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Status</label>
                                <p class="form-control-plaintext">
                                    <span class="badge bg-{{ $department->status === 'active' ? 'success' : ($department->status === 'inactive' ? 'secondary' : 'warning') }}">
                                        {{ ucfirst($department->status) }}
                                    </span>
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Established Date</label>
                                <p class="form-control-plaintext">
                                    {{ $department->established_date ? $department->established_date->format('M d, Y') : 'Not specified' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    @if($department->location)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Location</label>
                        <p class="form-control-plaintext">
                            <i class="fas fa-map-marker-alt me-2"></i>{{ $department->location }}
                        </p>
                    </div>
                    @endif

                    @if($department->budget)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Budget</label>
                        <p class="form-control-plaintext">
                            <i class="fas fa-dollar-sign me-2"></i>{{ number_format($department->budget, 2) }}
                        </p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Management & Contact -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users-cog me-2"></i>Management & Contact
                    </h5>
                </div>
                <div class="card-body">
                    @if($department->manager)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Department Manager</label>
                        <div class="d-flex align-items-center">
                            <div class="avatar-sm me-3">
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

                    @if($department->parentDepartment)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Parent Department</label>
                        <p class="form-control-plaintext">
                            <i class="fas fa-sitemap me-2"></i>{{ $department->parentDepartment->name }}
                        </p>
                    </div>
                    @endif

                    @if($department->contact_person)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Contact Person</label>
                        <p class="form-control-plaintext">{{ $department->contact_person }}</p>
                    </div>
                    @endif

                    @if($department->contact_email)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Contact Email</label>
                        <p class="form-control-plaintext">
                            <i class="fas fa-envelope me-2"></i>
                            <a href="mailto:{{ $department->contact_email }}">{{ $department->contact_email }}</a>
                        </p>
                    </div>
                    @endif

                    @if($department->contact_phone)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Contact Phone</label>
                        <p class="form-control-plaintext">
                            <i class="fas fa-phone me-2"></i>
                            <a href="tel:{{ $department->contact_phone }}">{{ $department->contact_phone }}</a>
                        </p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Employees and Positions -->
    <div class="row mt-4">
        <!-- Active Employees -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>Active Employees ({{ $activeEmployees->count() }})
                    </h5>
                </div>
                <div class="card-body">
                    @if($activeEmployees->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Position</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($activeEmployees as $employee)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-3">
                                                    <div class="avatar-title bg-primary text-white rounded-circle">
                                                        {{ substr($employee->first_name, 0, 1) }}{{ substr($employee->last_name, 0, 1) }}
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $employee->first_name }} {{ $employee->last_name }}</h6>
                                                    <small class="text-muted">{{ $employee->employee_id }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if($employee->position)
                                                <span class="badge bg-info">{{ $employee->position->title }}</span>
                                            @else
                                                <span class="text-muted">No position</span>
                                            @endif
                                        </td>
                                        <td>{{ $employee->email }}</td>
                                        <td>{{ $employee->phone ?? 'N/A' }}</td>
                                        <td>
                                            <a href="{{ route('hr.employees.show', $employee) }}" class="btn btn-sm btn-outline-primary">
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
                            <h5 class="text-muted">No Active Employees</h5>
                            <p class="text-muted">This department currently has no active employees.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Department Positions -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-briefcase me-2"></i>Positions ({{ $positions->count() }})
                    </h5>
                </div>
                <div class="card-body">
                    @if($positions->count() > 0)
                        <div class="list-group list-group-flush">
                            @foreach($positions as $position)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">{{ $position->title }}</h6>
                                    <small class="text-muted">{{ $position->description ?? 'No description' }}</small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-{{ $position->status === 'filled' ? 'success' : 'warning' }}">
                                        {{ ucfirst($position->status) }}
                                    </span>
                                    @if($position->base_salary)
                                        <br><small class="text-muted">{{ number_format($position->base_salary, 2) }}</small>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-briefcase fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Positions</h5>
                            <p class="text-muted">This department has no defined positions.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Gender Distribution -->
    @if($departmentStats['total_employees'] > 0)
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Gender Distribution
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <i class="fas fa-male fa-2x text-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h4 class="mb-0">{{ $departmentStats['male_employees'] }}</h4>
                                    <p class="text-muted mb-0">Male Employees</p>
                                </div>
                                <div class="flex-shrink-0">
                                    <span class="badge bg-primary">
                                        {{ $departmentStats['total_employees'] > 0 ? round(($departmentStats['male_employees'] / $departmentStats['total_employees']) * 100, 1) : 0 }}%
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <i class="fas fa-female fa-2x text-pink"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h4 class="mb-0">{{ $departmentStats['female_employees'] }}</h4>
                                    <p class="text-muted mb-0">Female Employees</p>
                                </div>
                                <div class="flex-shrink-0">
                                    <span class="badge bg-pink">
                                        {{ $departmentStats['total_employees'] > 0 ? round(($departmentStats['female_employees'] / $departmentStats['total_employees']) * 100, 1) : 0 }}%
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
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

.bg-pink {
    background-color: #e83e8c !important;
}

.text-pink {
    color: #e83e8c !important;
}
</style>
@endpush
@endsection