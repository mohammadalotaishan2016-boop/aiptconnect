<?php

use Illuminate\Database\Migrations\Migration;
use Modules\POA\Database\Seeders\POAPermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = POAPermissionSeeder::permissionNames();

        foreach ($names as $name) {
            Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $names)
            ->get();

        foreach (Role::query()->where('guard_name', 'web')->get() as $role) {
            $missing = $permissions->reject(
                fn (Permission $permission) => $role->hasPermissionTo($permission)
            );

            if ($missing->isNotEmpty()) {
                $role->givePermissionTo($missing);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
