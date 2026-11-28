@extends('accounting::layouts.app')

@section('title', 'User Management')

@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- User List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-users me-2"></i>Manage Users
                </h5>
            </div>
            <div class="card-body">
                @if($users->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Department</th>
                                    <th>Current Roles</th>
                                    <th>Permissions</th>
                                    <th>Last Activity</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $user)
                                    <tr id="user-{{ $user->id }}">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-3">
                                                    <i class="fas fa-user-circle fa-2x text-muted"></i>
                                                </div>
                                                <div>
                                                    <strong>{{ $user->name }}</strong><br>
                                                    <small class="text-muted">{{ $user->email }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if($user->department)
                                                <span class="badge bg-info">{{ $user->department->department_name }}</span>
                                            @else
                                                <span class="text-muted">No Department</span>
                                            @endif
                                        </td>
                                        <td>
                                            @foreach($user->roles as $role)
                                                <span class="badge bg-primary">{{ $role->name }}</span>
                                            @endforeach
                                            @if($user->roles->count() == 0)
                                                <span class="text-muted">No Roles</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-success">{{ $user->permissions->count() }}</span>
                                            <small class="text-muted">permissions</small>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ $user->updated_at->diffForHumans() }}</small>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="editUserRoles({{ $user->id }}, '{{ $user->name }}')">
                                                <i class="fas fa-edit"></i> Edit Roles
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-4">
                        {{ $users->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Users Found</h5>
                        <p class="text-muted">No users with accounting roles found.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Edit User Roles Modal -->
<div class="modal fade" id="editUserRolesModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit User Roles</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST" id="updateUserRolesForm">
                    @csrf
                    @method('PUT')
                    
                    <div class="mb-3">
                        <label class="form-label">User</label>
                        <input type="text" id="userName" class="form-control" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Assign Roles</label>
                        <div class="row">
                            @foreach($roles as $role)
                                <div class="col-md-6 mb-2">
                                    <div class="form-check">
                                        <input type="checkbox" 
                                               name="roles[]" 
                                               value="{{ $role->id }}"
                                               id="role_{{ $role->id }}"
                                               class="form-check-input">
                                        <label for="role_{{ $role->id }}" class="form-check-label">
                                            <strong>{{ $role->name }}</strong><br>
                                            <small class="text-muted">{{ $role->permissions->count() }} permissions</small>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Role Descriptions</label>
                        <div class="row">
                            @foreach($roles as $role)
                                <div class="col-md-6 mb-2">
                                    <div class="card">
                                        <div class="card-body p-2">
                                            <h6 class="mb-1">{{ $role->name }}</h6>
                                            <small class="text-muted">
                                                @if($role->name == 'Accounting Manager')
                                                    Full access to all accounting features, can manage users and view audit logs.
                                                @elseif($role->name == 'Accounting Assistant')
                                                    High access to clients, invoices, payments, statements. Cannot access audit logs.
                                                @elseif($role->name == 'Accountant')
                                                    Standard access to core accounting features with calculations and conversions.
                                                @elseif($role->name == 'Billing Specialist')
                                                    Focused on invoice and payment management with limited access to other features.
                                                @elseif($role->name == 'Accounting Viewer')
                                                    Read-only access to accounting data, cannot create, edit, or delete records.
                                                @else
                                                    Custom role with specific permissions.
                                                @endif
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="updateUserRolesForm" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Roles
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function editUserRoles(userId, userName) {
    // Set the form action
    document.getElementById('updateUserRolesForm').action = `{{ route('accounting.permissions.users.roles', '__ID__') }}`.replace('__ID__', userId);
    
    // Set the user name
    document.getElementById('userName').value = userName;
    
    // Get current user roles and check the appropriate checkboxes
    fetch(`/accounting/permissions/users/${userId}/roles`)
        .then(response => response.json())
        .then(data => {
            // Uncheck all checkboxes first
            document.querySelectorAll('input[name="roles[]"]').forEach(checkbox => {
                checkbox.checked = false;
            });
            
            // Check the user's current roles
            data.roles.forEach(role => {
                const checkbox = document.getElementById(`role_${role.id}`);
                if (checkbox) {
                    checkbox.checked = true;
                }
            });
        })
        .catch(error => {
            console.error('Error fetching user roles:', error);
        });
    
    const modal = new bootstrap.Modal(document.getElementById('editUserRolesModal'));
    modal.show();
}

// Add route for fetching user roles
document.addEventListener('DOMContentLoaded', function() {
    // Add the route for fetching user roles
    if (!window.accountingRoutes) {
        window.accountingRoutes = {};
    }
    window.accountingRoutes.getUserRoles = (userId) => `/accounting/permissions/users/${userId}/roles`;
});
</script>
@endpush 