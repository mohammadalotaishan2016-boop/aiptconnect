<?php

/**
 * Check model_has_permissions table thoroughly
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "model_has_permissions Table Analysis\n";
echo "=======================================================\n\n";

// Get the specific user
$user = DB::table('users')->where('username', 'LIKE', '%HANYOSAMA%')->first();

if (!$user) {
    echo "✗ User not found!\n";
    exit(1);
}

echo "Checking user: {$user->name} (ID: {$user->id})\n\n";

// Check if user has any entries in model_has_permissions
echo "1. Checking model_has_permissions for this user:\n";
echo "-----------------------------------------------------\n";

$directPermissions = DB::table('model_has_permissions')
    ->join('permissions', 'model_has_permissions.permission_id', '=', 'permissions.id')
    ->where('model_has_permissions.model_type', 'App\Models\User')
    ->where('model_has_permissions.model_id', $user->id)
    ->select('permissions.id', 'permissions.name', 'model_has_permissions.model_type')
    ->get();

if ($directPermissions->isEmpty()) {
    echo "  ✓ NO direct permissions found (GOOD - user should only use role permissions)\n\n";
} else {
    echo "  ⚠ WARNING: User has {$directPermissions->count()} direct permissions:\n";
    foreach ($directPermissions as $perm) {
        echo "    • [{$perm->id}] {$perm->name}\n";
    }
    echo "\n";
}

// Check role permissions
echo "2. Checking role_has_permissions for nonMangerTrademark role:\n";
echo "-----------------------------------------------------\n";

$rolePermissions = DB::table('role_has_permissions')
    ->join('permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
    ->join('roles', 'role_has_permissions.role_id', '=', 'roles.id')
    ->where('roles.name', 'nonMangerTrademark')
    ->select('permissions.id', 'permissions.name')
    ->orderBy('permissions.name')
    ->get();

if ($rolePermissions->isEmpty()) {
    echo "  ✗ Role has NO permissions!\n\n";
} else {
    echo "  ✓ Role has {$rolePermissions->count()} permissions:\n";
    foreach ($rolePermissions as $perm) {
        echo "    • [{$perm->id}] {$perm->name}\n";
    }
    echo "\n";
}

// Check client-related permissions specifically
echo "3. Client permissions analysis:\n";
echo "-----------------------------------------------------\n";

$clientPermissions = ['client-list', 'client-create', 'client-edit', 'client-delete'];

foreach ($clientPermissions as $permName) {
    $perm = DB::table('permissions')->where('name', $permName)->first();
    
    if (!$perm) {
        echo "  ✗ {$permName} - Permission doesn't exist in database\n";
        continue;
    }
    
    // Check if in role
    $inRole = DB::table('role_has_permissions')
        ->join('roles', 'role_has_permissions.role_id', '=', 'roles.id')
        ->where('roles.name', 'nonMangerTrademark')
        ->where('role_has_permissions.permission_id', $perm->id)
        ->exists();
    
    // Check if directly assigned to user
    $directlyAssigned = DB::table('model_has_permissions')
        ->where('model_type', 'App\Models\User')
        ->where('model_id', $user->id)
        ->where('permission_id', $perm->id)
        ->exists();
    
    $roleStatus = $inRole ? '✓ In Role' : '✗ Not in Role';
    $directStatus = $directlyAssigned ? '⚠ Direct' : '✓ Not Direct';
    
    echo "  {$permName}:\n";
    echo "    - {$roleStatus}\n";
    echo "    - {$directStatus}\n";
}

echo "\n";

// Summary
echo "=======================================================\n";
echo "SUMMARY:\n";
echo "=======================================================\n";

$hasDirectPerms = !$directPermissions->isEmpty();
$hasClientCreate = false;

foreach ($clientPermissions as $permName) {
    $perm = DB::table('permissions')->where('name', $permName)->first();
    if ($perm) {
        $inRole = DB::table('role_has_permissions')
            ->join('roles', 'role_has_permissions.role_id', '=', 'roles.id')
            ->where('roles.name', 'nonMangerTrademark')
            ->where('role_has_permissions.permission_id', $perm->id)
            ->exists();
        
        $directlyAssigned = DB::table('model_has_permissions')
            ->where('model_type', 'App\Models\User')
            ->where('model_id', $user->id)
            ->where('permission_id', $perm->id)
            ->exists();
        
        if ($permName === 'client-create' && ($inRole || $directlyAssigned)) {
            $hasClientCreate = true;
        }
    }
}

if ($hasDirectPerms) {
    echo "⚠ ISSUE: User has DIRECT permissions that bypass role!\n";
    echo "  Solution: Remove all entries from model_has_permissions for this user.\n\n";
}

if ($hasClientCreate) {
    echo "⚠ ISSUE: User can create clients!\n";
    echo "  - Either through role or direct permission\n";
    echo "  - This needs to be removed\n\n";
} else {
    echo "✓ GOOD: User CANNOT create clients\n\n";
}

// Action options
if ($hasDirectPerms || $hasClientCreate) {
    echo "=======================================================\n";
    echo "RECOMMENDED ACTIONS:\n";
    echo "=======================================================\n\n";
    
    if ($hasDirectPerms) {
        echo "1. Remove ALL direct permissions from this user:\n";
        echo "   DELETE FROM model_has_permissions \n";
        echo "   WHERE model_type='App\\\\Models\\\\User' AND model_id={$user->id};\n\n";
    }
    
    if ($hasClientCreate) {
        echo "2. Remove client-create from nonMangerTrademark role:\n";
        $clientCreatePerm = DB::table('permissions')->where('name', 'client-create')->first();
        if ($clientCreatePerm) {
            $roleId = DB::table('roles')->where('name', 'nonMangerTrademark')->value('id');
            echo "   DELETE FROM role_has_permissions \n";
            echo "   WHERE role_id={$roleId} AND permission_id={$clientCreatePerm->id};\n\n";
        }
    }
    
    echo "3. Clear cache and have user logout/login\n\n";
}

echo "Run this script again after making changes to verify.\n";

