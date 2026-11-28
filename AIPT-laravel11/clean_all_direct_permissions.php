<?php

/**
 * Clean ALL Direct Permissions from ALL Users
 * 
 * This script removes all direct permission assignments from the
 * model_has_permissions table for all users. Users should ONLY
 * get permissions through their assigned roles.
 * 
 * Usage: php clean_all_direct_permissions.php
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "Clean ALL Direct Permissions from ALL Users\n";
echo "=======================================================\n\n";

// Get statistics before cleanup
$totalDirectPerms = DB::table('model_has_permissions')
    ->where('model_type', 'App\Models\User')
    ->count();

$affectedUsers = DB::table('model_has_permissions')
    ->where('model_type', 'App\Models\User')
    ->distinct('model_id')
    ->count('model_id');

echo "Current State:\n";
echo "-----------------------------------------------------\n";
echo "  Total direct permission assignments: {$totalDirectPerms}\n";
echo "  Users affected: {$affectedUsers}\n\n";

if ($totalDirectPerms === 0) {
    echo "✓ No direct permissions found!\n";
    echo "  All users are using role-based permissions correctly.\n";
    exit(0);
}

// Show affected users
echo "Users with direct permissions:\n";
echo "-----------------------------------------------------\n";

$usersWithDirectPerms = DB::table('model_has_permissions')
    ->join('users', 'model_has_permissions.model_id', '=', 'users.id')
    ->where('model_has_permissions.model_type', 'App\Models\User')
    ->select('users.id', 'users.name', 'users.username', DB::raw('COUNT(*) as perm_count'))
    ->groupBy('users.id', 'users.name', 'users.username')
    ->orderBy('perm_count', 'desc')
    ->get();

foreach ($usersWithDirectPerms as $user) {
    echo "  • User ID {$user->id}: {$user->name} ({$user->username}) - {$user->perm_count} permissions\n";
}

echo "\n";
echo "=======================================================\n";
echo "WARNING: This will DELETE all direct permissions!\n";
echo "=======================================================\n";
echo "\nWhat will happen:\n";
echo "  1. All entries in model_has_permissions for users will be DELETED\n";
echo "  2. Users will ONLY have permissions through their roles\n";
echo "  3. All affected users MUST logout and login again\n";
echo "  4. This change is PERMANENT (but can be re-created if needed)\n\n";

echo "Do you want to proceed? (yes/no): ";
$handle = fopen("php://stdin", "r");
$answer = trim(fgets($handle));

if (strtolower($answer) !== 'yes' && strtolower($answer) !== 'y') {
    echo "\n✗ Cancelled. No changes made.\n";
    exit(0);
}

echo "\nProceeding with cleanup...\n\n";

// Perform the cleanup
try {
    DB::beginTransaction();
    
    $deleted = DB::table('model_has_permissions')
        ->where('model_type', 'App\Models\User')
        ->delete();
    
    DB::commit();
    
    echo "=======================================================\n";
    echo "✓ CLEANUP COMPLETE\n";
    echo "=======================================================\n\n";
    
    echo "Results:\n";
    echo "  • Deleted {$deleted} direct permission assignments\n";
    echo "  • Affected {$affectedUsers} users\n\n";
    
    echo "What users now have:\n";
    echo "  ✓ Permissions ONLY through their assigned roles\n";
    echo "  ✓ When role permissions change, users automatically affected\n";
    echo "  ✓ Consistent permission management\n\n";
    
    echo "=======================================================\n";
    echo "IMPORTANT NEXT STEPS:\n";
    echo "=======================================================\n\n";
    
    echo "1. ✓ Direct permissions cleaned up\n";
    echo "2. ⚠ ALL USERS must LOGOUT and LOGIN again\n";
    echo "3. ✓ Test creating new users (should NOT create direct permissions)\n";
    echo "4. ✓ Test updating user roles (should NOT create direct permissions)\n";
    echo "5. ✓ Test updating role permissions (users should immediately be affected)\n\n";
    
    echo "Verification Command:\n";
    echo "  Run: php artisan tinker\n";
    echo "  Then: DB::table('model_has_permissions')->where('model_type', 'App\\\\Models\\\\User')->count();\n";
    echo "  Expected: 0\n\n";
    
} catch (\Exception $e) {
    DB::rollBack();
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo "No changes were made.\n";
    exit(1);
}

