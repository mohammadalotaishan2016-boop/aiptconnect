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

        $verify = Permission::firstOrCreate([
            'name' => 'poa-document-verify',
            'guard_name' => 'web',
        ]);

        $sourceIds = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', [
                'poa-document-view',
                'poa-document-view-all',
                'poa-document-sign',
            ])
            ->pluck('id');

        $roleIds = DB::table('role_has_permissions')
            ->whereIn('permission_id', $sourceIds)
            ->distinct()
            ->pluck('role_id');

        foreach (Role::query()->whereIn('id', $roleIds)->get() as $role) {
            if (! $role->hasPermissionTo($verify)) {
                $role->givePermissionTo($verify);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('name', 'poa-document-verify')
            ->where('guard_name', 'web')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
