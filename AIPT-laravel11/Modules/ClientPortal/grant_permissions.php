<?php

/**
 * Helper Script to Grant Client Portal Permissions
 * 
 * Usage: php Modules/ClientPortal/grant_permissions.php [user_id]
 * Example: php Modules/ClientPortal/grant_permissions.php 5
 */

require __DIR__ . '/../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Spatie\Permission\Models\Permission;

// Get user ID from command line argument
$userId = $argv[1] ?? null;

if (!$userId) {
    echo "❌ Please provide a user ID\n";
    echo "Usage: php grant_permissions.php [user_id]\n";
    echo "\nAvailable users:\n";
    
    $users = User::orderBy('id')->get();
    foreach ($users as $u) {
        echo "  ID: {$u->id} - {$u->name} ({$u->email})\n";
    }
    exit(1);
}

// Find user
$user = User::find($userId);

if (!$user) {
    echo "❌ User with ID {$userId} not found\n";
    exit(1);
}

// Get all client portal permissions
$permissions = Permission::where('name', 'like', 'client-portal-%')->pluck('name');

if ($permissions->isEmpty()) {
    echo "❌ No Client Portal permissions found. Run the seeder first:\n";
    echo "   php artisan db:seed --class='Modules\\ClientPortal\\Database\\Seeders\\ClientPortalPermissionsSeeder'\n";
    exit(1);
}

// Grant permissions
$user->givePermissionTo($permissions);

echo "✅ SUCCESS!\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "User: {$user->name}\n";
echo "Email: {$user->email}\n";
echo "Permissions Granted: {$permissions->count()}\n";
echo "\n📋 Granted Permissions:\n";
foreach ($permissions as $perm) {
    echo "   ✓ {$perm}\n";
}
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "\n✅ User can now access:\n";
echo "   • Admin Dashboard: http://127.0.0.1:8000/admin/client-portal/dashboard\n";
echo "   • Manage Clients: http://127.0.0.1:8000/admin/client-portal/clients\n";
echo "   • Activity Logs: http://127.0.0.1:8000/admin/client-portal/activity-logs\n";
echo "   • Client Notes: http://127.0.0.1:8000/admin/client-portal/notes\n";
echo "\n🎉 Done!\n";

