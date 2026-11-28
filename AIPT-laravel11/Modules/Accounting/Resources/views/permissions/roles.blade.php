@extends('accounting::layouts.app')

@section('title', 'Role Management')

@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Create New Role -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-plus me-2"></i>Create New Role
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('accounting.permissions.roles.create') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="name" class="form-label">Role Name</label>
                                <input type="text" name="name" id="name" class="form-control" 
                                       placeholder="e.g., Accounting Specialist" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="description" class="form-label">Description</label>
                                <input type="text" name="description" id="description" class="form-control" 
                                       placeholder="Brief description of the role">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-plus me-2"></i>Create Role
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Existing Roles -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-users-cog me-2"></i>Manage Roles
                </h5>
            </div>
            <div class="card-body">
                @foreach($roles as $role)
                    <div class="role-card mb-4" id="role-{{ $role->id }}">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">
                                        <i class="fas fa-user-tag me-2"></i>{{ $role->name }}
                                    </h6>
                                    <small class="text-muted">{{ $role->permissions->count() }} permissions assigned</small>
                                </div>
                                <div>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            onclick="deleteRole({{ $role->id }}, '{{ $role->name }}')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('accounting.permissions.roles.permissions', $role) }}">
                                    @csrf
                                    @method('PUT')
                                    
                                    <div class="row">
                                        <div class="col-md-12">
                                            <h6 class="mb-3">Permissions</h6>
                                            <div class="row">
                                                @foreach($allPermissions->groupBy(function($permission) {
                                                    return explode('-', $permission->name)[1] ?? 'other';
                                                }) as $module => $modulePermissions)
                                                    <div class="col-md-4 mb-3">
                                                        <div class="card">
                                                            <div class="card-header">
                                                                <h6 class="mb-0">{{ ucfirst($module) }}</h6>
                                                            </div>
                                                            <div class="card-body">
                                                                @foreach($modulePermissions as $permission)
                                                                    <div class="form-check">
                                                                        <input type="checkbox" 
                                                                               name="permissions[]" 
                                                                               value="{{ $permission->id }}"
                                                                               id="permission_{{ $role->id }}_{{ $permission->id }}"
                                                                               class="form-check-input"
                                                                               {{ $role->hasPermissionTo($permission) ? 'checked' : '' }}>
                                                                        <label for="permission_{{ $role->id }}_{{ $permission->id }}" 
                                                                               class="form-check-label">
                                                                            <small>{{ $permission->name }}</small>
                                                                        </label>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mt-3">
                                        <div class="col-md-12">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Update Permissions
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Delete Role Modal -->
<div class="modal fade" id="deleteRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the role "<strong id="roleNameToDelete"></strong>"?</p>
                <p class="text-danger"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteRoleForm" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete Role</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function deleteRole(roleId, roleName) {
    document.getElementById('roleNameToDelete').textContent = roleName;
    document.getElementById('deleteRoleForm').action = `{{ route('accounting.permissions.roles.delete', '__ID__') }}`.replace('__ID__', roleId);
    
    const modal = new bootstrap.Modal(document.getElementById('deleteRoleModal'));
    modal.show();
}

// Auto-save functionality
document.addEventListener('DOMContentLoaded', function() {
    const checkboxes = document.querySelectorAll('input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const form = this.closest('form');
            if (form) {
                // Add visual feedback
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating...';
                    submitBtn.disabled = true;
                }
            }
        });
    });
});
</script>
@endpush 