<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PermissionPageLocator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserPersonalPermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $users = User::query()
            ->where('manger_id', auth()->id())
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'status']);

        return view('my-team.index', ['users' => $users]);
    }

    public function show(int $id)
    {
        [$user, $role] = $this->personalRoleForManager($id);
        $allowedIds = $this->assignablePermissionIds(auth()->user());

        $permissions = $allowedIds === []
            ? collect()
            : Permission::query()->whereIn('id', $allowedIds)->orderBy('name')->get();

        return view('my-team.permissions', [
            'user' => $user,
            'role' => $role,
            'permissions' => $permissions,
            'selectedPermissionIds' => $role->permissions()->whereIn('permissions.id', $allowedIds)->pluck('permissions.id')->all(),
            'permissionPages' => (new PermissionPageLocator())->pagesFor($permissions->pluck('name')),
        ]);
    }

    public function update(Request $request, int $id)
    {
        [$user, $role] = $this->personalRoleForManager($id);
        $allowedIds = $this->assignablePermissionIds(auth()->user());

        $validated = $request->validate([
            'permission' => ['nullable', 'array'],
            'permission.*' => ['integer', 'exists:permissions,id'],
        ]);

        $submitted = collect($validated['permission'] ?? [])->map(fn ($permissionId) => (int) $permissionId)->unique()->values();
        if ($submitted->diff($allowedIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'permission' => 'You can only assign permissions you already have.',
            ]);
        }

        $kept = $role->permissions()->whereNotIn('permissions.id', $allowedIds)->pluck('permissions.id');
        $role->syncPermissions($kept->merge($submitted)->unique()->values()->all());

        return redirect()
            ->route('my-team.permissions.show', $user->id)
            ->with('success', 'Permissions saved on '.$user->name.' ('.$user->username.').');
    }

    /**
     * @return array{0: User, 1: Role}
     */
    private function personalRoleForManager(int $id): array
    {
        $user = User::query()->find($id);
        if (! $user) {
            abort(404);
        }

        if ((int) auth()->id() !== (int) $user->manger_id) {
            abort(403);
        }

        $role = Role::query()
            ->where('name', $user->username)
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            abort(404);
        }

        return [$user, $role];
    }

    /**
     * Permissions this manager can grant: his role permissions, plus
     * permissions stored directly on his account.
     * User Management and Role Management are included only when they are on his role.
     *
     * @return array<int, int>
     */
    private function assignablePermissionIds(User $manager): array
    {
        $roleIds = DB::table('model_has_roles')
            ->where('model_type', User::class)
            ->where('model_id', $manager->id)
            ->pluck('role_id');

        if ($manager->role_id) {
            $roleIds->push((int) $manager->role_id);
        }

        $personalRoleId = Role::query()
            ->where('name', $manager->username)
            ->where('guard_name', 'web')
            ->value('id');
        if ($personalRoleId) {
            $roleIds->push((int) $personalRoleId);
        }

        $fromRoles = $roleIds->isEmpty()
            ? collect()
            : DB::table('role_has_permissions')->whereIn('role_id', $roleIds->unique()->all())->pluck('permission_id');

        $direct = DB::table('model_has_permissions')
            ->join('permissions', 'permissions.id', '=', 'model_has_permissions.permission_id')
            ->where('model_has_permissions.model_type', User::class)
            ->where('model_has_permissions.model_id', $manager->id)
            ->where('permissions.name', 'not like', 'user-%')
            ->where('permissions.name', 'not like', 'role-%')
            ->pluck('permissions.id');

        return $fromRoles->merge($direct)->map(fn ($permissionId) => (int) $permissionId)->unique()->values()->all();
    }
}
