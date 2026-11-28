<?php

/**
 * Deep Analysis of User 36 Permissions
 * Understanding how permissions got into model_has_permissions
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "DEEP ANALYSIS: User 36 Permission Assignment\n";
echo "=======================================================\n\n";

$userId = 36;

// 1. User Information
echo "1. USER INFORMATION:\n";
echo "-----------------------------------------------------\n";
$user = DB::table('users')->where('id', $userId)->first();
if ($user) {
    echo "  ID: {$user->id}\n";
    echo "  Name: {$user->name}\n";
    echo "  Username: {$user->username}\n";
    echo "  Email: {$user->email}\n";
    echo "  Role ID (users.role_id): {$user->role_id}\n";
} else {
    echo "  User not found!\n";
    exit(1);
}
echo "\n";

// 2. Role Assignment (Spatie)
echo "2. ROLE ASSIGNMENT (Spatie - model_has_roles):\n";
echo "-----------------------------------------------------\n";
$userRoles = DB::table('model_has_roles')
    ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
    ->where('model_has_roles.model_type', 'App\Models\User')
    ->where('model_has_roles.model_id', $userId)
    ->select('roles.id', 'roles.name')
    ->get();

if ($userRoles->isEmpty()) {
    echo "  ⚠ No roles assigned in model_has_roles!\n";
} else {
    foreach ($userRoles as $role) {
        echo "  • Role: {$role->name} (ID: {$role->id})\n";
    }
}
echo "\n";

// 3. Direct Permissions (THE PROBLEM)
echo "3. DIRECT PERMISSIONS (model_has_permissions):\n";
echo "-----------------------------------------------------\n";
$directPerms = DB::table('model_has_permissions')
    ->join('permissions', 'model_has_permissions.permission_id', '=', 'permissions.id')
    ->where('model_has_permissions.model_type', 'App\Models\User')
    ->where('model_has_permissions.model_id', $userId)
    ->select('permissions.id as perm_id', 'permissions.name as perm_name')
    ->orderBy('permissions.name')
    ->get();

if ($directPerms->isEmpty()) {
    echo "  ✓ No direct permissions (GOOD)\n";
} else {
    echo "  ⚠ FOUND {$directPerms->count()} DIRECT PERMISSIONS:\n";
    foreach ($directPerms as $perm) {
        echo "    • [{$perm->perm_id}] {$perm->perm_name}\n";
    }
    echo "\n  ⚠ These bypass role permissions!\n";
}
echo "\n";

// 4. Role Permissions (Expected Source)
echo "4. ROLE PERMISSIONS (role_has_permissions):\n";
echo "-----------------------------------------------------\n";
if (!$userRoles->isEmpty()) {
    foreach ($userRoles as $role) {
        echo "  Permissions for role '{$role->name}':\n";
        $rolePerms = DB::table('role_has_permissions')
            ->join('permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
            ->where('role_has_permissions.role_id', $role->id)
            ->select('permissions.name')
            ->orderBy('permissions.name')
            ->get();
        
        if ($rolePerms->isEmpty()) {
            echo "    (No permissions)\n";
        } else {
            foreach ($rolePerms as $perm) {
                echo "    • {$perm->name}\n";
            }
        }
    }
} else {
    echo "  No roles to check\n";
}
echo "\n";

// 5. Comparison
echo "5. PERMISSION SOURCE COMPARISON:\n";
echo "-----------------------------------------------------\n";
$directCount = $directPerms->count();
$rolePermCount = 0;

if (!$userRoles->isEmpty()) {
    foreach ($userRoles as $role) {
        $count = DB::table('role_has_permissions')
            ->where('role_id', $role->id)
            ->count();
        $rolePermCount += $count;
    }
}

echo "  Direct permissions (model_has_permissions): {$directCount}\n";
echo "  Role permissions (role_has_permissions): {$rolePermCount}\n\n";

if ($directCount > 0) {
    echo "  ⚠ ISSUE: User has {$directCount} direct permissions!\n";
    echo "     These BYPASS the role system.\n";
    echo "     User should only have permissions through roles.\n\n";
}

// 6. Analysis: HOW DID THIS HAPPEN?
echo "=======================================================\n";
echo "6. HOW DID DIRECT PERMISSIONS GET ASSIGNED?\n";
echo "=======================================================\n\n";

echo "Possible causes:\n\n";

echo "A) UsersController::store() or update() method:\n";
echo "   - When user was created/updated\n";
echo "   - Code might be inserting into model_has_permissions\n";
echo "   - Check: app/Http/Controllers/UsersController.php\n\n";

echo "B) RoleController::update() method:\n";
echo "   - When role permissions were updated\n";
echo "   - \$role->syncPermissions() should only update role\n";
echo "   - Should NOT affect model_has_permissions\n";
echo "   - Check: app/Http/Controllers/RoleController.php\n\n";

echo "C) Manual assignment somewhere:\n";
echo "   - \$user->givePermissionTo() was called\n";
echo "   - This creates direct permissions\n";
echo "   - Should use \$user->assignRole() instead\n\n";

echo "D) Database seeder or migration:\n";
echo "   - Initial data load assigned direct permissions\n";
echo "   - Check: database/seeders/ files\n\n";

// 7. Solution
echo "=======================================================\n";
echo "7. RECOMMENDED SOLUTION:\n";
echo "=======================================================\n\n";

if ($directCount > 0) {
    echo "IMMEDIATE FIX:\n";
    echo "  Delete direct permissions for user {$userId}:\n";
    echo "  \n";
    echo "  DELETE FROM model_has_permissions\n";
    echo "  WHERE model_type = 'App\\\\Models\\\\User'\n";
    echo "  AND model_id = {$userId};\n";
    echo "  \n\n";
    
    echo "PREVENT FUTURE ISSUES:\n";
    echo "  1. Review UsersController - ensure it doesn't insert into model_has_permissions\n";
    echo "  2. Only use: \$user->assignRole('roleName')\n";
    echo "  3. Never use: \$user->givePermissionTo('permission')\n";
    echo "  4. Let role handle ALL permissions\n\n";
    
    echo "Do you want to delete these direct permissions now? (yes/no): ";
    $handle = fopen("php://stdin", "r");
    $answer = trim(fgets($handle));
    
    if (strtolower($answer) === 'yes' || strtolower($answer) === 'y') {
        $deleted = DB::table('model_has_permissions')
            ->where('model_type', 'App\Models\User')
            ->where('model_id', $userId)
            ->delete();
        
        echo "\n✓ Deleted {$deleted} direct permissions from user {$userId}\n";
        echo "✓ User now uses ONLY role permissions\n";
        echo "✓ User must logout/login for changes to take effect\n\n";
    }
} else {
    echo "✓ User has clean permission setup!\n";
    echo "  All permissions come from role (correct approach)\n\n";
}

