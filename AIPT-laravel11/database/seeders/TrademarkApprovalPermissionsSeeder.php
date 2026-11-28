<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Trademark Approval Permissions Seeder
 * 
 * This seeder creates and assigns Spatie permissions for the trademark approval feature.
 * 
 * Permissions Created:
 * - trademark-approve: Allows users to approve or reject pending trademarks
 * - trademark-pending-list: Allows users to view the list of pending trademarks
 * 
 * Roles That Get These Permissions:
 * - manager
 * - TradeMarks Manager
 * - SuperAdmin
 * - Role with ID = 2 (if exists)
 * 
 * Usage:
 * php artisan db:seed --class=TrademarkApprovalPermissionsSeeder
 */
class TrademarkApprovalPermissionsSeeder extends Seeder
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

        $this->command->info('=== Trademark Approval Permissions Seeder ===');
        $this->command->info('Creating and assigning permissions for trademark approval feature...');
        $this->command->newLine();

        // Define trademark approval permissions with descriptions
        $permissions = [
            'trademark-approve' => [
                'description' => 'Approve or reject pending trademarks',
                'guard_name' => 'web'
            ],
            'trademark-pending-list' => [
                'description' => 'View list of pending trademarks for approval',
                'guard_name' => 'web'
            ],
        ];

        $createdCount = 0;
        $skippedCount = 0;
        $errorCount = 0;

        // Create permissions
        $this->command->info('Step 1: Creating Permissions...');
        foreach ($permissions as $permissionName => $config) {
            try {
                $permission = Permission::firstOrCreate(
                    [
                        'name' => $permissionName,
                        'guard_name' => $config['guard_name']
                    ],
                    [
                        'guard_name' => $config['guard_name']
                    ]
                );

                if ($permission->wasRecentlyCreated) {
                    $createdCount++;
                    $this->command->info("  ✓ Created permission: {$permissionName}");
                    Log::info("TrademarkApprovalPermissionsSeeder: Created permission: {$permissionName}");
                } else {
                    $skippedCount++;
                    $this->command->line("  - Permission already exists: {$permissionName}");
                }
            } catch (\Exception $e) {
                $errorCount++;
                $this->command->error("  ✗ Failed to create permission {$permissionName}: " . $e->getMessage());
                Log::error("TrademarkApprovalPermissionsSeeder: Failed to create permission {$permissionName}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        $this->command->newLine();
        $this->command->info('Step 2: Assigning Permissions to Roles...');
        $this->command->newLine();

        // Define roles that should have approval permissions
        $managerRoles = [
            'manager',
            'TradeMarks Manager',
            'TradeMarks Manager', // Alternative spelling
            'SuperAdmin',
            'superadmin', // Lowercase variant
        ];

        $approvalPermissions = array_keys($permissions);
        $assignedCount = 0;
        $skippedAssignmentCount = 0;

        // Assign permissions to manager roles
        foreach ($managerRoles as $roleName) {
            try {
                $role = Role::where('name', $roleName)->first();

                if ($role) {
                    foreach ($approvalPermissions as $permissionName) {
                        $permission = Permission::where('name', $permissionName)
                            ->where('guard_name', 'web')
                            ->first();
                            
                        if ($permission) {
                            if (!$role->hasPermissionTo($permission)) {
                                $role->givePermissionTo($permission);
                                $assignedCount++;
                                $this->command->info("  ✓ Assigned '{$permissionName}' to role '{$roleName}'");
                                Log::info("TrademarkApprovalPermissionsSeeder: Assigned permission '{$permissionName}' to role '{$roleName}'");
                            } else {
                                $skippedAssignmentCount++;
                                $this->command->line("  - Role '{$roleName}' already has '{$permissionName}'");
                            }
                        } else {
                            $this->command->warn("  ! Permission '{$permissionName}' not found for role '{$roleName}'");
                        }
                    }
                } else {
                    $this->command->line("  - Role '{$roleName}' not found. Skipping...");
                }
            } catch (\Exception $e) {
                $this->command->error("  ✗ Failed to assign permissions to role '{$roleName}': " . $e->getMessage());
                Log::error("TrademarkApprovalPermissionsSeeder: Failed to assign permissions to role '{$roleName}'", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        // Also assign to role_id = 2 (if it exists as a manager role)
        $this->command->newLine();
        $this->command->info('Step 3: Checking Role ID 2...');
        try {
            $roleId2 = Role::where('id', 2)->first();
            if ($roleId2) {
                foreach ($approvalPermissions as $permissionName) {
                    $permission = Permission::where('name', $permissionName)
                        ->where('guard_name', 'web')
                        ->first();
                        
                    if ($permission && !$roleId2->hasPermissionTo($permission)) {
                        $roleId2->givePermissionTo($permission);
                        $assignedCount++;
                        $this->command->info("  ✓ Assigned '{$permissionName}' to role ID 2 ({$roleId2->name})");
                        Log::info("TrademarkApprovalPermissionsSeeder: Assigned permission '{$permissionName}' to role ID 2 ({$roleId2->name})");
                    } else {
                        if ($permission) {
                            $skippedAssignmentCount++;
                            $this->command->line("  - Role ID 2 ({$roleId2->name}) already has '{$permissionName}'");
                        }
                    }
                }
            } else {
                $this->command->line("  - Role ID 2 not found. Skipping...");
            }
        } catch (\Exception $e) {
            $this->command->warn("  ! Could not assign to role ID 2: " . $e->getMessage());
            Log::warning("TrademarkApprovalPermissionsSeeder: Could not assign to role ID 2", [
                'error' => $e->getMessage()
            ]);
        }

        // Summary
        $this->command->newLine();
        $this->command->info('=== Summary ===');
        $this->command->info("Permissions Created: {$createdCount}");
        $this->command->info("Permissions Skipped (already exist): {$skippedCount}");
        if ($errorCount > 0) {
            $this->command->warn("Errors: {$errorCount}");
        }
        $this->command->info("Permissions Assigned: {$assignedCount}");
        $this->command->info("Assignments Skipped (already assigned): {$skippedAssignmentCount}");
        $this->command->newLine();

        if ($errorCount === 0) {
            $this->command->info('✓ Trademark approval permissions seeder completed successfully!');
        } else {
            $this->command->warn('⚠ Seeder completed with some errors. Please check the logs.');
        }

        // Clear cache again after seeding
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        
        $this->command->newLine();
        $this->command->info('Permission cache cleared.');
    }
}
