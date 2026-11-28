@extends('accounting::layouts.app')

@section('title', 'Employee Management')

@section('header-buttons')
    <a href="{{ route('accounting.manager.employees.create') }}" class="btn btn-primary">
        <i class="fas fa-user-plus me-2"></i>Add Employee
    </a>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Employee Assignment Modal -->
    <div class="modal fade" id="assignEmployeeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Assign Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('accounting.manager.employees.assign') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="employee_id" class="form-label">Select Employee</label>
                            <select class="form-select select2" id="employee_id" name="employee_id" style="width:100%" required>
                                <option value="">Choose employee...</option>
                                @foreach($unassignedEmployees as $employee)
                                    <option value="{{ $employee->id }}">{{ $employee->name }} ({{ $employee->email }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="role_id" class="form-label">Assign Role</label>
                            <select class="form-select select2" id="role_id" name="role_id" style="width:100%" required>
                                <option value="">Choose role...</option>
                                @foreach($availableRoles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Assign Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Employee List -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-users me-2"></i>My Team ({{ $employees->total() }})
                </h5>
                <div>
                    <button type="button" class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#assignEmployeeModal">
                        <i class="fas fa-user-plus me-1"></i>Assign Employee
                    </button>
                    <a href="{{ route('accounting.manager.dashboard') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body">
            @if($employees->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Department</th>
                                <th>Last Activity</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employees as $employee)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm me-3">
                                                @if($employee->img_path)
                                                    <img src="{{ asset($employee->img_path) }}" class="rounded-circle" width="40" height="40">
                                                @else
                                                    <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                        <i class="fas fa-user text-white"></i>
                                                    </div>
                                                @endif
                                            </div>
                                            <div>
                                                <h6 class="mb-0">{{ $employee->name }}</h6>
                                                <small class="text-muted">{{ $employee->email }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @foreach($employee->roles as $role)
                                            <span class="badge bg-primary">{{ $role->name }}</span>
                                        @endforeach
                                    </td>
                                    <td>
                                        @if($employee->status === 'active')
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($employee->department)
                                            <span class="badge bg-info">{{ $employee->department->name }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($employee->auditLogs->count() > 0)
                                            <small class="text-muted">
                                                {{ $employee->auditLogs->first()->created_at->diffForHumans() }}
                                            </small>
                                        @else
                                            <small class="text-muted">No activity</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('accounting.manager.employees.show', $employee) }}" 
                                               class="btn btn-sm btn-outline-primary" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('accounting.manager.employees.edit', $employee) }}" 
                                               class="btn btn-sm btn-outline-warning" title="Edit Employee">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="{{ route('accounting.manager.employees.performance', $employee) }}" 
                                               class="btn btn-sm btn-outline-info" title="Performance Report">
                                                <i class="fas fa-chart-bar"></i>
                                            </a>
                                            <form action="{{ route('accounting.manager.employees.unassign', $employee) }}" 
                                                  method="POST" class="d-inline" 
                                                  onsubmit="return confirm('Are you sure you want to unassign this employee?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Unassign Employee">
                                                    <i class="fas fa-user-minus"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-center mt-4">
                    {{ $employees->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No Employees Assigned</h5>
                    <p class="text-muted">You don't have any employees assigned to you yet.</p>
                    <div class="mt-3">
                        <a href="{{ route('accounting.manager.employees.create') }}" class="btn btn-primary me-2">
                            <i class="fas fa-user-plus me-2"></i>Add New Employee
                        </a>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#assignEmployeeModal">
                            <i class="fas fa-user-plus me-2"></i>Assign Existing Employee
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Team Statistics -->
    <div class="row mt-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <i class="fas fa-users fa-2x mb-2"></i>
                    <h4>{{ $employees->count() }}</h4>
                    <p class="mb-0">Total Team Members</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <i class="fas fa-user-check fa-2x mb-2"></i>
                    <h4>{{ $employees->where('status', 'active')->count() }}</h4>
                    <p class="mb-0">Active Members</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <i class="fas fa-user-tie fa-2x mb-2"></i>
                    <h4>{{ $employees->whereHas('roles', function($q) { $q->where('name', 'Accounting Employee'); })->count() }}</h4>
                    <p class="mb-0">Employees</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body text-center">
                    <i class="fas fa-user-graduate fa-2x mb-2"></i>
                    <h4>{{ $employees->whereHas('roles', function($q) { $q->where('name', 'Accounting Assistant'); })->count() }}</h4>
                    <p class="mb-0">Assistants</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 