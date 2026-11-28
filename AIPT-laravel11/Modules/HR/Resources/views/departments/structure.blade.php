@extends("hr::layouts.app")

@section('title', 'Department Structure - ' . $department->name)

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.departments.index') }}">Departments</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.departments.show', $department) }}">{{ $department->name }}</a></li>
                        <li class="breadcrumb-item active">Structure</li>
                    </ol>
                </div>
                <h4 class="page-title">
                    <i class="fas fa-sitemap me-2"></i>
                    Department Structure: {{ $department->name }}
                </h4>
            </div>
        </div>
    </div>

    <!-- Department Overview -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-building me-2"></i>
                        Department Overview
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Department Name:</strong> {{ $department->name }}</p>
                                    <p><strong>Department Code:</strong> 
                                        <span class="badge bg-primary">{{ $department->code }}</span>
                                    </p>
                                    <p><strong>Status:</strong> 
                                        <span class="badge bg-{{ $department->status === 'active' ? 'success' : ($department->status === 'suspended' ? 'warning' : 'secondary') }}">
                                            {{ ucfirst($department->status) }}
                                        </span>
                                    </p>
                                    @if($department->parentDepartment)
                                        <p><strong>Parent Department:</strong> 
                                            <a href="{{ route('hr.departments.show', $department->parentDepartment) }}" class="text-decoration-none">
                                                {{ $department->parentDepartment->name }}
                                            </a>
                                        </p>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    @if($department->manager)
                                        <p><strong>Department Manager:</strong> 
                                            <a href="{{ route('hr.employees.show', $department->manager) }}" class="text-decoration-none">
                                                {{ $department->manager->full_name }}
                                            </a>
                                        </p>
                                    @else
                                        <p><strong>Department Manager:</strong> <span class="text-muted">Not Assigned</span></p>
                                    @endif
                                    @if($department->location)
                                        <p><strong>Location:</strong> {{ $department->location }}</p>
                                    @endif
                                    @if($department->established_date)
                                        <p><strong>Established:</strong> {{ $department->established_date->format('M d, Y') }}</p>
                                    @endif
                                </div>
                            </div>
                            @if($department->description)
                                <div class="mt-3">
                                    <p><strong>Description:</strong></p>
                                    <p class="text-muted">{{ $department->description }}</p>
                                </div>
                            @endif
                        </div>
                        <div class="col-md-4">
                            <div class="text-center">
                                <div class="department-icon mb-3">
                                    <i class="fas fa-building fa-4x text-primary"></i>
                                </div>
                                @if($department->color_code)
                                    <div class="mb-2">
                                        <span class="badge" style="background-color: {{ $department->color_code }}; color: white;">
                                            Department Color
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Department Structure -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users me-2"></i>
                        Organizational Structure
                    </h5>
                    <div class="btn-group" role="group">
                        <a href="{{ route('hr.departments.show', $department) }}" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-eye me-1"></i> Overview
                        </a>
                        <a href="{{ route('hr.departments.employees', $department) }}" class="btn btn-outline-info btn-sm">
                            <i class="fas fa-users me-1"></i> Employees
                        </a>
                        @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                            <a href="{{ route('hr.departments.budget', $department) }}" class="btn btn-outline-warning btn-sm">
                                <i class="fas fa-dollar-sign me-1"></i> Budget
                            </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <!-- Department Manager Section -->
                    @if($hierarchy['manager'])
                        <div class="department-level mb-4">
                            <div class="level-header">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-crown me-2"></i>
                                    Department Management
                                </h6>
                            </div>
                            <div class="manager-card">
                                <div class="card border-primary">
                                    <div class="card-body text-center">
                                        <div class="manager-avatar mb-3">
                                            <i class="fas fa-user-tie fa-3x text-primary"></i>
                                        </div>
                                        <h6 class="card-title">{{ $hierarchy['manager']->full_name }}</h6>
                                        <p class="card-text text-muted">
                                            {{ $hierarchy['manager']->position ? $hierarchy['manager']->position->title : 'Department Manager' }}
                                        </p>
                                        <div class="manager-info">
                                            <small class="text-muted">
                                                <i class="fas fa-envelope me-1"></i>
                                                {{ $hierarchy['manager']->email ?? 'N/A' }}
                                            </small>
                                        </div>
                                        <div class="mt-2">
                                            <a href="{{ route('hr.employees.show', $hierarchy['manager']) }}" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-eye me-1"></i> View Profile
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Employees by Position -->
                    @if($hierarchy['employees']->isNotEmpty())
                        <div class="department-level mb-4">
                            <div class="level-header">
                                <h6 class="text-info mb-3">
                                    <i class="fas fa-users me-2"></i>
                                    Department Staff ({{ $hierarchy['employees']->flatten()->count() }} employees)
                                </h6>
                            </div>
                            
                            @foreach($hierarchy['employees'] as $positionId => $employees)
                                @php
                                    $position = $employees->first()->position;
                                @endphp
                                <div class="position-group mb-4">
                                    <div class="position-header mb-3">
                                        <h6 class="text-secondary">
                                            <i class="fas fa-briefcase me-2"></i>
                                            {{ $position ? $position->title : 'No Position Assigned' }}
                                            <span class="badge bg-secondary ms-2">{{ $employees->count() }}</span>
                                        </h6>
                                    </div>
                                    <div class="row">
                                        @foreach($employees as $employee)
                                            <div class="col-md-6 col-lg-4 mb-3">
                                                <div class="card h-100">
                                                    <div class="card-body">
                                                        <div class="employee-info text-center">
                                                            <div class="employee-avatar mb-2">
                                                                <i class="fas fa-user fa-2x text-info"></i>
                                                            </div>
                                                            <h6 class="card-title">{{ $employee->full_name }}</h6>
                                                            <p class="card-text text-muted small">
                                                                {{ $employee->position ? $employee->position->title : 'No Position' }}
                                                            </p>
                                                            @if($employee->employee_id)
                                                                <p class="card-text">
                                                                    <small class="text-muted">
                                                                        ID: {{ $employee->employee_id }}
                                                                    </small>
                                                                </p>
                                                            @endif
                                                            <div class="employee-status">
                                                                <span class="badge bg-{{ $employee->employment_status === 'active' ? 'success' : 'secondary' }}">
                                                                    {{ ucfirst($employee->employment_status) }}
                                                                </span>
                                                            </div>
                                                            <div class="mt-2">
                                                                <a href="{{ route('hr.employees.show', $employee) }}" class="btn btn-outline-info btn-sm">
                                                                    <i class="fas fa-eye me-1"></i> View
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No employees found in this department.
                        </div>
                    @endif

                    <!-- Sub-departments -->
                    @if($hierarchy['sub_departments']->isNotEmpty())
                        <div class="department-level">
                            <div class="level-header">
                                <h6 class="text-warning mb-3">
                                    <i class="fas fa-building me-2"></i>
                                    Sub-departments ({{ $hierarchy['sub_departments']->count() }})
                                </h6>
                            </div>
                            <div class="row">
                                @foreach($hierarchy['sub_departments'] as $subDepartment)
                                    <div class="col-md-6 col-lg-4 mb-3">
                                        <div class="card border-warning">
                                            <div class="card-body">
                                                <div class="d-flex align-items-center mb-3">
                                                    <div class="flex-shrink-0">
                                                        <i class="fas fa-building fa-2x text-warning"></i>
                                                    </div>
                                                    <div class="flex-grow-1 ms-3">
                                                        <h6 class="card-title mb-1">{{ $subDepartment->name }}</h6>
                                                        <p class="card-text text-muted small mb-0">{{ $subDepartment->code }}</p>
                                                    </div>
                                                </div>
                                                
                                                <div class="sub-dept-stats mb-3">
                                                    <div class="row text-center">
                                                        <div class="col-6">
                                                            <div class="stat-item">
                                                                <h6 class="stat-number text-info">{{ $subDepartment->employees->count() }}</h6>
                                                                <p class="stat-label small text-muted mb-0">Employees</p>
                                                            </div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="stat-item">
                                                                <span class="badge bg-{{ $subDepartment->status === 'active' ? 'success' : 'secondary' }}">
                                                                    {{ ucfirst($subDepartment->status) }}
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                @if($subDepartment->manager)
                                                    <p class="card-text small">
                                                        <strong>Manager:</strong> {{ $subDepartment->manager->full_name }}
                                                    </p>
                                                @endif
                                                
                                                <div class="sub-dept-actions">
                                                    <a href="{{ route('hr.departments.show', $subDepartment) }}" class="btn btn-outline-warning btn-sm me-1">
                                                        <i class="fas fa-eye me-1"></i> View
                                                    </a>
                                                    <a href="{{ route('hr.departments.structure', $subDepartment) }}" class="btn btn-outline-info btn-sm">
                                                        <i class="fas fa-sitemap me-1"></i> Structure
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bolt me-2"></i>
                        Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('hr.departments.show', $department) }}" class="btn btn-primary">
                            <i class="fas fa-eye me-1"></i> Department Overview
                        </a>
                        <a href="{{ route('hr.departments.employees', $department) }}" class="btn btn-info">
                            <i class="fas fa-users me-1"></i> View All Employees
                        </a>
                        @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                            <a href="{{ route('hr.departments.edit', $department) }}" class="btn btn-warning">
                                <i class="fas fa-edit me-1"></i> Edit Department
                            </a>
                        @endif
                        @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                            <a href="{{ route('hr.departments.budget', $department) }}" class="btn btn-success">
                                <i class="fas fa-dollar-sign me-1"></i> Budget Overview
                            </a>
                        @endif
                        <a href="{{ route('hr.departments.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Back to Departments
                        </a>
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

.department-level {
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    margin-bottom: 20px;
}

.level-header {
    border-bottom: 2px solid #e9ecef;
    padding-bottom: 10px;
    margin-bottom: 20px;
}

.manager-card {
    display: flex;
    justify-content: center;
}

.manager-card .card {
    width: 300px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    border-radius: 10px;
}

.position-group {
    background: white;
    padding: 15px;
    border-radius: 8px;
    border-left: 4px solid #17a2b8;
}

.position-header {
    background: #f1f3f4;
    padding: 10px 15px;
    border-radius: 5px;
    margin: -15px -15px 15px -15px;
}

.employee-avatar, .manager-avatar {
    margin-bottom: 10px;
}

.sub-dept-stats .stat-number {
    font-size: 1.5rem;
    margin-bottom: 5px;
}

.sub-dept-actions {
    margin-top: 15px;
}

.card.h-100 {
    transition: transform 0.2s, box-shadow 0.2s;
}

.card.h-100:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

@media (max-width: 768px) {
    .manager-card .card {
        width: 100%;
    }
    
    .d-flex.flex-wrap.gap-2 {
        flex-direction: column;
    }
    
    .d-flex.flex-wrap.gap-2 .btn {
        width: 100%;
        margin-bottom: 10px;
    }
}
</style>
@endsection






























