<?php
/**
 * Run this on the Laravel server:
 *   php artisan tinker < scripts/verify_api_integration.php
 *
 * Or:
 *   php scripts/verify_api_integration.php   (from project root, after bootstrapping)
 */

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

echo "\n=== API INTEGRATION VERIFICATION ===\n\n";

// 1. Check api_integrations table
echo "--- 1. api_integrations table ---\n";
$integrations = DB::table('api_integrations')->get();

if ($integrations->isEmpty()) {
    echo "❌ ERROR: No rows in api_integrations table!\n";
    echo "   FIX: Insert a row with api_key, public_key, is_active=1\n\n";
} else {
    foreach ($integrations as $row) {
        echo "ID: {$row->id} | Name: {$row->name}\n";
        echo "  is_active:    " . ($row->is_active ? '✅ YES' : '❌ NO — set to 1') . "\n";
        echo "  api_key:      " . (strlen($row->api_key) > 0 ? '✅ SET (' . strlen($row->api_key) . ' chars)' : '❌ EMPTY') . "\n";
        echo "  public_key:   " . (strlen($row->public_key ?? '') > 50 ? '✅ SET (' . strlen($row->public_key) . ' chars)' : '❌ EMPTY or TOO SHORT — must have RSA public key') . "\n";
        echo "  allowed_ips:  " . (empty(trim($row->allowed_ips ?? '')) ? '✅ EMPTY (allows all IPs — correct for Supabase)' : '⚠️  SET: "' . $row->allowed_ips . '" — Supabase uses dynamic IPs, should be empty!') . "\n";
        echo "  last_used_at: " . ($row->last_used_at ?? 'never') . "\n\n";
    }
}

// 2. Check routes
echo "--- 2. External API Routes ---\n";
$routes = collect(Route::getRoutes())->filter(function ($route) {
    return str_contains($route->uri(), 'external');
});

if ($routes->isEmpty()) {
    echo "❌ ERROR: No external routes found!\n";
    echo "   FIX: Run php artisan route:clear && php artisan route:cache\n";
    echo "   Then check routes/api.php has the external group\n\n";
} else {
    foreach ($routes as $route) {
        echo "  ✅ {$route->methods()[0]} /{$route->uri()}\n";
    }
    echo "\n";
}

// 3. Check middleware alias
echo "--- 3. Middleware alias ---\n";
$kernel = app(\Illuminate\Contracts\Http\Kernel::class);
if (method_exists($kernel, 'getRouteMiddleware')) {
    $middlewares = $kernel->getRouteMiddleware();
} else {
    $middlewares = app('router')->getMiddleware();
}
if (isset($middlewares['api.integration'])) {
    echo "  ✅ api.integration => " . $middlewares['api.integration'] . "\n\n";
} else {
    echo "  ❌ api.integration alias NOT found in Kernel.php\n\n";
}

// 4. Summary
echo "--- 4. FIXES NEEDED ---\n";
$fixes = [];
foreach ($integrations as $row) {
    if (!$row->is_active) $fixes[] = "UPDATE api_integrations SET is_active = 1 WHERE id = {$row->id};";
    if (strlen($row->public_key ?? '') < 50) $fixes[] = "Public key missing for integration ID {$row->id} — insert RSA public key";
    if (!empty(trim($row->allowed_ips ?? ''))) $fixes[] = "UPDATE api_integrations SET allowed_ips = NULL WHERE id = {$row->id};";
}
if ($routes->isEmpty()) $fixes[] = "Run: php artisan route:clear && php artisan route:cache";

if (empty($fixes)) {
    echo "  ✅ All checks passed! If still not working, check:\n";
    echo "     - AIPT_API_URL in Supabase secrets matches this server's URL\n";
    echo "     - RSA private key (Supabase) matches public key (api_integrations)\n";
    echo "     - Server is reachable from internet\n";
    echo "     - storage/logs/laravel.log for errors\n";
} else {
    foreach ($fixes as $fix) {
        echo "  🔧 $fix\n";
    }
}

echo "\n=== DONE ===\n";
