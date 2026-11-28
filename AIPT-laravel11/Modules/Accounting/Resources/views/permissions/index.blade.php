@extends('accounting::layouts.app')

@section('title', 'Permission Management')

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
                                <h4 class="mb-0">{{ $permissionStats['total_roles'] }}</h4>
                                <small>Accounting Roles</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-users-cog fa-2x"></i>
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
                                <h4 class="mb-0">{{ $permissionStats['total_permissions'] }}</h4>
                                <small>Total Permissions</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-key fa-2x"></i>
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
                                <h4 class="mb-0">{{ $permissionStats['total_users'] }}</h4>
                                <small>Active Users</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-user-check fa-2x"></i>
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
                                <h4 class="mb-0">{{ count($permissionStats['permissions_by_module']) }}</h4>
                                <small>Permission Modules</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-cubes fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <a href="{{ route('accounting.permissions.roles') }}" class="btn btn-primary btn-lg w-100 mb-3">
                                    <i class="fas fa-users-cog me-2"></i>
                                    <strong>Manage Roles</strong><br>
                                    <small>Create and edit role permissions</small>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="{{ route('accounting.permissions.users') }}" class="btn btn-success btn-lg w-100 mb-3">
                                    <i class="fas fa-user-edit me-2"></i>
                                    <strong>Manage Users</strong><br>
                                    <small>Assign roles to users</small>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="{{ route('accounting.permissions.analytics') }}" class="btn btn-info btn-lg w-100 mb-3">
                                    <i class="fas fa-chart-bar me-2"></i>
                                    <strong>Analytics</strong><br>
                                    <small>View permission statistics</small>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="{{ route('accounting.permissions.audit') }}" class="btn btn-warning btn-lg w-100 mb-3">
                                    <i class="fas fa-history me-2"></i>
                                    <strong>Audit Log</strong><br>
                                    <small>View permission changes</small>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Permission Modules Overview -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-cubes me-2"></i>Permission Modules
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Module</th>
                                        <th>Permissions</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($permissionStats['permissions_by_module'] as $module => $permissions)
                                        <tr>
                                            <td>
                                                <strong>{{ ucfirst($module) }}</strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary">{{ $permissions->count() }}</span>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-info" onclick="viewModulePermissions('{{ $module }}')">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-users me-2"></i>Role Overview
                        </h5>
                    </div>
                    <div class="card-body">
                        @foreach($roles as $role)
                            <div class="d-flex justify-content-between align-items-center mb-3 p-2 border rounded">
                                <div>
                                    <strong>{{ $role->name }}</strong><br>
                                    <small class="text-muted">{{ $role->permissions->count() }} permissions</small>
                                </div>
                                <div>
                                    <a href="{{ route('accounting.permissions.roles') }}#role-{{ $role->id }}" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-user-clock me-2"></i>Recent Users
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Roles</th>
                                        <th>Permissions</th>
                                        <th>Last Activity</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($users->take(10) as $user)
                                        <tr>
                                            <td>
                                                <strong>{{ $user->name }}</strong><br>
                                                <small class="text-muted">{{ $user->email }}</small>
                                            </td>
                                            <td>
                                                @foreach($user->roles as $role)
                                                    <span class="badge bg-primary">{{ $role->name }}</span>
                                                @endforeach
                                            </td>
                                            <td>
                                                <span class="badge bg-success">{{ $user->permissions->count() }}</span>
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $user->updated_at->diffForHumans() }}</small>
                                            </td>
                                            <td>
                                                <a href="{{ route('accounting.permissions.users') }}#user-{{ $user->id }}" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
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
    </div>
</div>

<!-- Module Permissions Modal -->
<div class="modal fade" id="modulePermissionsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Module Permissions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modulePermissionsContent">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function viewModulePermissions(module) {
    const permissions = @json($permissions);
    const modulePermissions = permissions.filter(p => p.name.includes(module));
    
    let content = `
        <h6>${module.charAt(0).toUpperCase() + module.slice(1)} Permissions</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Permission</th>
                        <th>Description</th>
                        <th>Roles</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    modulePermissions.forEach(permission => {
        content += `
            <tr>
                <td><code>${permission.name}</code></td>
                <td>${getPermissionDescription(permission.name)}</td>
                <td>
                    <span class="badge bg-info">${getRolesWithPermission(permission.name)}</span>
                </td>
            </tr>
        `;
    });
    
    content += `
                </tbody>
            </table>
        </div>
    `;
    
    document.getElementById('modulePermissionsContent').innerHTML = content;
    const modal = new bootstrap.Modal(document.getElementById('modulePermissionsModal'));
    modal.show();
}

function getPermissionDescription(permissionName) {
    const descriptions = {
        'accounting-dashboard-view': 'View accounting dashboard',
        'accounting-clients-list': 'List all clients',
        'accounting-clients-create': 'Create new clients',
        'accounting-clients-edit': 'Edit existing clients',
        'accounting-clients-delete': 'Delete clients',
        'accounting-invoices-list': 'List all invoices',
        'accounting-invoices-create': 'Create new invoices',
        'accounting-invoices-edit': 'Edit existing invoices',
        'accounting-payments-list': 'List all payments',
        'accounting-payments-create': 'Create new payments',
        'accounting-audit-view': 'View audit logs',
        'accounting-users-assign-roles': 'Assign roles to users'
    };
    
    return descriptions[permissionName] || 'Permission for accounting module';
}

function getRolesWithPermission(permissionName) {
    const roles = @json($roles);
    const rolesWithPermission = roles.filter(role => 
        role.permissions.some(p => p.name === permissionName)
    );
    return rolesWithPermission.length;
}
</script>
@endpush 