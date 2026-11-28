@extends('accounting::layouts.app')

@section('title', 'Employee Permission Management')

@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="mb-0">{{ $totalEmployees }}</h4>
                                <small>Total Employees</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-users fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="mb-0">{{ $activeEmployees }}</h4>
                                <small>Active Employees</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-user-check fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="mb-0">{{ $totalRoles }}</h4>
                                <small>Available Roles</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-user-tag fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="mb-0">{{ $pendingApprovals }}</h4>
                                <small>Pending Approvals</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-clock fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Employee Management Tabs -->
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" id="employeeTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="employees-tab" data-bs-toggle="tab" data-bs-target="#employees" type="button" role="tab">
                            <i class="fas fa-users me-2"></i>All Employees
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="roles-tab" data-bs-toggle="tab" data-bs-target="#roles" type="button" role="tab">
                            <i class="fas fa-user-tag me-2"></i>Role Management
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="permissions-tab" data-bs-toggle="tab" data-bs-target="#permissions" type="button" role="tab">
                            <i class="fas fa-key me-2"></i>Permission Matrix
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="requests-tab" data-bs-toggle="tab" data-bs-target="#requests" type="button" role="tab">
                            <i class="fas fa-bell me-2"></i>Access Requests
                        </button>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="employeeTabsContent">
                    <!-- All Employees Tab -->
                    <div class="tab-pane fade show active" id="employees" role="tabpanel">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="employeeSearch" placeholder="Search employees...">
                                    <button class="btn btn-outline-secondary" type="button">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                                    <i class="fas fa-plus me-2"></i>Add Employee
                                </button>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Current Roles</th>
                                        <th>Status</th>
                                        <th>Last Active</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($employees as $employee)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3">
                                                    {{ strtoupper(substr($employee->name, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $employee->name }}</h6>
                                                    <small class="text-muted">{{ $employee->email }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $employee->department->department_name ?? 'N/A' }}</td>
                                        <td>
                                            @foreach($employee->roles as $role)
                                                <span class="badge bg-info me-1">{{ $role->name }}</span>
                                            @endforeach
                                        </td>
                                        <td>
                                            <span class="badge {{ $employee->status ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $employee->status ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>{{ $employee->last_login_at ? $employee->last_login_at->diffForHumans() : 'Never' }}</td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button class="btn btn-sm btn-outline-primary" onclick="editEmployee({{ $employee->id }})">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-secondary" onclick="manageRoles({{ $employee->id }})">
                                                    <i class="fas fa-user-tag"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-info" onclick="viewActivity({{ $employee->id }})">
                                                    <i class="fas fa-chart-line"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-center">
                            {{ $employees->links() }}
                        </div>
                    </div>

                    <!-- Role Management Tab -->
                    <div class="tab-pane fade" id="roles" role="tabpanel">
                        <div class="row">
                            <div class="col-md-8">
                                <h5>Available Roles</h5>
                                <div class="row">
                                    @foreach($roles as $role)
                                    <div class="col-md-6 mb-3">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="card-title">{{ $role->name }}</h6>
                                                        <p class="card-text text-muted">
                                                            {{ $role->users_count ?? 0 }} users assigned
                                                        </p>
                                                        <small class="text-muted">
                                                            {{ $role->permissions_count ?? 0 }} permissions
                                                        </small>
                                                    </div>
                                                    <div class="btn-group" role="group">
                                                        <button class="btn btn-sm btn-outline-primary" onclick="editRole({{ $role->id }})">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-info" onclick="viewRoleDetails({{ $role->id }})">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="mb-0">Quick Actions</h6>
                                    </div>
                                    <div class="card-body">
                                        <button class="btn btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                                            <i class="fas fa-plus me-2"></i>Create New Role
                                        </button>
                                        <button class="btn btn-outline-secondary w-100 mb-2">
                                            <i class="fas fa-download me-2"></i>Export Role Matrix
                                        </button>
                                        <button class="btn btn-outline-info w-100">
                                            <i class="fas fa-chart-bar me-2"></i>Role Analytics
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Permission Matrix Tab -->
                    <div class="tab-pane fade" id="permissions" role="tabpanel">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h5>Permission Matrix</h5>
                                <p class="text-muted">View and manage permissions across all roles</p>
                            </div>
                            <div class="col-md-6 text-end">
                                <button class="btn btn-primary" onclick="exportPermissionMatrix()">
                                    <i class="fas fa-download me-2"></i>Export Matrix
                                </button>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Permission</th>
                                        @foreach($roles as $role)
                                        <th class="text-center">{{ $role->name }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($permissions as $permission)
                                    <tr>
                                        <td>
                                            <small class="text-muted">{{ $permission->name }}</small>
                                        </td>
                                        @foreach($roles as $role)
                                        <td class="text-center">
                                            <input type="checkbox" 
                                                   class="form-check-input permission-checkbox" 
                                                   data-role="{{ $role->id }}" 
                                                   data-permission="{{ $permission->id }}"
                                                   {{ $role->hasPermissionTo($permission) ? 'checked' : '' }}
                                                   onchange="updatePermission({{ $role->id }}, {{ $permission->id }}, this.checked)">
                                        </td>
                                        @endforeach
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Access Requests Tab -->
                    <div class="tab-pane fade" id="requests" role="tabpanel">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h5>Access Requests</h5>
                                <p class="text-muted">Review and approve employee access requests</p>
                            </div>
                            <div class="col-md-6 text-end">
                                <button class="btn btn-outline-secondary">
                                    <i class="fas fa-filter me-2"></i>Filter Requests
                                </button>
                            </div>
                        </div>
                        
                        <div class="row">
                            @foreach($accessRequests as $request)
                            <div class="col-md-6 mb-3">
                                <div class="card border-{{ $request->status == 'pending' ? 'warning' : ($request->status == 'approved' ? 'success' : 'danger') }}">
                                    <div class="card-header">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0">{{ $request->employee_name }}</h6>
                                            <span class="badge bg-{{ $request->status == 'pending' ? 'warning' : ($request->status == 'approved' ? 'success' : 'danger') }}">
                                                {{ ucfirst($request->status) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-2"><strong>Request:</strong> {{ $request->request_type }}</p>
                                        <p class="mb-2"><strong>Reason:</strong> {{ $request->reason }}</p>
                                        <p class="mb-2"><strong>Requested:</strong> {{ $request->created_at->format('M d, Y H:i') }}</p>
                                        
                                        @if($request->status == 'pending')
                                        <div class="btn-group w-100" role="group">
                                            <button class="btn btn-success" onclick="approveRequest({{ $request->id }})">
                                                <i class="fas fa-check me-2"></i>Approve
                                            </button>
                                            <button class="btn btn-danger" onclick="rejectRequest({{ $request->id }})">
                                                <i class="fas fa-times me-2"></i>Reject
                                            </button>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Employee Modal -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Employee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addEmployeeForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Department</label>
                                <select class="form-select select2" name="department_id" style="width:100%" required>
                                    <option value="">Select Department</option>
                                    @foreach($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->department_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Initial Role</label>
                                <select class="form-select select2" name="role_id" style="width:100%">
                                    <option value="">Select Role</option>
                                    @foreach($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Employee search functionality
document.getElementById('employeeSearch').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#employees tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Permission update function
function updatePermission(roleId, permissionId, isChecked) {
    fetch(`/accounting/permissions/roles/${roleId}/permissions`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            permissions: isChecked ? [permissionId] : []
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Permission updated successfully', 'success');
        } else {
            showNotification('Failed to update permission', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

// Employee management functions
function editEmployee(employeeId) {
    // Implement employee editing functionality
    console.log('Edit employee:', employeeId);
}

function manageRoles(employeeId) {
    // Implement role management functionality
    console.log('Manage roles for employee:', employeeId);
}

function viewActivity(employeeId) {
    // Implement activity viewing functionality
    console.log('View activity for employee:', employeeId);
}

// Role management functions
function editRole(roleId) {
    // Implement role editing functionality
    console.log('Edit role:', roleId);
}

function viewRoleDetails(roleId) {
    // Implement role details viewing functionality
    console.log('View role details:', roleId);
}

// Access request functions
function approveRequest(requestId) {
    // Implement request approval functionality
    console.log('Approve request:', requestId);
}

function rejectRequest(requestId) {
    // Implement request rejection functionality
    console.log('Reject request:', requestId);
}

// Export functions
function exportPermissionMatrix() {
    // Implement permission matrix export functionality
    console.log('Export permission matrix');
}

// Notification function
function showNotification(message, type) {
    // Implement notification system
    console.log(`${type}: ${message}`);
}

// Form submission
document.getElementById('addEmployeeForm').addEventListener('submit', function(e) {
    e.preventDefault();
    // Implement form submission functionality
    console.log('Add employee form submitted');
});
</script>
@endpush 