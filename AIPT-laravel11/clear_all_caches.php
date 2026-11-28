<?php
/**
 * Clear All Caches - Production Cache Clearing Script
 * 
 * This script clears PHP OPcache and all Laravel caches
 */

echo "🔄 Clearing All Caches...\n\n";

// 1. Clear OPcache
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "✅ OPcache cleared\n";
} else {
    echo "ℹ️  OPcache not available\n";
}

// 2. Clear APCu if available
if (function_exists('apcu_clear_cache')) {
    apcu_clear_cache();
    echo "✅ APCu cache cleared\n";
}

// 3. Clear Laravel caches
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    // Clear application cache
    Artisan::call('cache:clear');
    echo "✅ Application cache cleared\n";
    
    // Clear config cache
    Artisan::call('config:clear');
    echo "✅ Config cache cleared\n";
    
    // Clear route cache
    Artisan::call('route:clear');
    echo "✅ Route cache cleared\n";
    
    // Clear view cache
    Artisan::call('view:clear');
    echo "✅ View cache cleared\n";
    
    // Clear compiled classes
    Artisan::call('clear-compiled');
    echo "✅ Compiled classes cleared\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "\n";
echo "╔════════════════════════════════════════╗\n";
echo "║   🎉 ALL CACHES CLEARED SUCCESSFULLY   ║\n";
echo "╚════════════════════════════════════════╝\n";
echo "\n";
echo "Now test: https://aipterp.com/nice-classification/search?keyword=hair+styling\n";
echo "\n";

