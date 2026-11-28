<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Grants every POA permission to every role.
 *
 * php artisan db:seed --class=Modules\\POA\\Database\\Seeders\\POAModulePermissionsSeeder
 */
class POAModulePermissionsSeeder extends Seeder
{
    public function run(): void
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

        $roles = Role::query()->where('guard_name', 'web')->orderBy('id')->get();
        $granted = 0;

        foreach ($roles as $role) {
            $missing = $permissions->reject(
                fn (Permission $permission) => $role->hasPermissionTo($permission)
            );

            if ($missing->isEmpty()) {
                $this->command?->line("  - {$role->name} already has all {$permissions->count()} POA permissions");
                continue;
            }

            $role->givePermissionTo($missing);
            $granted++;
            $this->command?->info("  ✓ {$role->name} (+{$missing->count()})");
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info("All {$permissions->count()} POA permissions granted to {$granted} of {$roles->count()} roles.");
    }
}
