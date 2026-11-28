<?php

namespace Modules\FeeManagement\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class FeeManagementPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Define permissions
        $permissions = [
            // Fee Category permissions
            'feemanagement-category-list',
            'feemanagement-category-create',
            'feemanagement-category-edit',
            'feemanagement-category-delete',
            'feemanagement-category-view',

            // Fee Type permissions
            'feemanagement-feetype-list',
            'feemanagement-feetype-create',
            'feemanagement-feetype-edit',
            'feemanagement-feetype-delete',
            'feemanagement-feetype-view',

            // Official Fee permissions
            'feemanagement-official-list',
            'feemanagement-official-create',
            'feemanagement-official-edit',
            'feemanagement-official-delete',
            'feemanagement-official-view',
            'feemanagement-official-approve',
            'feemanagement-official-supersede',

            // Attorney Fee permissions
            'feemanagement-attorney-list',
            'feemanagement-attorney-create',
            'feemanagement-attorney-edit',
            'feemanagement-attorney-delete',
            'feemanagement-attorney-view',
            'feemanagement-attorney-approve',

            // Fee Schedule permissions
            'feemanagement-schedule-list',
            'feemanagement-schedule-create',
            'feemanagement-schedule-edit',
            'feemanagement-schedule-delete',
            'feemanagement-schedule-view',

            // Dashboard and Reports
            'feemanagement-dashboard-view',
            'feemanagement-reports-view',
            'feemanagement-reports-export',

            // Advanced permissions
            'feemanagement-admin',
        ];

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission],
                ['guard_name' => 'web']
            );
        }

        // Create or update roles
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $adminRole->givePermissionTo(Permission::all());

        // Fee Management Admin Role
        $feeAdminRole = Role::firstOrCreate(['name' => 'Fee Management Admin']);
        $feeAdminRole->givePermissionTo(Permission::where('name', 'like', 'feemanagement-%')->get());

        // Fee Management Manager Role - Can manage fees but not approve
        $feeManagerRole = Role::firstOrCreate(['name' => 'Fee Management Manager']);
        $feeManagerRole->givePermissionTo([
            'feemanagement-category-list',
            'feemanagement-category-view',
            'feemanagement-category-create',
            'feemanagement-category-edit',
            'feemanagement-feetype-list',
            'feemanagement-feetype-view',
            'feemanagement-feetype-create',
            'feemanagement-feetype-edit',
            'feemanagement-official-list',
            'feemanagement-official-view',
            'feemanagement-official-create',
            'feemanagement-official-edit',
            'feemanagement-attorney-list',
            'feemanagement-attorney-view',
            'feemanagement-attorney-create',
            'feemanagement-attorney-edit',
            'feemanagement-schedule-list',
            'feemanagement-schedule-view',
            'feemanagement-schedule-create',
            'feemanagement-schedule-edit',
            'feemanagement-dashboard-view',
            'feemanagement-reports-view',
        ]);

        // Fee Management Viewer Role - Read only
        $feeViewerRole = Role::firstOrCreate(['name' => 'Fee Management Viewer']);
        $feeViewerRole->givePermissionTo([
            'feemanagement-category-list',
            'feemanagement-category-view',
            'feemanagement-feetype-list',
            'feemanagement-feetype-view',
            'feemanagement-official-list',
            'feemanagement-official-view',
            'feemanagement-attorney-list',
            'feemanagement-attorney-view',
            'feemanagement-schedule-list',
            'feemanagement-schedule-view',
            'feemanagement-dashboard-view',
            'feemanagement-reports-view',
        ]);

        // Accounting Role - Can view and use fees in invoices
        $accountingRole = Role::firstOrCreate(['name' => 'Accounting']);
        $accountingRole->givePermissionTo([
            'feemanagement-category-list',
            'feemanagement-category-view',
            'feemanagement-feetype-list',
            'feemanagement-feetype-view',
            'feemanagement-official-list',
            'feemanagement-official-view',
            'feemanagement-attorney-list',
            'feemanagement-attorney-view',
            'feemanagement-schedule-list',
            'feemanagement-schedule-view',
        ]);

        $this->command->info('Fee Management permissions created successfully!');
    }
}

