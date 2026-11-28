<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $created = [];
        foreach (['poa-action-create', 'poa-action-delete'] as $name) {
            $created[] = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $sourceIds = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['poa-action-edit', 'poa-admin-manage'])
            ->pluck('id');

        $roleIds = DB::table('role_has_permissions')
            ->whereIn('permission_id', $sourceIds)
            ->distinct()
            ->pluck('role_id');

        foreach (Role::query()->whereIn('id', $roleIds)->get() as $role) {
            $role->givePermissionTo($created);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['poa-action-create', 'poa-action-delete'])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
