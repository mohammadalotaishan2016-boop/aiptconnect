<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Modules\Accounting\Services\AuditLogService;
use Illuminate\Support\Facades\Hash;

class PermissionController extends Controller
{
    /**
     * Spatie permissions (see AccountingSpatiePermissionsSeeder).
     */
    public function __construct()
    {
        $this->middleware('permission:accounting.permissions.console.view', ['only' => ['index']]);
        $this->middleware(
            'permission:accounting.permissions.roles.manage',
            ['only' => ['roles', 'createRole', 'updateRolePermissions', 'deleteRole']]
        );
        $this->middleware(
            'permission:accounting.permissions.users.manage',
            ['only' => ['users', 'updateUserRoles']]
        );
        $this->middleware('permission:accounting.permissions.analytics.view', ['only' => ['analytics']]);
        $this->middleware('permission:accounting.permissions.audit.view', ['only' => ['audit']]);
        $this->middleware('permission:accounting.permissions.employee-directory.view', ['only' => ['employeeManagement']]);
        $this->middleware('permission:accounting.permissions.employee-directory.create', ['only' => ['createEmployee']]);
        $this->middleware('permission:accounting.permissions.employees.roles-update', ['only' => ['updateEmployeeRoles']]);
        $this->middleware(
            'permission:accounting.permissions.access-requests.manage',
            ['only' => ['approveAccessRequest', 'rejectAccessRequest']]
        );
    }

    /**
     * Display the permission management dashboard
     */
    public function index(): View
    {
        $roles = Role::where('name', 'like', 'Accounting%')->get();
        $permissions = Permission::where('name', 'like', 'accounting%')->get();
        $users = User::whereHas('roles', function($query) {
            $query->where('name', 'like', 'Accounting%');
        })->with('roles')->get();

        // Get permission statistics
        $permissionStats = [
            'total_roles' => $roles->count(),
            'total_permissions' => $permissions->count(),
            'total_users' => $users->count(),
            'permissions_by_module' => $permissions->groupBy(function($permission) {
                return explode('-', $permission->name)[1] ?? 'other';
            })
        ];

        // Log the view action
        AuditLogService::logView('permissions', null, null, 'Viewed permission management dashboard');

        return view('accounting::permissions.index', compact('roles', 'permissions', 'users', 'permissionStats'));
    }

    /**
     * Display role management
     */
    public function roles(): View
    {
        $roles = Role::where('name', 'like', 'Accounting%')->with('permissions')->get();
        $allPermissions = Permission::where('name', 'like', 'accounting%')->get();

        return view('accounting::permissions.roles', compact('roles', 'allPermissions'));
    }

    /**
     * Update role permissions
     */
    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        $request->validate([
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id'
        ]);

        $oldPermissions = $role->permissions->pluck('name')->toArray();

        $role->syncPermissions(
            Permission::whereIn('id', $request->permissions ?? [])->get()
        );
        
        $newPermissions = $role->permissions->pluck('name')->toArray();

        // Log the permission update
        AuditLogService::logUpdate(
            'permissions',
            'Role',
            $role->id,
            "Updated permissions for role: {$role->name}",
            ['old_permissions' => $oldPermissions],
            ['new_permissions' => $newPermissions]
        );

        return redirect()->route('accounting.permissions.roles')
            ->with('success', "Permissions updated for role: {$role->name}");
    }

    /**
     * Display user management
     */
    public function users(): View
    {
        $users = User::whereHas('roles', function($query) {
            $query->where('name', 'like', 'Accounting%');
        })->with(['roles', 'permissions'])->paginate(15);

        $roles = Role::where('name', 'like', 'Accounting%')->get();

        return view('accounting::permissions.users', compact('users', 'roles'));
    }

    /**
     * Update user roles
     */
    public function updateUserRoles(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'roles' => 'array',
            'roles.*' => 'exists:roles,id'
        ]);

        $oldRoles = $user->roles->pluck('name')->toArray();

        $user->syncRoles(
            Role::whereIn('id', $request->roles ?? [])->get()
        );

        $newRoles = $user->roles->pluck('name')->toArray();

        // Log the role update
        AuditLogService::logUpdate(
            'permissions',
            'User',
            $user->id,
            "Updated roles for user: {$user->name}",
            ['old_roles' => $oldRoles],
            ['new_roles' => $newRoles]
        );

        return redirect()->route('accounting.permissions.users')
            ->with('success', "Roles updated for user: {$user->name}");
    }

    /**
     * Display permission analytics
     */
    public function analytics(): View
    {
        $roles = Role::where('name', 'like', 'Accounting%')->with('permissions')->get();
        $permissions = Permission::where('name', 'like', 'accounting%')->get();
        $users = User::whereHas('roles', function($query) {
            $query->where('name', 'like', 'Accounting%');
        })->with(['roles', 'permissions'])->get();

        // Calculate analytics
        $analytics = [
            'roles_count' => $roles->count(),
            'permissions_count' => $permissions->count(),
            'users_count' => $users->count(),
            'permissions_by_module' => $permissions->groupBy(function($permission) {
                $parts = explode('-', $permission->name);
                return $parts[1] ?? 'other';
            })->map->count(),
            'users_by_role' => $users->groupBy(function($user) {
                return $user->roles->first()->name ?? 'No Role';
            })->map->count(),
            'most_used_permissions' => $permissions->map(function($permission) use ($roles) {
                return [
                    'name' => $permission->name,
                    'count' => $roles->filter(function($role) use ($permission) {
                        return $role->hasPermissionTo($permission);
                    })->count()
                ];
            })->sortByDesc('count')->take(10)
        ];

        return view('accounting::permissions.analytics', compact('analytics', 'roles', 'permissions', 'users'));
    }

    /**
     * Display audit logs for permissions
     */
    public function audit(): View
    {
        $auditLogs = \Modules\Accounting\Services\AuditLogService::getLogs([
            'module' => 'permissions',
            'per_page' => 20
        ]);

        return view('accounting::permissions.audit', compact('auditLogs'));
    }

    /**
     * Create a new role
     */
    public function createRole(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'description' => 'nullable|string|max:500',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id'
        ]);

        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'web'
        ]);

        if ($request->permissions) {
            $role->syncPermissions(
                Permission::whereIn('id', $request->permissions)->get()
            );
        }

        // Log the role creation
        AuditLogService::logCreate(
            'permissions',
            'Role',
            $role->id,
            "Created new role: {$role->name}",
            [
                'name' => $role->name,
                'description' => $request->description,
                'permissions_count' => count($request->permissions ?? [])
            ]
        );

        return redirect()->route('accounting.permissions.roles')
            ->with('success', "Role created: {$role->name}");
    }

    /**
     * Delete a role
     */
    public function deleteRole(Role $role): RedirectResponse
    {
        $roleName = $role->name;
        $roleId = $role->id;

        // Log before deletion
        AuditLogService::logDelete(
            'permissions',
            'Role',
            $roleId,
            "Deleted role: {$roleName}",
            [
                'name' => $roleName,
                'permissions_count' => $role->permissions->count(),
                'users_count' => $role->users->count()
            ]
        );

        $role->delete();

        return redirect()->route('accounting.permissions.roles')
            ->with('success', "Role deleted: {$roleName}");
    }

    /**
     * Display employee management interface
     */
    public function employeeManagement(): View
    {
        // Get all employees with their roles and departments
        $employees = User::with(['roles', 'department'])->paginate(15);
        
        // Get all roles for the accounting module
        $roles = Role::where('name', 'like', 'Accounting%')->with(['permissions', 'users'])->get();
        
        // Get all permissions for the accounting module
        $permissions = Permission::where('name', 'like', 'accounting%')->get();
        
        // Get all departments
        $departments = \App\Models\Department::all();
        
        // Calculate statistics
        $totalEmployees = User::count();
        $activeEmployees = User::where('status', true)->count();
        $totalRoles = $roles->count();
        $pendingApprovals = 0; // This would come from access requests table
        
        // Mock access requests for demonstration
        $accessRequests = collect([
            (object) [
                'id' => 1,
                'employee_name' => 'John Doe',
                'request_type' => 'Invoice Creation Access',
                'reason' => 'Need to create invoices for new clients',
                'status' => 'pending',
                'created_at' => now()->subDays(2)
            ],
            (object) [
                'id' => 2,
                'employee_name' => 'Jane Smith',
                'request_type' => 'Payment Management Access',
                'reason' => 'Assigned to handle payment processing',
                'status' => 'approved',
                'created_at' => now()->subDays(5)
            ],
            (object) [
                'id' => 3,
                'employee_name' => 'Mike Johnson',
                'request_type' => 'Audit Log Access',
                'reason' => 'Manager needs to review audit logs',
                'status' => 'rejected',
                'created_at' => now()->subDays(1)
            ]
        ]);

        // Log the view action
        AuditLogService::logView('permissions', 'EmployeeManagement', null, 'Viewed employee management dashboard');

        return view('accounting::permissions.employee-management', compact(
            'employees',
            'roles',
            'permissions',
            'departments',
            'totalEmployees',
            'activeEmployees',
            'totalRoles',
            'pendingApprovals',
            'accessRequests'
        ));
    }

    /**
     * Create a new employee
     */
    public function createEmployee(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'department_id' => 'required|exists:departments,id',
            'role_id' => 'nullable|exists:roles,id',
            'notes' => 'nullable|string|max:500'
        ]);

        // Create the user
        $user = User::create([
            'name' => $request->name,
            'username' => strtolower(str_replace(' ', '_', $request->name)),
            'gender' => 'Male', // Default gender
            'email' => $request->email,
            'password' => Hash::make('password123'), // Default password
            'department_id' => $request->department_id,
            'status' => true,
            'login_status' => false,
        ]);

        // Assign role if provided
        if ($request->role_id) {
            $role = Role::find($request->role_id);
            $user->assignRole($role);
        }

        // Log the employee creation
        AuditLogService::logCreate(
            'permissions',
            'Employee',
            $user->id,
            "Created new employee: {$user->name}",
            [
                'name' => $user->name,
                'email' => $user->email,
                'department_id' => $user->department_id,
                'role_id' => $request->role_id,
                'notes' => $request->notes
            ]
        );

        return redirect()->route('accounting.permissions.employee-management')
            ->with('success', "Employee created successfully: {$user->name}");
    }

    /**
     * Update employee roles
     */
    public function updateEmployeeRoles(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'roles' => 'array',
            'roles.*' => 'exists:roles,id'
        ]);

        $oldRoles = $user->roles->pluck('name')->toArray();

        $user->syncRoles(
            Role::whereIn('id', $request->roles ?? [])->get()
        );

        $newRoles = $user->roles->pluck('name')->toArray();

        // Log the role update
        AuditLogService::logUpdate(
            'permissions',
            'Employee',
            $user->id,
            "Updated roles for employee: {$user->name}",
            ['old_roles' => $oldRoles],
            ['new_roles' => $newRoles]
        );

        return redirect()->route('accounting.permissions.employee-management')
            ->with('success', "Roles updated for employee: {$user->name}");
    }

    /**
     * Approve access request
     */
    public function approveAccessRequest(Request $request, $requestId): RedirectResponse
    {
        // This would typically update an access requests table
        // For now, we'll just log the action
        
        AuditLogService::log('approve', 'AccessRequest', $requestId, "Approved access request: {$requestId}");

        return redirect()->route('accounting.permissions.employee-management')
            ->with('success', "Access request approved successfully");
    }

    /**
     * Reject access request
     */
    public function rejectAccessRequest(Request $request, $requestId): RedirectResponse
    {
        // This would typically update an access requests table
        // For now, we'll just log the action
        
        AuditLogService::log('reject', 'AccessRequest', $requestId, "Rejected access request: {$requestId}");

        return redirect()->route('accounting.permissions.employee-management')
            ->with('success', "Access request rejected successfully");
    }
} 