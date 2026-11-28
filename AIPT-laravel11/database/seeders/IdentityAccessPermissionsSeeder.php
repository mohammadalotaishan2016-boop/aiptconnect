<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class IdentityAccessPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'access-to-applicants' => 'See real applicant names (otherwise codes are shown)',
            'access-to-associates' => 'See real associate names (otherwise codes are shown)',
            'access-to-clients' => 'See real client names (otherwise codes are shown)',
        ];

        foreach ($permissions as $name => $description) {
            Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web']
            );
            $this->command?->info("Permission ready: {$name}");
            Log::info('IdentityAccessPermissionsSeeder: ' . $name);
        }

        $managerRoleNames = [
            'SuperAdmin', 'super-admin', 'Super Admin', 'Admin', 'admin',
            'manager', 'TradeMarks Manager', 'Trademarks Manager',
        ];

        $roles = Role::query()
            ->whereIn('name', $managerRoleNames)
            ->orWhere('id', 1)
            ->orWhere('id', 2)
            ->get()
            ->unique('id');

        foreach ($roles as $role) {
            $role->givePermissionTo(array_keys($permissions));
            $this->command?->info("Granted identity access to role: {$role->name}");
        }
    }
}
