@extends("hr::layouts.app")

@section('title', 'Department Employees - ' . $department->name)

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
                        <li class="breadcrumb-item active">Employees</li>
                    </ol>
                </div>
                <h4 class="page-title">{{ $department->name }} - Employees</h4>
            </div>
        </div>
    </div>

    <!-- Department Info Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h5 class="card-title mb-1">{{ $department->name }} Department</h5>
                            <p class="text-muted mb-0">{{ $department->description }}</p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <div class="d-flex justify-content-md-end gap-2">
                                <span class="badge bg-{{ $department->status === 'active' ? 'success' : 'danger' }} fs-6">
                                    {{ ucfirst($department->status) }}
                                </span>
                                <span class="badge bg-info fs-6">
                                    {{ $employees->total() }} Employees
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Employee Statistics -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $employees->total() }}</h3>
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
                            <h3 class="stats-number text-success">{{ $employees->where('employment_status', 'active')->count() }}</h3>
                            <p class="stats-label mb-0">Active Employees</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-user-check fa-2x text-success"></i>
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
                            <h3 class="stats-number text-info">{{ $employees->where('hr_role', 'manager')->count() }}</h3>
                            <p class="stats-label mb-0">Managers</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-user-tie fa-2x text-info"></i>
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
                            <h3 class="stats-number text-warning">{{ $employees->where('employment_type', 'full_time')->count() }}</h3>
                            <p class="stats-label mb-0">Full-time</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clock fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Actions -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Department Employees</h5>
                        <div class="d-flex gap-2">
                            <div class="input-group" style="width: 250px;">
                                <input type="text" class="form-control" id="searchEmployees" placeholder="Search employees...">
                                <button class="btn btn-outline-secondary" type="button">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" data-filter="all">All Employees</a></li>
                                    <li><a class="dropdown-item" href="#" data-filter="active">Active Only</a></li>
                                    <li><a class="dropdown-item" href="#" data-filter="managers">Managers Only</a></li>
                                    <li><a class="dropdown-item" href="#" data-filter="full_time">Full-time Only</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if($employees->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="employeesTable">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Position</th>
                                        <th>Manager</th>
                                        <th>Status</th>
                                        <th>Type</th>
                                        <th>Role</th>
                                        <th>Hire Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($employees as $employee)
                                        <tr data-status="{{ $employee->employment_status }}" data-role="{{ $employee->hr_role }}" data-type="{{ $employee->employment_type }}">
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-3">
                                                        <div class="avatar-title bg-light text-primary rounded-circle">
                                                            {{ strtoupper(substr($employee->first_name, 0, 1) . substr($employee->last_name, 0, 1)) }}
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0">{{ $employee->first_name }} {{ $employee->last_name }}</h6>
                                                        <small class="text-muted">{{ $employee->employee_id }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong>{{ $employee->position->title ?? 'N/A' }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ $employee->position->code ?? '' }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                @if($employee->manager)
                                                    <div>
                                                        <strong>{{ $employee->manager->first_name }} {{ $employee->manager->last_name }}</strong>
                                                        <br>
                                                        <small class="text-muted">{{ $employee->manager->position->title ?? '' }}</small>
                                                    </div>
                                                @else
                                                    <span class="text-muted">No Manager</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $employee->employment_status === 'active' ? 'success' : ($employee->employment_status === 'inactive' ? 'warning' : 'danger') }}">
                                                    {{ ucfirst($employee->employment_status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    {{ ucfirst(str_replace('_', ' ', $employee->employment_type)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $employee->hr_role === 'hr_team' ? 'primary' : ($employee->hr_role === 'director' ? 'info' : ($employee->hr_role === 'manager' ? 'success' : 'secondary')) }}">
                                                    {{ ucfirst(str_replace('_', ' ', $employee->hr_role)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong>{{ \Carbon\Carbon::parse($employee->hire_date)->format('M d, Y') }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ \Carbon\Carbon::parse($employee->hire_date)->diffForHumans() }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                        Actions
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <a class="dropdown-item" href="{{ route('hr.employees.show', $employee) }}">
                                                                <i class="fas fa-eye me-1"></i> View Profile
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item" href="{{ route('hr.employees.edit', $employee) }}">
                                                                <i class="fas fa-edit me-1"></i> Edit
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item" href="{{ route('hr.employees.performance', $employee) }}">
                                                                <i class="fas fa-chart-line me-1"></i> Performance
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item" href="{{ route('hr.employees.attendance', $employee) }}">
                                                                <i class="fas fa-calendar-check me-1"></i> Attendance
                                                            </a>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <a class="dropdown-item text-danger" href="#" onclick="confirmAction('Are you sure you want to deactivate this employee?', '{{ route('hr.employees.destroy', $employee) }}')">
                                                                <i class="fas fa-user-slash me-1"></i> Deactivate
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <p class="text-muted mb-0">
                                    Showing {{ $employees->firstItem() }} to {{ $employees->lastItem() }} of {{ $employees->total() }} employees
                                </p>
                            </div>
                            <div>
                                {{ $employees->links() }}
                            </div>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Employees Found</h5>
                            <p class="text-muted">This department doesn't have any employees assigned yet.</p>
                            <a href="{{ route('hr.employees.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Add Employee
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Department Hierarchy -->
    @if($employees->where('hr_role', 'manager')->count() > 0)
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Department Hierarchy</h5>
                </div>
                <div class="card-body">
                    <div class="hierarchy-tree">
                        @foreach($employees->where('hr_role', 'manager') as $manager)
                            <div class="hierarchy-node">
                                <div class="manager-card">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm me-3">
                                            <div class="avatar-title bg-success text-white rounded-circle">
                                                {{ strtoupper(substr($manager->first_name, 0, 1) . substr($manager->last_name, 0, 1)) }}
                                            </div>
                                        </div>
                                        <div>
                                            <h6 class="mb-0">{{ $manager->first_name }} {{ $manager->last_name }}</h6>
                                            <small class="text-muted">{{ $manager->position->title ?? 'Manager' }}</small>
                                        </div>
                                    </div>
                                </div>
                                
                                @php
                                    $subordinates = $employees->where('manager_id', $manager->id);
                                @endphp
                                
                                @if($subordinates->count() > 0)
                                    <div class="subordinates ms-4 mt-2">
                                        @foreach($subordinates as $subordinate)
                                            <div class="subordinate-card">
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-xs me-2">
                                                        <div class="avatar-title bg-light text-primary rounded-circle">
                                                            {{ strtoupper(substr($subordinate->first_name, 0, 1)) }}
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <span class="fw-medium">{{ $subordinate->first_name }} {{ $subordinate->last_name }}</span>
                                                        <small class="text-muted ms-2">{{ $subordinate->position->title ?? 'Employee' }}</small>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Search functionality
    $('#searchEmployees').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $("#employeesTable tbody tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });

    // Filter functionality
    $('.dropdown-item[data-filter]').on('click', function(e) {
        e.preventDefault();
        var filter = $(this).data('filter');
        
        if (filter === 'all') {
            $("#employeesTable tbody tr").show();
        } else if (filter === 'active') {
            $("#employeesTable tbody tr").hide();
            $("#employeesTable tbody tr[data-status='active']").show();
        } else if (filter === 'managers') {
            $("#employeesTable tbody tr").hide();
            $("#employeesTable tbody tr[data-role='manager']").show();
        } else if (filter === 'full_time') {
            $("#employeesTable tbody tr").hide();
            $("#employeesTable tbody tr[data-type='full_time']").show();
        }
    });
});

// Confirmation function for actions
function confirmAction(message, url) {
    if (confirm(message)) {
        // Create a form and submit it for DELETE request
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        
        var csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        
        var methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';
        
        form.appendChild(csrfToken);
        form.appendChild(methodField);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
@endpush

@push('styles')
<style>
.stats-card {
    transition: transform 0.2s ease-in-out;
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stats-card:hover {
    transform: translateY(-2px);
}

.stats-number {
    font-size: 1.8rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.stats-label {
    color: #6c757d;
    font-size: 0.875rem;
}

.avatar-sm {
    width: 40px;
    height: 40px;
}

.avatar-xs {
    width: 24px;
    height: 24px;
}

.avatar-title {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 600;
}

.hierarchy-tree {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.hierarchy-node {
    margin-bottom: 1.5rem;
}

.manager-card {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
    border-left: 4px solid #28a745;
}

.subordinate-card {
    background: #ffffff;
    padding: 0.75rem;
    border-radius: 6px;
    border-left: 2px solid #17a2b8;
    margin-bottom: 0.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.table th {
    font-weight: 600;
    background-color: #f8f9fa;
    border-top: none;
}

.badge {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
}

.btn-sm {
    padding: 0.25rem 0.75rem;
    font-size: 0.875rem;
}

.dropdown-menu {
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border: none;
}

.dropdown-item {
    padding: 0.5rem 1rem;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}
</style>
@endpush
@endsection






























