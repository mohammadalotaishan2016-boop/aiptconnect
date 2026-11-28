<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Procedure Consolidate Permission Seeder
 * 
 * This seeder creates and assigns the Spatie permission for the procedure consolidation feature.
 * 
 * Permissions Created:
 * - procedure-consolidate: Allows users to consolidate/merge duplicate procedures
 * 
 * Roles That Get This Permission:
 * - manager
 * - TradeMarks Manager
 * - SuperAdmin
 * - superadmin
 * - Role with ID = 2 (if exists)
 * 
 * Usage:
 * php artisan db:seed --class=ProcedureConsolidatePermissionSeeder
 */
class ProcedureConsolidatePermissionSeeder extends Seeder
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

        $this->command->info('=== Procedure Consolidate Permission Seeder ===');
        $this->command->info('Creating and assigning permission for procedure consolidation feature...');
        $this->command->newLine();

        // Define procedure consolidate permission
        $permissions = [
            'procedure-consolidate' => [
                'description' => 'Consolidate/merge duplicate procedures',
                'guard_name' => 'web',
            ],
        ];

        $createdCount = 0;
        $skippedCount = 0;
        $errorCount = 0;

        // Create permissions
        $this->command->info('Step 1: Creating Permission...');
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
                    Log::info("ProcedureConsolidatePermissionSeeder: Created permission: {$permissionName}");
                } else {
                    $skippedCount++;
                    $this->command->line("  - Permission already exists: {$permissionName}");
                }
            } catch (\Exception $e) {
                $errorCount++;
                $this->command->error("  ✗ Failed to create permission {$permissionName}: " . $e->getMessage());
                Log::error("ProcedureConsolidatePermissionSeeder: Failed to create permission {$permissionName}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        $this->command->newLine();
        $this->command->info('Step 2: Assigning Permission to Manager Roles...');
        $this->command->newLine();

        // Define roles that should have the consolidate permission
        $managerRoles = [
            'manager',
            'TradeMarks Manager',
            'SuperAdmin',
            'superadmin',
            'Super Admin',
        ];

        $assignedCount = 0;
        $skippedAssignmentCount = 0;

        // Assign permission to manager roles
        foreach ($managerRoles as $roleName) {
            try {
                $role = Role::where('name', $roleName)->first();

                if ($role) {
                    foreach (array_keys($permissions) as $permissionName) {
                        $permission = Permission::where('name', $permissionName)
                            ->where('guard_name', 'web')
                            ->first();
                            
                        if ($permission) {
                            if (!$role->hasPermissionTo($permission)) {
                                $role->givePermissionTo($permission);
                                $assignedCount++;
                                $this->command->info("  ✓ Assigned '{$permissionName}' to role '{$roleName}'");
                                Log::info("ProcedureConsolidatePermissionSeeder: Assigned permission '{$permissionName}' to role '{$roleName}'");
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
                Log::error("ProcedureConsolidatePermissionSeeder: Failed to assign permissions to role '{$roleName}'", [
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
                foreach (array_keys($permissions) as $permissionName) {
                    $permission = Permission::where('name', $permissionName)
                        ->where('guard_name', 'web')
                        ->first();
                        
                    if ($permission && !$roleId2->hasPermissionTo($permission)) {
                        $roleId2->givePermissionTo($permission);
                        $assignedCount++;
                        $this->command->info("  ✓ Assigned '{$permissionName}' to role ID 2 ({$roleId2->name})");
                        Log::info("ProcedureConsolidatePermissionSeeder: Assigned permission '{$permissionName}' to role ID 2 ({$roleId2->name})");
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
            Log::warning("ProcedureConsolidatePermissionSeeder: Could not assign to role ID 2", [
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
            $this->command->info('✓ Procedure consolidate permission seeder completed successfully!');
        } else {
            $this->command->warn('⚠ Seeder completed with some errors. Please check the logs.');
        }

        // Clear cache again after seeding
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        
        $this->command->newLine();
        $this->command->info('Permission cache cleared.');
        $this->command->newLine();
        $this->command->info('New Permission Available:');
        $this->command->info('  - procedure-consolidate: Consolidate/merge duplicate procedures');
        $this->command->newLine();
        $this->command->info('Usage in controller:');
        $this->command->info('  $this->middleware(\'permission:procedure-consolidate\', [\'only\' => [\'showConsolidationForm\', \'consolidateProcedures\']]);');
        $this->command->newLine();
        $this->command->info('Usage in blade:');
        $this->command->info('  @can(\'procedure-consolidate\')');
        $this->command->info('    <!-- consolidation link/button -->');
        $this->command->info('  @endcan');
    }
}
