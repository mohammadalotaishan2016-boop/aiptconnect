<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Trademark Soft Delete Permissions Seeder
 * 
 * This seeder creates and assigns Spatie permissions for the trademark soft delete feature.
 * 
 * Permissions Created:
 * - trademark-trash-list: Allows users to view the list of trashed/soft-deleted trademarks
 * - trademark-restore: Allows users to restore soft-deleted trademarks
 * - trademark-force-delete: Allows users to permanently delete trademarks (admin only)
 * - trademark-soft-delete: Allows users to soft delete non-approved trademarks
 * 
 * Roles That Get These Permissions:
 * - manager
 * - TradeMarks Manager
 * - SuperAdmin
 * - Role with ID = 2 (if exists)
 * 
 * Note: trademark-force-delete is only given to SuperAdmin roles
 * 
 * Usage:
 * php artisan db:seed --class=TrademarkSoftDeletePermissionsSeeder
 */
class TrademarkSoftDeletePermissionsSeeder extends Seeder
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

        $this->command->info('=== Trademark Soft Delete Permissions Seeder ===');
        $this->command->info('Creating and assigning permissions for trademark soft delete feature...');
        $this->command->newLine();

        // Define trademark soft delete permissions
        $permissions = [
            'trademark-trash-list' => [
                'description' => 'View list of trashed/soft-deleted trademarks',
                'guard_name' => 'web',
                'manager_only' => true,
                'admin_only' => false
            ],
            'trademark-restore' => [
                'description' => 'Restore soft-deleted trademarks back to pending',
                'guard_name' => 'web',
                'manager_only' => true,
                'admin_only' => false
            ],
            'trademark-soft-delete' => [
                'description' => 'Soft delete non-approved trademarks',
                'guard_name' => 'web',
                'manager_only' => true,
                'admin_only' => false
            ],
            'trademark-force-delete' => [
                'description' => 'Permanently delete trademarks (cannot be undone)',
                'guard_name' => 'web',
                'manager_only' => false,
                'admin_only' => true // Only SuperAdmin gets this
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
                    Log::info("TrademarkSoftDeletePermissionsSeeder: Created permission: {$permissionName}");
                } else {
                    $skippedCount++;
                    $this->command->line("  - Permission already exists: {$permissionName}");
                }
            } catch (\Exception $e) {
                $errorCount++;
                $this->command->error("  ✗ Failed to create permission {$permissionName}: " . $e->getMessage());
                Log::error("TrademarkSoftDeletePermissionsSeeder: Failed to create permission {$permissionName}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        $this->command->newLine();
        $this->command->info('Step 2: Assigning Permissions to Manager Roles...');
        $this->command->newLine();

        // Define roles that should have manager permissions (everything except force-delete)
        $managerRoles = [
            'manager',
            'TradeMarks Manager',
            'SuperAdmin',
            'superadmin',
        ];

        // Permissions for managers (exclude force-delete)
        $managerPermissions = array_keys(array_filter($permissions, function($config) {
            return $config['manager_only'] === true;
        }));

        // Permissions for admins only
        $adminPermissions = array_keys(array_filter($permissions, function($config) {
            return $config['admin_only'] === true;
        }));

        $assignedCount = 0;
        $skippedAssignmentCount = 0;

        // Assign manager permissions to manager roles
        foreach ($managerRoles as $roleName) {
            try {
                $role = Role::where('name', $roleName)->first();

                if ($role) {
                    // Assign manager permissions
                    foreach ($managerPermissions as $permissionName) {
                        $permission = Permission::where('name', $permissionName)
                            ->where('guard_name', 'web')
                            ->first();
                            
                        if ($permission) {
                            if (!$role->hasPermissionTo($permission)) {
                                $role->givePermissionTo($permission);
                                $assignedCount++;
                                $this->command->info("  ✓ Assigned '{$permissionName}' to role '{$roleName}'");
                                Log::info("TrademarkSoftDeletePermissionsSeeder: Assigned permission '{$permissionName}' to role '{$roleName}'");
                            } else {
                                $skippedAssignmentCount++;
                                $this->command->line("  - Role '{$roleName}' already has '{$permissionName}'");
                            }
                        } else {
                            $this->command->warn("  ! Permission '{$permissionName}' not found for role '{$roleName}'");
                        }
                    }

                    // Assign admin permissions only to SuperAdmin
                    if (strtolower($roleName) === 'superadmin') {
                        foreach ($adminPermissions as $permissionName) {
                            $permission = Permission::where('name', $permissionName)
                                ->where('guard_name', 'web')
                                ->first();
                                
                            if ($permission) {
                                if (!$role->hasPermissionTo($permission)) {
                                    $role->givePermissionTo($permission);
                                    $assignedCount++;
                                    $this->command->info("  ✓ Assigned '{$permissionName}' to role '{$roleName}' (admin permission)");
                                    Log::info("TrademarkSoftDeletePermissionsSeeder: Assigned admin permission '{$permissionName}' to role '{$roleName}'");
                                } else {
                                    $skippedAssignmentCount++;
                                    $this->command->line("  - Role '{$roleName}' already has '{$permissionName}'");
                                }
                            }
                        }
                    }
                } else {
                    $this->command->line("  - Role '{$roleName}' not found. Skipping...");
                }
            } catch (\Exception $e) {
                $this->command->error("  ✗ Failed to assign permissions to role '{$roleName}': " . $e->getMessage());
                Log::error("TrademarkSoftDeletePermissionsSeeder: Failed to assign permissions to role '{$roleName}'", [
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
                foreach ($managerPermissions as $permissionName) {
                    $permission = Permission::where('name', $permissionName)
                        ->where('guard_name', 'web')
                        ->first();
                        
                    if ($permission && !$roleId2->hasPermissionTo($permission)) {
                        $roleId2->givePermissionTo($permission);
                        $assignedCount++;
                        $this->command->info("  ✓ Assigned '{$permissionName}' to role ID 2 ({$roleId2->name})");
                        Log::info("TrademarkSoftDeletePermissionsSeeder: Assigned permission '{$permissionName}' to role ID 2 ({$roleId2->name})");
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
            Log::warning("TrademarkSoftDeletePermissionsSeeder: Could not assign to role ID 2", [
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
            $this->command->info('✓ Trademark soft delete permissions seeder completed successfully!');
        } else {
            $this->command->warn('⚠ Seeder completed with some errors. Please check the logs.');
        }

        // Clear cache again after seeding
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        
        $this->command->newLine();
        $this->command->info('Permission cache cleared.');
        $this->command->newLine();
        $this->command->info('New Permissions Available:');
        $this->command->info('  - trademark-trash-list: View trashed trademarks');
        $this->command->info('  - trademark-restore: Restore trashed trademarks');
        $this->command->info('  - trademark-soft-delete: Soft delete non-approved trademarks');
        $this->command->info('  - trademark-force-delete: Permanently delete trademarks (admin only)');
    }
}
