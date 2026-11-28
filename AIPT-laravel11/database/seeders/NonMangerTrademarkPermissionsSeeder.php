<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Log;

class NonMangerTrademarkPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        try {
            // Get or create the nonMangerTrademark role
            $role = Role::firstOrCreate(['name' => 'nonMangerTrademark', 'guard_name' => 'web']);
            
            // Define all permissions for nonMangerTrademark role
            $permissions = [
                // Client Management
                'client-list',
                'client-create',
                'client-edit',
                'client-delete',
                
                // Trademark Management
                'trademark-list',
                'trademark-create',
                'trademark-edit',
                'trademark-delete',
                'trademark-request_report',
                'trademark-exportExcel',
                
                // Applicant Management
                'applicant-list',
                'applicant-create',
                'applicant-edit',
                'applicant-delete',
                
                // Associate Management
                'associate-list',
                
                // Procedure Management
                'procedure-list',
                
                // Method Management
                'methode-list',
            ];
            
            // Create permissions if they don't exist and assign to role
            foreach ($permissions as $permissionName) {
                $permission = Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web'
                ]);
                
                // Give permission to role if not already assigned
                if (!$role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            }
            
            $this->command->info('Successfully assigned permissions to nonMangerTrademark role');
            Log::info('Successfully assigned ' . count($permissions) . ' permissions to nonMangerTrademark role');
            
        } catch (\Exception $e) {
            $this->command->error('Failed to assign permissions: ' . $e->getMessage());
            Log::error('Failed to assign permissions to nonMangerTrademark role: ' . $e->getMessage());
        }
    }
}

