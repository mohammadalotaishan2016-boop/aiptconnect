<?php

/**
 * Verify User Permissions Script
 * 
 * This script helps verify which permissions a specific user has.
 * 
 * Usage: php verify_user_permissions.php
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "User Permissions Verification Tool\n";
echo "=======================================================\n\n";

// You can modify this to check a specific user ID or email
echo "Enter user ID or email (or press Enter to list all nonMangerTrademark users): ";
$handle = fopen("php://stdin", "r");
$input = trim(fgets($handle));

try {
    if (empty($input)) {
        // List all users with nonMangerTrademark role
        echo "\nUsers with 'nonMangerTrademark' role:\n";
        echo "-----------------------------------------------------\n";
        
        $role = Role::where('name', 'nonMangerTrademark')->first();
        if (!$role) {
            echo "✗ Role 'nonMangerTrademark' not found!\n";
            exit(1);
        }
        
        $users = User::role('nonMangerTrademark')->get();
        
        if ($users->isEmpty()) {
            echo "No users found with this role.\n";
        } else {
            foreach ($users as $user) {
                echo "  • ID: {$user->id} | Name: {$user->name} | Email: {$user->email}\n";
            }
            
            echo "\nRe-run this script and enter a user ID to see their permissions.\n";
        }
        
    } else {
        // Find specific user
        if (is_numeric($input)) {
            $user = User::find($input);
        } else {
            $user = User::where('email', $input)->first();
        }
        
        if (!$user) {
            echo "✗ User not found!\n";
            exit(1);
        }
        
        echo "User Information:\n";
        echo "-----------------------------------------------------\n";
        echo "  ID: {$user->id}\n";
        echo "  Name: {$user->name}\n";
        echo "  Email: {$user->email}\n";
        echo "  Username: {$user->username}\n\n";
        
        // Get roles
        echo "Assigned Roles:\n";
        echo "-----------------------------------------------------\n";
        $roles = $user->roles;
        if ($roles->isEmpty()) {
            echo "  No roles assigned\n";
        } else {
            foreach ($roles as $role) {
                echo "  • {$role->name}\n";
            }
        }
        echo "\n";
        
        // Get all permissions (including from roles)
        echo "All Permissions (via roles and direct):\n";
        echo "-----------------------------------------------------\n";
        $allPermissions = $user->getAllPermissions()->pluck('name')->toArray();
        sort($allPermissions);
        
        if (empty($allPermissions)) {
            echo "  No permissions found\n";
        } else {
            foreach ($allPermissions as $permission) {
                echo "  • {$permission}\n";
            }
        }
        echo "\n";
        
        // Check specific client permissions
        echo "Client Permissions Check:\n";
        echo "-----------------------------------------------------\n";
        $clientPermissions = ['client-list', 'client-create', 'client-edit', 'client-delete'];
        
        foreach ($clientPermissions as $permission) {
            $has = $user->hasPermissionTo($permission) ? '✓' : '✗';
            echo "  {$has} {$permission}\n";
        }
        echo "\n";
        
        // Summary
        echo "Summary:\n";
        echo "-----------------------------------------------------\n";
        if ($user->hasPermissionTo('client-create')) {
            echo "  ✓ This user CAN create clients\n";
            echo "  ✓ They can access: /clients/add\n";
            echo "  ✓ They can submit: /clients/store\n";
        } else {
            echo "  ✗ This user CANNOT create clients\n";
            echo "  ✗ They will be blocked by middleware\n";
        }
        echo "\n";
    }
    
} catch (\Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

