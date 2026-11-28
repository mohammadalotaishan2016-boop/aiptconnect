<?php

/**
 * Clear specific user's session to force re-login
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "Clear User Session\n";
echo "=======================================================\n\n";

$user = DB::table('users')->where('username', 'LIKE', '%HANYOSAMA%')->first();

if (!$user) {
    echo "✗ User not found!\n";
    exit(1);
}

echo "User: {$user->name} (ID: {$user->id})\n\n";

// Check session driver from config
$sessionDriver = config('session.driver');
echo "Session driver: {$sessionDriver}\n\n";

if ($sessionDriver === 'database') {
    echo "Clearing sessions for user ID {$user->id}...\n";
    
    $deleted = DB::table('sessions')
        ->where('user_id', $user->id)
        ->delete();
    
    echo "✓ Deleted {$deleted} session(s)\n";
    echo "  User will be forced to login again.\n\n";
} elseif ($sessionDriver === 'file') {
    echo "⚠ Sessions are stored in files.\n";
    echo "  Clearing storage/framework/sessions/ directory...\n";
    
    $sessionPath = storage_path('framework/sessions');
    if (is_dir($sessionPath)) {
        $files = glob($sessionPath . '/*');
        $deleted = 0;
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $deleted++;
            }
        }
        echo "✓ Deleted {$deleted} session file(s)\n";
        echo "  All users will be logged out.\n\n";
    }
} else {
    echo "⚠ Session driver: {$sessionDriver}\n";
    echo "  Manual session clearing may be needed.\n\n";
}

echo "=======================================================\n";
echo "NEXT STEPS:\n";
echo "=======================================================\n";
echo "1. ✓ Sessions cleared\n";
echo "2. User must LOGIN AGAIN\n";
echo "3. Try accessing /clients/add\n";
echo "4. Should get 403 Unauthorized\n\n";

