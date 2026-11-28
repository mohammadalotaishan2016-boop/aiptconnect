<?php

/**
 * Check Specific User Permissions
 * Username: 66d3059011f69_AIPT_HANYOSAMA2
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "Checking User: 66d3059011f69_AIPT_HANYOSAMA2\n";
echo "=======================================================\n\n";

try {
    // Find the user
    $user = User::where('username', '66d3059011f69_AIPT_HANYOSAMA2')
                ->orWhere('username', 'LIKE', '%HANYOSAMA%')
                ->first();
    
    if (!$user) {
        echo "✗ User not found! Searching for similar usernames...\n\n";
        $similarUsers = User::where('username', 'LIKE', '%HANY%')->get();
        if ($similarUsers->count() > 0) {
            echo "Found similar users:\n";
            foreach ($similarUsers as $u) {
                echo "  • {$u->username} (ID: {$u->id})\n";
            }
        }
        exit(1);
    }
    
    echo "✓ User Found:\n";
    echo "-----------------------------------------------------\n";
    echo "  ID: {$user->id}\n";
    echo "  Name: {$user->name}\n";
    echo "  Email: {$user->email}\n";
    echo "  Username: {$user->username}\n";
    echo "  Department ID: {$user->department_id}\n";
    echo "  Role ID (from users table): {$user->role_id}\n\n";
    
    // Check roles from Spatie
    echo "Assigned Roles (Spatie):\n";
    echo "-----------------------------------------------------\n";
    $roles = $user->roles;
    if ($roles->isEmpty()) {
        echo "  ✗ NO ROLES ASSIGNED (This is the problem!)\n";
    } else {
        foreach ($roles as $role) {
            echo "  ✓ {$role->name} (ID: {$role->id})\n";
        }
    }
    echo "\n";
    
    // Check model_has_roles table directly
    echo "Roles from model_has_roles table:\n";
    echo "-----------------------------------------------------\n";
    $directRoles = DB::table('model_has_roles')
        ->where('model_type', 'App\Models\User')
        ->where('model_id', $user->id)
        ->get();
    
    if ($directRoles->isEmpty()) {
        echo "  ✗ NO ENTRIES in model_has_roles table!\n";
    } else {
        foreach ($directRoles as $dr) {
            $roleName = DB::table('roles')->where('id', $dr->role_id)->value('name');
            echo "  • Role ID: {$dr->role_id} ({$roleName})\n";
        }
    }
    echo "\n";
    
    // Check all permissions
    echo "All Permissions (from roles):\n";
    echo "-----------------------------------------------------\n";
    $allPermissions = $user->getAllPermissions();
    
    if ($allPermissions->isEmpty()) {
        echo "  ✗ NO PERMISSIONS (User has no roles or roles have no permissions!)\n";
    } else {
        $permNames = $allPermissions->pluck('name')->toArray();
        sort($permNames);
        foreach ($permNames as $perm) {
            echo "  • {$perm}\n";
        }
    }
    echo "\n";
    
    // Check specific client permissions
    echo "Client Permissions Status:\n";
    echo "-----------------------------------------------------\n";
    $clientPermissions = ['client-list', 'client-create', 'client-edit', 'client-delete'];
    $hasAny = false;
    
    foreach ($clientPermissions as $permission) {
        $has = $user->hasPermissionTo($permission);
        $status = $has ? '✓ HAS' : '✗ MISSING';
        echo "  {$status} - {$permission}\n";
        if ($has) $hasAny = true;
    }
    echo "\n";
    
    // Diagnosis
    echo "=======================================================\n";
    echo "DIAGNOSIS:\n";
    echo "=======================================================\n";
    
    if ($roles->isEmpty()) {
        echo "❌ PROBLEM IDENTIFIED:\n";
        echo "   User has NO roles assigned in Spatie permission system.\n\n";
        echo "SOLUTION:\n";
        echo "   We need to assign the 'nonMangerTrademark' role to this user.\n\n";
        
        // Auto-fix option
        echo "Do you want to fix this now? (yes/no): ";
        $handle = fopen("php://stdin", "r");
        $answer = trim(fgets($handle));
        
        if (strtolower($answer) === 'yes' || strtolower($answer) === 'y') {
            echo "\nApplying fix...\n";
            
            // Get or create the role
            $nonMangerRole = Role::firstOrCreate(['name' => 'nonMangerTrademark', 'guard_name' => 'web']);
            
            // Ensure role has client permissions
            $clientPerms = Permission::whereIn('name', [
                'client-list', 'client-create', 'client-edit', 'client-delete'
            ])->get();
            
            foreach ($clientPerms as $perm) {
                if (!$nonMangerRole->hasPermissionTo($perm)) {
                    $nonMangerRole->givePermissionTo($perm);
                }
            }
            
            // Assign role to user
            $user->assignRole('nonMangerTrademark');
            
            echo "✓ Assigned 'nonMangerTrademark' role to user\n";
            echo "✓ Ensured role has client permissions\n\n";
            
            // Verify
            $user->refresh();
            echo "Verification:\n";
            echo "  Roles: " . $user->roles->pluck('name')->implode(', ') . "\n";
            echo "  Can create clients: " . ($user->hasPermissionTo('client-create') ? 'YES ✓' : 'NO ✗') . "\n";
            echo "\n✓ FIX APPLIED! User can now create clients.\n";
        } else {
            echo "Fix cancelled. Please assign role manually.\n";
        }
        
    } elseif (!$hasAny) {
        echo "❌ PROBLEM IDENTIFIED:\n";
        echo "   User has roles but the role doesn't have client permissions.\n\n";
        echo "   User's roles: " . $roles->pluck('name')->implode(', ') . "\n\n";
        echo "SOLUTION:\n";
        echo "   Run: php fix_nonmangertrademark_permissions.php\n";
        
    } else if (!$user->hasPermissionTo('client-create')) {
        echo "❌ PROBLEM IDENTIFIED:\n";
        echo "   User has some client permissions but NOT 'client-create'.\n\n";
        echo "SOLUTION:\n";
        echo "   Run: php fix_nonmangertrademark_permissions.php\n";
        
    } else {
        echo "✓ User has correct permissions!\n";
        echo "  The user should be able to create clients.\n\n";
        echo "If still having issues, check:\n";
        echo "  1. Browser cache (try incognito mode)\n";
        echo "  2. Laravel cache: php artisan cache:clear\n";
        echo "  3. Re-login to refresh permissions\n";
    }
    
} catch (\Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

