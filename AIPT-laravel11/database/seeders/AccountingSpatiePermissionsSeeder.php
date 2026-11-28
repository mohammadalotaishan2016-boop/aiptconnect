<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Seeds Spatie permissions for accounting manager UI and the accounting permission console.
 * These are assigned only to system-admin-style roles (same pattern as other modules), not to Accounting Manager.
 * Run after ModulePermissionsSeeder (or ensure permissions exist).
 */
class AccountingSpatiePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $managerPermissionNames = [
            'accounting.manager.dashboard.view',
            'accounting.manager.employees.view',
            'accounting.manager.employees.create',
            'accounting.manager.employees.edit',
            'accounting.manager.employees.assign',
            'accounting.manager.approvals.view',
            'accounting.manager.approvals.process',
        ];

              $PermissionNames = [
            'accounting.dashboard.view',
            'accounting.employees.view',
            'accounting.employees.create',
            'accounting.employees.edit',
            'accounting.employees.assign',
            'accounting.approvals.view',
            'accounting.approvals.process',
        ];
        $permissionConsoleNames = [
            'accounting.permissions.console.view',
            'accounting.permissions.roles.manage',
            'accounting.permissions.users.manage',
            'accounting.permissions.analytics.view',
            'accounting.permissions.audit.view',
            'accounting.permissions.employee-directory.view',
            'accounting.permissions.employee-directory.create',
            'accounting.permissions.employees.roles-update',
            'accounting.permissions.access-requests.manage',
        ];

        foreach (array_merge($managerPermissionNames, $permissionConsoleNames,$PermissionNames) as $name) {
            Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web']
            );
        }

        $managerPermissions = Permission::whereIn('name', $managerPermissionNames)->get();
        $consolePermissions = Permission::whereIn('name', $permissionConsoleNames)->get();

        $adminLikeRoles = [
            'Super Admin',
            'SuperAdmin',
            'super-admin',
            'Admin',
            'admin',
            'system_admin',
            'System Admin',
        ];
        foreach ($adminLikeRoles as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->givePermissionTo($managerPermissions);
                $role->givePermissionTo($consolePermissions);
                $this->command?->info("Granted accounting manager + permission-console permissions to role: {$roleName}");
            }
        }

        // Do not keep these on Accounting Manager — access is system-admin only (revoke if previously seeded).
        $allPrivilegedNames = array_merge($managerPermissionNames, $permissionConsoleNames);
        foreach (['Accounting Manager', 'accounting-manager'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $role->revokePermissionTo($allPrivilegedNames);
                $this->command?->info("Revoked accounting manager UI + permission-console from role: {$roleName}");
            }
        }

        // Day-to-day accounting operations (not manager UI / not accounting permission console).
        $operational = Permission::query()
            ->where('name', 'like', 'accounting.%')
            ->where('name', 'not like', 'accounting.manager.%')
            ->where('name', 'not like', 'accounting.permissions.%')
            ->get();

        foreach (['Accounting Manager', 'accounting-manager', 'Accountant'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role && $operational->isNotEmpty()) {
                $role->givePermissionTo($operational);
                $this->command?->info('Granted operational accounting permissions to role: '.$roleName);
            }
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
