<?php

/**
 * REMOVE Client Creation Permissions from nonMangerTrademark Role
 * 
 * This script removes client-create and other client management permissions
 * from the nonMangerTrademark role so users cannot create/edit/delete clients.
 * 
 * Usage: php remove_client_permissions_from_nonmangertrademark.php
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "REMOVE Client Permissions from nonMangerTrademark Role\n";
echo "=======================================================\n\n";

try {
    // Get the nonMangerTrademark role
    $role = Role::where('name', 'nonMangerTrademark')->first();
    
    if (!$role) {
        echo "✗ Role 'nonMangerTrademark' not found!\n";
        exit(1);
    }
    
    echo "✓ Found role: nonMangerTrademark (ID: {$role->id})\n\n";
    
    // Define client permissions to REMOVE
    $clientPermissions = [
        'client-create',
        'client-edit',
        'client-delete',
    ];
    
    // Keep these permissions (read-only access)
    $keepPermissions = [
        'client-list',  // Can view list of clients
    ];
    
    echo "Removing client management permissions:\n";
    echo "-----------------------------------------------------\n";
    
    $removedCount = 0;
    $notFoundCount = 0;
    
    foreach ($clientPermissions as $permissionName) {
        $permission = Permission::where('name', $permissionName)->first();
        
        if (!$permission) {
            echo "  ⚠ {$permissionName} - Permission not found in database\n";
            $notFoundCount++;
            continue;
        }
        
        if ($role->hasPermissionTo($permission)) {
            $role->revokePermissionTo($permission);
            echo "  ✓ {$permissionName} - REMOVED\n";
            $removedCount++;
        } else {
            echo "  - {$permissionName} - Not assigned (skipped)\n";
        }
    }
    
    echo "\nKeeping these permissions:\n";
    echo "-----------------------------------------------------\n";
    foreach ($keepPermissions as $permissionName) {
        $permission = Permission::where('name', $permissionName)->first();
        
        if ($permission && $role->hasPermissionTo($permission)) {
            echo "  ✓ {$permissionName} - KEPT (view only)\n";
        } else {
            echo "  ⚠ {$permissionName} - Not assigned\n";
        }
    }
    
    echo "\n=======================================================\n";
    echo "Summary:\n";
    echo "  - Permissions removed: {$removedCount}\n";
    echo "  - Permissions kept: " . count($keepPermissions) . "\n";
    echo "=======================================================\n";
    echo "\n✓ SUCCESS! nonMangerTrademark role now has restricted access.\n";
    echo "  Users with this role can:\n";
    echo "    ✓ View list of clients (client-list)\n";
    echo "    ✗ Cannot create clients (client-create removed)\n";
    echo "    ✗ Cannot edit clients (client-edit removed)\n";
    echo "    ✗ Cannot delete clients (client-delete removed)\n\n";
    
    // Display all current permissions for the role
    echo "All remaining permissions for nonMangerTrademark role:\n";
    echo "-----------------------------------------------------\n";
    $allPermissions = $role->permissions()->pluck('name')->toArray();
    sort($allPermissions);
    
    if (empty($allPermissions)) {
        echo "  (No permissions assigned)\n";
    } else {
        foreach ($allPermissions as $perm) {
            echo "  • {$perm}\n";
        }
    }
    echo "\n";
    
    echo "IMPORTANT: Users need to LOG OUT and LOG BACK IN for changes to take effect!\n\n";
    
} catch (\Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

