<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    private const PAGINATION_LIMIT = 10;

    /**
     * Constructor for RoleController
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:role-list', ['only' => ['show']]);

        $this->middleware('permission:role-list|role-create|role-edit|role-delete', ['only' => ['index','store']]);
        $this->middleware('permission:role-create', ['only' => ['create','store']]);
        $this->middleware('permission:role-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:role-delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of roles.
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // Build query with search and filters
        $query = Role::withCount(['permissions', 'users']);
        
        // Search functionality
        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }
        
        // Sorting
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        
        if (in_array($sortBy, ['name', 'created_at', 'permissions_count', 'users_count'])) {
            $query->orderBy($sortBy, $sortOrder);
        }
        
        $roles = $query->get();
        
        // Get statistics
        $stats = [
            'total_roles' => Role::count(),
            'total_permissions' => Permission::count(),
            'total_users_with_roles' => DB::table('model_has_roles')->distinct('model_id')->count(),
            'roles_without_permissions' => Role::doesntHave('permissions')->count(),
        ];
        
        return view('roles.index', [
            'roles' => $roles,
            'stats' => $stats,
            'search' => $search ?? '',
            'sortBy' => $sortBy,
            'sortOrder' => $sortOrder,
            'i' => 0
        ]);
    }

    /**
     * Show the form for creating a new role.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('roles.add', [
            'permission' => Permission::all()
        ]);
    }

    /**
     * Store a newly created role in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|unique:roles,name',
            'permission' => 'required|array|min:1',
            'permission.*' => 'integer|exists:permissions,id',
        ]);

        $role = Role::create(['name' => $validatedData['name']]);
        $this->syncRolePermissions($role, $validatedData['permission']);

        return redirect()->route('roles.index')
            ->with('success', 'Role created successfully');
    }

    /**
     * Display the specified role.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $role = Role::with(['permissions', 'users'])->findOrFail($id);
        $rolePermissions = $role->permissions;

        return view('roles.show', compact('role', 'rolePermissions'));
    }

    /**
     * Show the form for editing the specified role.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $role = Role::withCount('users')->findOrFail($id);
        
        return view('roles.edit', [
            'role' => $role,
            'permission' => Permission::all(),
            'rolePermissions' => $role->permissions->pluck('id')->toArray()
        ]);
    }

    /**
     * Update the specified role in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'name' => 'required|unique:roles,name,'.$id,
            'permission' => 'required|array|min:1',
            'permission.*' => 'integer|exists:permissions,id',
        ]);

        $role = Role::findOrFail($id);
        $role->update(['name' => $validatedData['name']]);
        $this->syncRolePermissions($role, $validatedData['permission']);

        return redirect()->route('roles.index')
            ->with('success', 'Role updated successfully');
    }

    /**
     * Remove the specified role from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Role::findOrFail($id)->delete();

        return redirect()->route('roles.index')
            ->with('success', 'Role deleted successfully');
    }

    /**
     * Checkboxes submit permission ids. Spatie treats plain strings as names,
     * so "707" is looked up as a name and throws PermissionDoesNotExist.
     */
    private function syncRolePermissions(Role $role, array $permissionIds): void
    {
        $permissions = Permission::whereIn('id', $permissionIds)->get();
        $role->syncPermissions($permissions);
    }
}