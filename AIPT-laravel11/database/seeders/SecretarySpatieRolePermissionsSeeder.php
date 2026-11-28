<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Secretary\Database\Seeders\SecretaryPermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Assigns secretary module permissions (secretary-* hyphen names used by Modules/Secretary)
 * to Spatie roles. Controllers use middleware('permission:...') — no Laravel Gates.
 *
 * Run after SecretaryPermissionSeeder (or ModulePermissionsSeeder):
 *   php artisan db:seed --class=SecretarySpatieRolePermissionsSeeder
 */
class SecretarySpatieRolePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->where('name', 'like', 'secretary-%')
            ->get();

        if ($permissions->isEmpty()) {
            $this->call(SecretaryPermissionSeeder::class);
            $permissions = Permission::query()
                ->where('guard_name', 'web')
                ->where('name', 'like', 'secretary-%')
                ->get();
        }

        if ($permissions->isEmpty()) {
            $this->command?->error('Still no secretary-% permissions after SecretaryPermissionSeeder.');

            return;
        }

        $roleNames = array_unique([
            'Super Admin',
            'SuperAdmin',
            'admin',
            'Admin',
            'super-admin',
            'Secretary Admin',
            'Secretary Manager',
            'Secretary Agent',
            'Secretary Viewer',
            'accounting-manager',
            'accounting-employee',
            'accounting-viewer',
            'Accountant',
        ]);

        foreach ($roleNames as $roleName) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();
            if (! $role) {
                continue;
            }
            $role->givePermissionTo($permissions);
            $this->command?->info("Secretary permissions granted to role: {$roleName}");
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command?->info('Done. Users must have one of these roles in model_has_roles (assign via admin or $user->assignRole(...)).');
    }
}
