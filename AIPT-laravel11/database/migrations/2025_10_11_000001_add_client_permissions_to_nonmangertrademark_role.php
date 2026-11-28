<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        try {
            // Get or create the nonMangerTrademark role
            $role = Role::firstOrCreate(['name' => 'nonMangerTrademark', 'guard_name' => 'web']);
            
            // Get or create client permissions
            $clientPermissions = [
                'client-list',
                'client-create',
                'client-edit',
                'client-delete',
            ];
            
            foreach ($clientPermissions as $permissionName) {
                $permission = Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web'
                ]);
                
                // Give permission to role if not already assigned
                if (!$role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                    Log::info("Added permission '{$permissionName}' to role 'nonMangerTrademark'");
                }
            }
            
            Log::info('Successfully added client permissions to nonMangerTrademark role');
            
        } catch (\Exception $e) {
            Log::error('Failed to add client permissions to nonMangerTrademark role: ' . $e->getMessage());
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        try {
            $role = Role::where('name', 'nonMangerTrademark')->first();
            
            if ($role) {
                $clientPermissions = [
                    'client-list',
                    'client-create',
                    'client-edit',
                    'client-delete',
                ];
                
                foreach ($clientPermissions as $permissionName) {
                    $permission = Permission::where('name', $permissionName)->first();
                    if ($permission && $role->hasPermissionTo($permission)) {
                        $role->revokePermissionTo($permission);
                        Log::info("Removed permission '{$permissionName}' from role 'nonMangerTrademark'");
                    }
                }
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to remove client permissions from nonMangerTrademark role: ' . $e->getMessage());
        }
    }
};

