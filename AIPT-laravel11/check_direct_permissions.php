<?php

/**
 * Check if user has DIRECT permissions (not from roles)
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "Check Direct Permission Assignments\n";
echo "=======================================================\n\n";

$user = User::where('username', 'LIKE', '%HANYOSAMA%')->first();

if (!$user) {
    echo "✗ User not found!\n";
    exit(1);
}

echo "User: {$user->name} (ID: {$user->id})\n\n";

// Check direct permissions from model_has_permissions
echo "Direct Permissions (from model_has_permissions table):\n";
echo "-----------------------------------------------------\n";

$directPermissions = DB::table('model_has_permissions')
    ->join('permissions', 'model_has_permissions.permission_id', '=', 'permissions.id')
    ->where('model_type', 'App\Models\User')
    ->where('model_id', $user->id)
    ->select('permissions.name', 'permissions.id')
    ->get();

if ($directPermissions->isEmpty()) {
    echo "  ✓ No direct permissions assigned (good - should only use role permissions)\n";
} else {
    echo "  ⚠ WARNING: User has DIRECT permissions assigned:\n";
    foreach ($directPermissions as $perm) {
        echo "    • {$perm->name} (ID: {$perm->id})\n";
    }
    
    // Offer to remove them
    echo "\nThese direct permissions bypass role permissions!\n";
    echo "Do you want to REMOVE all direct permissions? (yes/no): ";
    $handle = fopen("php://stdin", "r");
    $answer = trim(fgets($handle));
    
    if (strtolower($answer) === 'yes' || strtolower($answer) === 'y') {
        DB::table('model_has_permissions')
            ->where('model_type', 'App\Models\User')
            ->where('model_id', $user->id)
            ->delete();
        
        echo "\n✓ All direct permissions removed!\n";
        echo "  User will now only use permissions from their role.\n";
    }
}

echo "\n";

// Check role permissions
echo "Permissions from Role (nonMangerTrademark):\n";
echo "-----------------------------------------------------\n";

$rolePermissions = DB::table('role_has_permissions')
    ->join('permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
    ->where('role_id', 3) // nonMangerTrademark role ID
    ->select('permissions.name')
    ->orderBy('permissions.name')
    ->get();

foreach ($rolePermissions as $perm) {
    echo "  • {$perm->name}\n";
}

echo "\n";

