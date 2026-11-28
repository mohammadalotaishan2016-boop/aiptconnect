<?php

/**
 * Quick Fix Script for nonMangerTrademark Role Permissions
 * 
 * This script adds the client-create permission (and other client permissions)
 * to the nonMangerTrademark role.
 * 
 * Usage: php fix_nonmangertrademark_permissions.php
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "Fix nonMangerTrademark Role Permissions\n";
echo "=======================================================\n\n";

try {
    // Get or create the nonMangerTrademark role
    $role = Role::firstOrCreate(['name' => 'nonMangerTrademark', 'guard_name' => 'web']);
    echo "✓ Found/Created role: nonMangerTrademark\n\n";
    
    // Define client permissions
    $clientPermissions = [
        'client-list',
        'client-create',
        'client-edit',
        'client-delete',
    ];
    
    echo "Adding client permissions to nonMangerTrademark role:\n";
    echo "-----------------------------------------------------\n";
    
    $addedCount = 0;
    $existingCount = 0;
    
    foreach ($clientPermissions as $permissionName) {
        // Get or create permission
        $permission = Permission::firstOrCreate([
            'name' => $permissionName,
            'guard_name' => 'web'
        ]);
        
        // Check if role already has permission
        if ($role->hasPermissionTo($permission)) {
            echo "  ✓ {$permissionName} - Already assigned\n";
            $existingCount++;
        } else {
            $role->givePermissionTo($permission);
            echo "  ✓ {$permissionName} - ADDED\n";
            $addedCount++;
        }
    }
    
    echo "\n=======================================================\n";
    echo "Summary:\n";
    echo "  - Permissions added: {$addedCount}\n";
    echo "  - Already existing: {$existingCount}\n";
    echo "  - Total permissions: " . count($clientPermissions) . "\n";
    echo "=======================================================\n";
    echo "\n✓ SUCCESS! nonMangerTrademark role now has all client permissions.\n";
    echo "  Users with this role can now create, edit, and delete clients.\n\n";
    
    // Display all current permissions for the role
    echo "All current permissions for nonMangerTrademark role:\n";
    echo "-----------------------------------------------------\n";
    $allPermissions = $role->permissions()->pluck('name')->toArray();
    sort($allPermissions);
    foreach ($allPermissions as $perm) {
        echo "  • {$perm}\n";
    }
    echo "\n";
    
} catch (\Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

